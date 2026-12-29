<?php

namespace App\Services\Integrations;

use App\Models\Notification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class NotificationGateway
{
    public function __construct(
        private readonly SmsGateway $sms,
        private readonly WhatsAppGateway $whatsapp,
    ) {}

    public function send(Notification $notification): Notification
    {
        if (! in_array($notification->status, ['queued', 'failed'], true)) {
            return $notification;
        }

        $recipient = decryptString($notification->recipient_enc);

        try {
            $result = match ($notification->channel) {
                'sms' => $this->sms->send($recipient, $notification->body ?? ''),
                'whatsapp' => $this->whatsapp->send($recipient, $notification->body ?? ''),
                'email' => $this->sendEmail($recipient, $notification->subject, $notification->body),
                default => throw new \RuntimeException('Unsupported notification channel.'),
            };

            $notification->forceFill([
                'status' => 'sent',
                'provider' => $result['provider'],
                'provider_message_id' => $result['provider_message_id'],
                'sent_at' => now(),
                'attempts' => $notification->attempts + 1,
                'last_error' => null,
            ])->save();
        } catch (\Throwable $exception) {
            $notification->forceFill([
                'status' => 'failed',
                'attempts' => $notification->attempts + 1,
                'last_error' => mb_strimwidth($exception->getMessage(), 0, 500),
            ])->save();
        }

        return $notification->fresh();
    }

    private function sendEmail(string $recipient, ?string $subject, ?string $body): array
    {
        if ((string) config('mail.mailer', 'log') === 'log') {
            return [
                'provider' => 'log',
                'provider_message_id' => 'MAIL-'.strtoupper(Str::random(10)),
            ];
        }

        Mail::raw($body ?? '', function ($message) use ($recipient, $subject) {
            $message->to($recipient)->subject($subject ?? 'DPCRIS notification');
        });

        return [
            'provider' => 'smtp',
            'provider_message_id' => null,
        ];
    }
}
