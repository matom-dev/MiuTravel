<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\Hotel;
use App\Models\Tour;
use App\Services\ChatbotResponsePresenter;
use App\Services\TravelIntentService;
use App\Services\TourRecommendationService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ChatbotController extends Controller
{
    public function __construct(private ChatbotResponsePresenter $presenter) {}

    public function fetchMessages(Request $request)
    {
        $userId = Auth::guard('users')->id() ?: Auth::guard('web')->id();
        $token = $request->cookie('chat_token');
        $messages = ChatMessage::query();
        if ($userId) {
            $messages->where('user_id', $userId);
        } elseif ($token) {
            $messages->whereNull('user_id')->where('guest_token', $token);
        } else {
            return response()->json([]);
        }

        return response()->json($this->presenter->presentMany($messages->orderBy('created_at')->orderBy('id')->get()));
    }

    public function sendMessages(Request $request)
    {
        $data = $request->validate([
            'message' => 'required|string|max:2000',
            'request_id' => 'nullable|uuid',
        ]);
        $userId = Auth::guard('users')->id() ?: Auth::guard('web')->id();
        $text = trim($data['message']);
        $scope = $userId ? 'user:'.$userId : 'guest:'.$request->session()->getId();
        $key = 'chat:request:'.hash('sha256', $scope.':'.($data['request_id'] ?? Str::uuid()));
        $lock = Cache::lock($key.':lock', 90);
        if (! $lock->get()) {
            return response()->json(['message' => 'Miu đang xử lý tin nhắn này. Bạn thử lại sau giây lát nhé.', 'retryable' => true], 409);
        }

        try {
            $state = Cache::get($key);
            if ($state && $state['text_hash'] !== hash('sha256', $text)) {
                return response()->json(['message' => 'Nội dung tin nhắn đã thay đổi. Vui lòng gửi lại như một tin nhắn mới.'], 422);
            }
            $user = ! empty($state['user_id']) ? ChatMessage::find($state['user_id']) : null;
            if (! $user) {
                $guestToken = $userId ? null : ($request->cookie('chat_token') ?: 'guest_'.Str::random(32));
                $user = ChatMessage::create([
                    'user_id' => $userId, 'guest_token' => $guestToken,
                    'sender' => 'user', 'message' => $text,
                ]);
                $state = ['text_hash' => hash('sha256', $text), 'user_id' => $user->id, 'bot_id' => null];
                Cache::put($key, $state, now()->addHours(6));
            }
            if ($user->guest_token) {
                cookie()->queue(cookie('chat_token', $user->guest_token, 60 * 24 * 180));
            }
            if (! empty($state['bot_id']) && ($bot = ChatMessage::find($state['bot_id']))) {
                return $this->reply($user, $bot);
            }

            $previous = ChatMessage::where('sender', 'user')->where('id', '<', $user->id)
                ->where(function ($q) use ($user) {
                    $user->user_id ? $q->where('user_id', $user->user_id)
                        : $q->whereNull('user_id')->where('guest_token', $user->guest_token);
                })->orderByDesc('id')->first()?->travel_context ?? [];
            $intent = app(TravelIntentService::class)->extract($text, $user->travel_context ?? $previous);
            $user->travel_context = $intent;
            $user->save();
            if ($intent['active']) {
                $selector = app(TourRecommendationService::class);
                $results = $intent['missing'] ? [] : $selector->search($intent['criteria']);
                $bot = ChatMessage::create([
                    'user_id' => $user->user_id, 'guest_token' => $user->guest_token,
                    'sender' => 'bot', 'message' => $selector->reply($intent, $results), 'travel_context' => $intent,
                ]);
                $state['bot_id'] = $bot->id;
                Cache::put($key, $state, now()->addHours(6));

                return $this->reply($user, $bot);
            }
            [$tours, $hotels] = $this->findSuggestions($text);
            try {
                $reply = $this->generateReply($text, $user, $tours, $hotels);
            } catch (Throwable $exception) {
                Log::warning('Chatbot reply unavailable', ['exception_type' => $exception::class]);

                return response()->json([
                    'message' => 'Miu chưa kết nối được để trả lời. Bạn bấm Thử lại nhé.', 'retryable' => true,
                ], 503);
            }

            $reply = $this->presenter->retainKnownReferences($reply, $tours, $hotels);
            $bot = ChatMessage::create([
                'user_id' => $user->user_id, 'guest_token' => $user->guest_token,
                'sender' => 'bot', 'message' => $reply,
            ]);
            $state['bot_id'] = $bot->id;
            Cache::put($key, $state, now()->addHours(6));

            return $this->reply($user, $bot);
        } finally {
            $lock->release();
        }
    }

    private function reply(ChatMessage $user, ChatMessage $bot)
    {
        [$userData, $botData] = $this->presenter->presentMany(collect([$user, $bot]));

        return response()->json(['user' => $userData, 'bot' => $botData]);
    }

    private function findSuggestions(string $text): array
    {
        $keywords = $this->extractKeywords($text);
        $tours = Tour::visibleToCustomers();
        $hotels = Hotel::where('h_status', Hotel::STATUS_VISIBLE);
        foreach ([[$tours, ['t_title', 't_description', 't_journeys', 't_starting_gate']], [$hotels, ['h_name', 'h_address', 'h_description']]] as [$query, $columns]) {
            if (! $keywords) {
                continue;
            }
            $query->where(function ($query) use ($keywords, $columns) {
                foreach ($keywords as $keyword) {
                    $pattern = '%'.strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                    foreach ($columns as $column) {
                        $query->orWhereRaw("{$column} LIKE ? ESCAPE '!'", [$pattern]);
                    }
                }
            });
        }

        return [$tours->latest()->limit(10)->get(), $hotels->latest()->limit(10)->get()];
    }

    private function generateReply(string $text, ChatMessage $user, Collection $tours, Collection $hotels): string
    {
        if (! env('GEMINI_API_KEY')) {
            $items = $tours->take(2)->map(fn ($tour) => '- **'.$tour->t_title.'** [[tour:'.$tour->id.']]')
                ->concat($hotels->take(2)->map(fn ($hotel) => '- **'.$hotel->h_name.'** [[hotel:'.$hotel->id.']]'));

            return $items->isNotEmpty()
                ? "Miu chưa thể viết lời tư vấn chi tiết lúc này. Bạn có thể tham khảo các gợi ý phù hợp bên dưới:\n\n".$items->implode("\n")."\n\nBạn xem chi tiết để kiểm tra lịch khởi hành hoặc thông tin liên hệ nhé."
                : 'Miu chưa thể trả lời lúc này. Bạn vui lòng thử lại sau hoặc liên hệ Miu Travel để được tư vấn nhé.';
        }

        $tourList = $tours->map(fn ($tour) => '[[tour:'.$tour->id.']] '.$tour->t_title.' — '.$tour->duration_text.' — '.Str::limit(strip_tags($tour->t_description ?? ''), 250))->implode("\n");
        $hotelList = $hotels->map(fn ($hotel) => '[[hotel:'.$hotel->id.']] '.$hotel->h_name.' — '.$hotel->h_address.' — '.Str::limit(strip_tags($hotel->h_description ?? ''), 250))->implode("\n");
        $replyLanguage = ['vi' => 'Vietnamese', 'en' => 'English', 'ko' => 'Korean', 'ja' => 'Japanese'][app()->getLocale()] ?? 'Vietnamese';
        $prompt = "Bạn là trợ lý tư vấn của Miu Travel. Reply in {$replyLanguage}, briefly and warmly, using paragraphs and Markdown for emphasis and lists.\n"
            ."Hỗ trợ các chủ đề: điểm đến, lịch trình, ăn uống, thời điểm du lịch, lưu trú và đặt tour. Trả lời trực tiếp câu hỏi khách đã chọn.\n"
            ."Với câu hỏi du lịch chung về điểm đến, đặc sản, mùa du lịch và chuẩn bị chuyến đi, có thể dùng kiến thức phổ thông để đưa ra gợi ý tham khảo. Không khẳng định thời tiết hiện tại, giá vé, giờ mở cửa hay tình trạng hoạt động khi chưa có dữ liệu xác nhận.\n"
            ."Lịch trình tự xây dựng phải ghi rõ là lịch trình tham khảo, không mô tả như tour đang bán. Hỏi thêm nhu cầu, thời gian hoặc ngân sách nếu cần.\n"
            ."Riêng tour, khách sạn và dịch vụ của Miu Travel, chỉ sử dụng dữ liệu bên dưới. Đề xuất tối đa 3 lựa chọn phù hợp; không bịa tour, khách sạn, nhà hàng, địa chỉ, giá, ngày đi hoặc tình trạng phòng.\n"
            ."Chỉ gợi ý thẻ tour hoặc khách sạn khi liên quan đến câu hỏi. Với câu hỏi về món ăn hay mùa du lịch, ưu tiên trả lời kiến thức du lịch thay vì liệt kê tour.\n"
            ."Khi nhắc một lựa chọn, ghi đúng tên và mã tham chiếu tương ứng [[tour:ID]] hoặc [[hotel:ID]] ngay sau tên. Mã này dùng để hiển thị thẻ, không viết thêm ID ở dạng khác. Không tự tạo đường dẫn hay ảnh.\n"
            ."Giá và lịch tour cập nhật được hiển thị trong thẻ bên dưới, hãy hướng dẫn khách xem thẻ hoặc trang chi tiết. Giá và phòng khách sạn cần liên hệ xác nhận. Không nhận đặt chỗ trực tiếp trong chat.\n"
            ."Nếu không có lựa chọn phù hợp, nói rõ và đề nghị liên hệ công ty. Nếu khách hỏi cách đặt tour, hướng dẫn mở chi tiết, chọn đợt khởi hành còn chỗ, đăng nhập và điền thông tin đặt.\n\n"
            ."TOUR:\n".($tourList ?: 'Không có tour phù hợp.')."\n\nKHÁCH SẠN:\n".($hotelList ?: 'Không có khách sạn phù hợp.');

        $history = ChatMessage::where('id', '<', $user->id)->where(function ($query) use ($user) {
            $user->user_id ? $query->where('user_id', $user->user_id)
                : $query->whereNull('user_id')->where('guest_token', $user->guest_token);
        })->orderByDesc('id')->limit(6)->get()->reverse();
        $contents = $history->map(fn ($message) => [
            'role' => $message->sender === 'user' ? 'user' : 'model', 'parts' => [['text' => $message->message]],
        ])->values()->all();
        $contents[] = ['role' => 'user', 'parts' => [['text' => $text]]];
        $response = Http::connectTimeout(8)->timeout(35)->post(
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key='.env('GEMINI_API_KEY'),
            ['contents' => $contents, 'systemInstruction' => ['parts' => [['text' => $prompt]]]]
        );
        $reply = $response->json('candidates.0.content.parts.0.text');
        if (! $response->successful() || ! is_string($reply) || trim($reply) === '') {
            throw new RuntimeException('Chat provider did not return a reply.');
        }

        return $reply;
    }

    private function extractKeywords(string $message): array
    {
        $stopWords = ['tôi', 'muốn', 'là', 'có', 'về', 'cho', 'với', 'từ', 'đến', 'tư', 'vấn', 'giúp', 'mình', 'bạn', 'xin', 'chào',
            'gợi', 'ý', 'tìm', 'các', 'những', 'và', 'một', 'số', 'tour', 'du', 'lịch', 'khách', 'sạn', 'giá', 'bao', 'nhiêu',
            'đặt', 'phòng', 'hướng', 'dẫn', 'cách', 'được', 'không', 'nhé', 'nào', 'hãy', 'ngày', 'đêm', 'người', 'đi', 'ở'];
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($message));

        return array_slice(array_values(array_unique(array_filter($words, fn ($word) => mb_strlen($word) >= 2 && ! in_array($word, $stopWords, true)))), 0, 12);
    }
}
