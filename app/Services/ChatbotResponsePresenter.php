<?php

namespace App\Services;

use App\Models\BookTour;
use App\Models\ChatMessage;
use App\Models\Hotel;
use App\Models\Tour;
use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ChatbotResponsePresenter
{
    public function presentMany(Collection $messages): array
    {
        $messages = $messages->map(function ($message) {
            $message = clone $message;
            $intent = $message->travel_context;
            if ($message->sender === 'bot' && ($intent['active'] ?? false)) {
                $selector = app(TourRecommendationService::class);
                $results = $intent['missing'] ? [] : $selector->search($intent['criteria']);
                $message->message = $selector->reply($intent, $results);
                $message->setRelation('recommendations', collect($results));
            }

            return $message;
        });
        $references = $messages->where('sender', 'bot')->flatMap(fn ($message) => $this->references($message->message));
        $tourIds = $references->whereIn('type', ['tour', 'legacy'])->pluck('id')->unique();
        $hotelIds = $references->whereIn('type', ['hotel', 'legacy'])->pluck('id')->unique();

        $tours = Tour::visibleToCustomers()->whereIn('id', $tourIds)->with([
            'activeSchedules' => fn ($query) => $query->availableForBooking()->with([
                'bookTours' => fn ($query) => $query->reservingSeats(),
            ]),
        ])->get()->keyBy('id');
        $hotels = Hotel::where('h_status', Hotel::STATUS_VISIBLE)->whereIn('id', $hotelIds)->get()->keyBy('id');
        app(PublicContentTranslator::class)->warm([$tours, $hotels]);
        $blockedDates = BookTour::whereIn('b_tour_id', $tourIds)->whereNull('b_tour_schedule_id')
            ->reservingSeats()->get(['b_tour_id', 'b_start_date'])
            ->mapWithKeys(fn ($booking) => [$booking->b_tour_id.':'.substr($booking->b_start_date, 0, 10) => true]);

        return $messages->map(function (ChatMessage $message) use ($tours, $hotels, $blockedDates) {
            $result = $message->only(['id', 'sender', 'message', 'created_at']);
            if ($message->sender !== 'bot') {
                return $result;
            }

            $cards = [];
            foreach ($this->references($message->message) as $reference) {
                $tour = $tours->get($reference['id']);
                $hotel = $hotels->get($reference['id']);
                if ($tour && ($reference['type'] === 'tour' || ($reference['type'] === 'legacy' && $this->mentions($message->message, $tour->t_title)))) {
                    $cards['tour:'.$tour->id] = $this->tourCard($tour, $blockedDates);
                }
                if ($hotel && ($reference['type'] === 'hotel' || ($reference['type'] === 'legacy' && $this->mentions($message->message, $hotel->h_name)))) {
                    $cards['hotel:'.$hotel->id] = [
                        'type' => 'hotel', 'title' => public_content($hotel->h_name),
                        'image_url' => $this->imageUrl($hotel->h_image),
                        'url' => route('hotel.detail', ['id' => $hotel->id, 'slug' => safeTitle($hotel->h_name)]),
                        'subtitle' => public_content($hotel->h_address) ?: __('Thông tin nơi lưu trú'),
                        'price_label' => __('Liên hệ để xác nhận giá'), 'note' => '',
                    ];
                }
            }

            if ($message->relationLoaded('recommendations')) {
                $cards = $message->recommendations->map(function ($r) use ($tours) {
                    $tour = $tours->get($r['tour_id']);

                    return [
                        'type' => 'tour', 'title' => public_content($r['title']),
                        'image_url' => $this->imageUrl($tour?->t_image), 'url' => $r['booking_url'],
                        'subtitle' => $r['duration_days'].' ngày · '.$r['guests'].' khách',
                        'price_label' => 'Tổng '.number_format($r['total'], 0, ',', '.').' đ / cả nhóm',
                        'note' => $r['start_date'].' → '.$r['end_date'],
                        'schedule_id' => $r['schedule_id'], 'quote_total' => $r['total'], 'reasons' => $r['reasons'],
                    ];
                })->all();
            }
            $result['message'] = $this->displayText($message->message);
            $result['message_html'] = $this->html($result['message']);
            $result['cards'] = array_slice(array_values($cards), 0, 4);

            return $result;
        })->values()->all();
    }

    public function retainKnownReferences(string $reply, Collection $tours, Collection $hotels): string
    {
        return preg_replace_callback('/\[\[(tour|hotel):(\d+)\]\]/i', function ($match) use ($tours, $hotels) {
            $items = strtolower($match[1]) === 'tour' ? $tours : $hotels;

            return $items->contains('id', (int) $match[2]) ? strtolower($match[0]) : '';
        }, $reply);
    }

    private function references(string $text): array
    {
        preg_match_all('/\[\[(tour|hotel):(\d+)\]\]|\(\s*ID\s*:\s*(\d+)\s*\)/iu', $text, $matches, PREG_SET_ORDER);

        return array_map(fn ($match) => [
            'type' => ! empty($match[1]) ? strtolower($match[1]) : 'legacy',
            'id' => (int) (! empty($match[2]) ? $match[2] : $match[3]),
        ], $matches);
    }

    private function mentions(string $text, string $title): bool
    {
        $normalise = fn ($value) => trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii(strip_tags($value)))));
        $title = $normalise($title);

        return $title !== '' && str_contains(' '.$normalise($text).' ', ' '.$title.' ');
    }

    private function displayText(string $text): string
    {
        $text = preg_replace('/[ \t]*(?:\[\[(?:tour|hotel):\d+\]\]|\(\s*ID\s*:\s*\d+\s*\))/iu', '', $text);

        return trim(preg_replace('/[ \t]+\n/', "\n", $text));
    }

    private function html(string $text): string
    {
        static $purifier;
        if (! $purifier) {
            $path = storage_path('framework/cache/htmlpurifier');
            File::ensureDirectoryExists($path);
            $config = HTMLPurifier_Config::createDefault();
            $config->set('Cache.SerializerPath', $path);
            $config->set('HTML.Allowed', 'p,br,strong,b,em,i,ul,ol,li,blockquote,code,pre,h2,h3,h4,a[href|title],table,thead,tbody,tr,th,td');
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
            $purifier = new HTMLPurifier($config);
        }

        return $purifier->purify(Str::markdown($text, [
            'html_input' => 'strip', 'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
        ]));
    }

    private function tourCard(Tour $tour, Collection $blockedDates): array
    {
        $departures = $tour->activeSchedules->filter(function ($departure) use ($tour, $blockedDates) {
            return $tour->is_bookable && $departure->remaining_seats > 0
                && ! $blockedDates->has($tour->id.':'.substr($departure->ts_start_date, 0, 10));
        });
        $minimum = $departures->min(fn ($departure) => app(TourPricingService::class)->prices($tour, $departure)['b_price_adults']);

        return [
            'type' => 'tour', 'title' => public_content($tour->t_title),
            'image_url' => $this->imageUrl($tour->t_image),
            'url' => route('tour.detail', ['id' => $tour->id, 'slug' => safeTitle($tour->t_title)]),
            'subtitle' => $tour->effective_duration_days === 1 && $tour->effective_duration_nights === 0 ? __('Tour 1 ngày') : localized_duration($tour),
            'price_label' => $minimum !== null ? __('Từ :priceđ / người lớn', ['price' => number_format($minimum, 0, ',', '.')])
                : ($tour->is_bookable ? __('Chưa có lịch mở bán') : __($tour->status_label)),
            'note' => $departures->isNotEmpty() ? __('Lịch gần nhất: :date', ['date' => date('d/m/Y', strtotime($departures->min('ts_start_date')))]) : '',
        ];
    }

    private function imageUrl(?string $filename): string
    {
        return asset($filename ? pare_url_file($filename) : 'admin/dist/img/no-image.png');
    }
}
