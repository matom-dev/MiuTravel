<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\DirectMessage;
use App\Services\DirectMessagingService;
use App\Support\PortalContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DirectMessageController extends Controller
{
    public function __construct(private DirectMessagingService $messaging) {}

    public function index(Request $request) { return $this->screen($request); }
    public function show(Request $request, int $id) { return $this->screen($request, $id); }

    private function screen(Request $request, ?int $id = null)
    {
        $request->validate(['q' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1']);
        $guard = PortalContext::guard();
        $user = PortalContext::user();
        $activeConversation = null;
        $messageRows = collect();
        $hasOlder = false;
        $canReply = false;
        if ($id) {
            $activeConversation = $this->messaging->conversations($user, $guard)->with(['customer', 'agency.user', 'tour', 'booking'])->findOrFail($id);
            $messages = $activeConversation->messages()->with('sender')->latest('id')->limit(51)->get();
            $hasOlder = $messages->count() > 50;
            $messages = $messages->take(50)->reverse()->values();
            $messageRows = $messages->map(fn ($message) => $this->messaging->messageData($message, $user, $guard));
            if ($messages->isNotEmpty()) $this->messaging->markRead($user, $guard, $id, $messages->last()->id);
            $canReply = $this->messaging->canReply($activeConversation);
        }
        $conversations = $this->messaging->listing($user, $guard, $request->input('q'))->paginate(20)->withQueryString();
        $conversationRows = $conversations->getCollection()->map(fn ($conversation) => $this->conversationData($conversation, $guard));
        if ($request->expectsJson()) return response()->json([
            'conversations' => $conversationRows, 'paging' => [
                'current' => $conversations->currentPage(), 'last' => $conversations->lastPage(),
                'previous' => $conversations->previousPageUrl(), 'next' => $conversations->nextPageUrl(),
            ],
        ])->header('Cache-Control', 'private, no-store');

        $activeData = $activeConversation ? $this->conversationData($activeConversation, $guard) : null;
        $pageData = compact('guard', 'user', 'activeConversation', 'activeData', 'messageRows', 'hasOlder', 'canReply', 'conversations', 'conversationRows');
        return response()->view($guard === 'users' ? 'page.messages.index' : 'admin.messages.index', $pageData)->header('Cache-Control', 'private, no-store');
    }

    private function conversationData($conversation, string $guard): array
    {
        $customerView = $guard === 'users';
        $name = $customerView ? ($conversation->recipient_type === 'admin' ? 'Hỗ trợ Miu Travel' : ($conversation->agency?->name ?? 'Đại lý đã ngừng hoạt động'))
            : ($conversation->customer?->name ?? 'Tài khoản không còn hoạt động');
        $photo = $customerView ? ($conversation->agency?->logo ?: $conversation->agency?->user?->avatar) : $conversation->customer?->avatar;
        return [
            'id' => $conversation->id, 'name' => $name,
            'type' => $conversation->recipient_type === 'admin' ? 'Hỗ trợ Admin' : 'Đại lý',
            'avatar' => $photo ? asset(pare_url_file($photo)) : asset('admin/dist/img/avatar5.png'),
            'unread' => (int) ($conversation->unread_count ?? 0),
            'preview' => Str::limit($conversation->latestMessage?->body ?? 'Chưa có tin nhắn. Hãy bắt đầu trò chuyện.', 100),
            'url' => route(DirectMessagingService::routeName('show', $guard), $conversation->id),
        ];
    }

    private function targetRules(): array
    {
        return ['recipient' => 'required|in:admin,agency', 'agency_id' => 'nullable|integer|min:1', 'tour_id' => 'nullable|integer|min:1', 'booking_id' => 'nullable|integer|min:1'];
    }

    public function create(Request $request)
    {
        $data = $request->validate(array_replace($this->targetRules(), ['recipient' => 'nullable|in:admin,agency']));
        $target = null;
        if ($request->filled('agency_id') || $request->filled('tour_id') || $request->filled('booking_id')) {
            $target = $this->messaging->target(PortalContext::user(), $data);
        }
        $agencies = Agency::where('active', true)->whereHas('user', fn ($q) => $q->where('status', 1)->whereNull('invitation_token')
            ->whereHas('userRole.permissionRole', fn ($q) => $q->where('name', 'quan-ly-dai-ly')))->orderBy('name')->get(['id', 'name']);
        return response()->view('page.messages.create', ['user' => PortalContext::user(), 'target' => $target, 'agencies' => $agencies])->header('Cache-Control', 'private, no-store');
    }

    public function start(Request $request)
    {
        $data = $request->validate($this->targetRules());
        $target = $this->messaging->target(PortalContext::user(), $data);
        $conversation = $this->messaging->start(PortalContext::user(), $target);
        return redirect()->route('page.messages.show', $conversation->id);
    }

    public function messages(Request $request, int $id)
    {
        $request->validate(['after' => 'nullable|integer|min:0|prohibits:before', 'before' => 'nullable|integer|min:1|prohibits:after']);
        $user = PortalContext::user();
        $guard = PortalContext::guard();
        $conversation = $this->messaging->conversations($user, $guard)->findOrFail($id);
        $older = $request->filled('before');
        $query = $conversation->messages()->with('sender');
        if ($older) $query->where('id', '<', $request->integer('before'))->orderByDesc('id');
        else $query->where('id', '>', $request->integer('after'))->orderBy('id');
        $messages = $query->limit(51)->get();
        $more = $messages->count() > 50;
        $messages = $messages->take(50);
        if ($older) $messages = $messages->reverse();
        return response()->json([
            'messages' => $messages->values()->map(fn ($message) => $this->messaging->messageData($message, $user, $guard)),
            'has_more' => $more, 'can_reply' => $this->messaging->canReply($conversation),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function send(Request $request, int $id)
    {
        $data = $request->validate(['body' => 'required|string|max:4000', 'client_message_id' => 'required|uuid']);
        $message = $this->messaging->send(PortalContext::user(), PortalContext::guard(), $id, $data['body'], $data['client_message_id']);
        if ($request->expectsJson()) return response()->json(['message' => $this->messaging->messageData($message, PortalContext::user(), PortalContext::guard()), 'next_client_id' => (string) Str::uuid()])->header('Cache-Control', 'private, no-store');
        return redirect()->route(DirectMessagingService::routeName('show'), $id);
    }

    public function read(Request $request, int $id)
    {
        $data = $request->validate(['message_id' => 'required|integer|min:1']);
        $this->messaging->markRead(PortalContext::user(), PortalContext::guard(), $id, (int) $data['message_id']);
        return response()->json(['unread' => $this->messaging->unreadCount(PortalContext::user(), PortalContext::guard())])->header('Cache-Control', 'private, no-store');
    }

    public function unread()
    {
        return response()->json(['unread' => $this->messaging->unreadCount(PortalContext::user(), PortalContext::guard())])->header('Cache-Control', 'private, no-store');
    }
}
