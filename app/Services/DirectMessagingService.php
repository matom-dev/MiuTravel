<?php

namespace App\Services;

use App\Models\Agency;
use App\Models\BookTour;
use App\Models\DirectConversation;
use App\Models\DirectConversationRead;
use App\Models\DirectMessage;
use App\Models\Tour;
use App\Models\User;
use App\Support\PortalContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DirectMessagingService
{
    public static function canUse(?User $user, string $guard): bool
    {
        return $user && PortalContext::allowsUser($user, $guard)
            && ($guard !== 'admins' || $user->can(['full-quyen-quan-ly', 'quan-ly-tin-nhan']));
    }

    public static function routeName(string $action, ?string $guard = null): string
    {
        return match ($guard ?? PortalContext::guard()) {
            'admins' => 'admin.messages.'.$action,
            'agencies' => 'agency.messages.'.$action,
            default => 'page.messages.'.$action,
        };
    }

    public function conversations(User $user, string $guard): Builder
    {
        return DirectConversation::forActor($user, $guard);
    }

    public function unread(Builder $messages, User $user, string $guard): Builder
    {
        return $messages->where(fn ($q) => $q->where('sender_id', '!=', $user->id)->orWhereNull('sender_id')->orWhere('sender_guard', '!=', $guard))
            ->whereRaw('direct_messages.id > COALESCE((SELECT last_read_message_id FROM direct_conversation_reads WHERE conversation_id = direct_messages.conversation_id AND reader_id = ? AND reader_guard = ?), 0)', [$user->id, $guard]);
    }

    public function unreadCount(User $user, string $guard): int
    {
        return $this->unread(DirectMessage::whereIn('conversation_id', $this->conversations($user, $guard)->select('id')), $user, $guard)->count();
    }

    public function listing(User $user, string $guard, ?string $search = null): Builder
    {
        return $this->conversations($user, $guard)->with(['customer', 'agency.user', 'latestMessage'])
            ->withCount(['messages as unread_count' => fn ($q) => $this->unread($q, $user, $guard)])
            ->when($search, fn ($q) => $q->where(fn ($q) => $q->whereHas('customer', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))
                ->orWhereHas('agency', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))))
            ->orderByDesc('last_message_at')->orderByDesc('id');
    }

    public function target(User $customer, array $data): array
    {
        $type = $data['recipient'] ?? 'admin';
        $agencyId = $data['agency_id'] ?? null;
        $tour = null;
        $booking = null;
        if (!empty($data['booking_id'])) {
            $booking = BookTour::where('b_user_id', $customer->id)->findOrFail($data['booking_id']);
            $tour = $booking->tour;
            if ($type === 'agency') {
                abort_unless($booking->agency_id && (!$agencyId || (int) $agencyId === (int) $booking->agency_id), 404);
                $agencyId = $booking->agency_id;
            }
        } elseif (!empty($data['tour_id'])) {
            $tour = Tour::visibleToCustomers()->findOrFail($data['tour_id']);
            if ($type === 'agency') {
                abort_unless($tour->agency_id && (!$agencyId || (int) $agencyId === (int) $tour->agency_id), 404);
                $agencyId = $tour->agency_id;
            }
        }
        if ($type === 'agency' && !$agencyId) throw ValidationException::withMessages(['agency_id' => 'Vui lòng chọn đại lý muốn liên hệ.']);
        $agency = $type === 'agency' ? Agency::where('active', true)->findOrFail($agencyId) : null;
        if ($agency) abort_unless(self::canUse($agency->user, 'agencies'), 404);

        return ['type' => $type, 'agency' => $agency, 'tour' => $tour, 'booking' => $booking];
    }

    public function start(User $customer, array $target): DirectConversation
    {
        $key = $target['type'] === 'agency' ? 'agency:'.$target['agency']->id : 'admin';

        return DB::transaction(function () use ($customer, $target, $key) {
            $conversation = DirectConversation::firstOrCreate(['customer_id' => $customer->id, 'recipient_key' => $key], [
                'recipient_type' => $target['type'], 'agency_id' => $target['agency']?->id,
            ]);
            $conversation = DirectConversation::whereKey($conversation->id)->lockForUpdate()->firstOrFail();
            if ($target['tour'] || $target['booking']) {
                $conversation->update(['tour_id' => $target['tour']?->id, 'booking_id' => $target['booking']?->id]);
            }
            return $conversation;
        });
    }

    public function canReply(DirectConversation $conversation): bool
    {
        $customer = $conversation->customer;
        if (!$customer || !PortalContext::allowsUser($customer, 'users')) return false;
        return $conversation->recipient_type === 'admin'
            || ($conversation->agency && self::canUse($conversation->agency->user, 'agencies'));
    }

    public function send(User $user, string $guard, int $id, string $body, string $clientId): DirectMessage
    {
        $body = trim($body);
        if ($body === '') throw ValidationException::withMessages(['body' => 'Vui lòng nhập nội dung tin nhắn.']);

        return DB::transaction(function () use ($user, $guard, $id, $body, $clientId) {
            $conversation = $this->conversations($user, $guard)->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($this->canReply($conversation), 403, 'Hội thoại hiện không thể gửi thêm tin nhắn.');
            $existing = $conversation->messages()->where('sender_id', $user->id)->where('sender_guard', $guard)->where('client_message_id', $clientId)->first();
            if ($existing) {
                if ($existing->body !== $body) throw ValidationException::withMessages(['body' => 'Yêu cầu này đã được sử dụng cho nội dung khác. Vui lòng tải lại và gửi lại.']);
                return $existing;
            }
            $message = $conversation->messages()->create([
                'sender_id' => $user->id, 'sender_guard' => $guard, 'sender_name' => $user->name,
                'client_message_id' => $clientId, 'body' => $body,
            ]);
            $conversation->update(['last_message_id' => $message->id, 'last_message_at' => $message->created_at]);
            return $message;
        });
    }

    public function markRead(User $user, string $guard, int $id, int $messageId): void
    {
        $conversation = $this->conversations($user, $guard)->findOrFail($id);
        abort_unless($conversation->messages()->whereKey($messageId)->exists(), 422);
        $read = DirectConversationRead::firstOrCreate(['conversation_id' => $id, 'reader_id' => $user->id, 'reader_guard' => $guard]);
        DirectConversationRead::whereKey($read->id)->where('last_read_message_id', '<', $messageId)->update(['last_read_message_id' => $messageId]);
    }

    public function messageData(DirectMessage $message, User $user, string $guard): array
    {
        return [
            'id' => $message->id, 'body' => $message->body, 'name' => $message->sender?->name ?? $message->sender_name,
            'role' => match ($message->sender_guard) { 'admins' => 'Admin', 'agencies' => 'Đại lý', default => 'Khách hàng' },
            'mine' => (int) $message->sender_id === (int) $user->id && $message->sender_guard === $guard,
            'time' => $message->created_at->format('d/m/Y H:i'),
            'avatar' => $message->sender?->avatar ? asset(pare_url_file($message->sender->avatar)) : asset('admin/dist/img/avatar5.png'),
        ];
    }
}
