<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountInvitation extends Notification
{
    public function __construct(public string $activationUrl) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Miu Travel — Thiết lập tài khoản của bạn')
            ->greeting('Xin chào '.$notifiable->name.',')
            ->line('Bạn đã được cấp tài khoản tại Miu Travel với địa chỉ email '.$notifiable->email.'.')
            ->line('Hãy tự tạo mật khẩu để kích hoạt tài khoản. Liên kết có hiệu lực trong 48 giờ và chỉ sử dụng một lần.')
            ->action('Tạo mật khẩu và kích hoạt', $this->activationUrl)
            ->line('Nếu liên kết hết hạn, vui lòng liên hệ quản trị viên để nhận lời mời mới.')
            ->salutation('Miu Travel');
    }
}
