<?php

namespace App\Services;

use App\Models\Parcel;
use App\Models\User;
use App\Models\VerificationSession;
use App\Support\Mask;
use Illuminate\Support\Str;

class VerificationService
{
    public function __construct(
        private readonly PiiHasher $pii,
        private readonly NotificationDispatcher $notifications,
    ) {}

    /**
     * Start an OTP challenge for the parcel's sender or receiver phone.
     *
     * @return array{session: VerificationSession, code: string, masked: string} The code is only surfaced in demo mode.
     */
    public function start(Parcel $parcel, string $contactType = 'receiver'): array
    {
        $contactType = in_array($contactType, ['sender', 'receiver'], true) ? $contactType : 'receiver';
        $phone = $contactType === 'sender' ? $parcel->sender_phone : $parcel->receiver_phone;

        if ($phone === null || $phone === '') {
            $contactType = 'receiver';
            $phone = $parcel->receiver_phone;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $ttl = (int) config('dpcris.verification.otp_ttl_minutes', 10);

        $session = VerificationSession::query()->create([
            'public_id' => 'vs_'.Str::lower(Str::random(26)),
            'parcel_id' => $parcel->id,
            'channel' => 'sms',
            'destination_masked' => Mask::phone($phone),
            'otp_hash' => hash_hmac('sha256', $code, (string) config('app.key')),
            'attempts' => 0,
            'expires_at' => now()->addMinutes($ttl),
        ]);

        if ($phone !== null && $phone !== '') {
            $this->notifications->createNotification([
                'operator_id' => $parcel->operator_id,
                'parcel_id' => $parcel->id,
                'channel' => 'sms',
                'template' => 'verification_otp',
                'subject' => 'DPCRIS verification code',
                'body' => sprintf('Your DPCRIS verification code for parcel %s is [simulated delivery - shown on screen in demo mode]. Valid for %d minutes.', $parcel->tracking_no, $ttl),
                'payload' => ['purpose' => 'tracking_verification', 'parcel_id' => $parcel->id],
            ], $phone);
        }

        return ['session' => $session, 'code' => $code, 'masked' => Mask::phone($phone)];
    }

    /**
     * @return array{ok: bool, error?: string, token?: string}
     */
    public function verify(VerificationSession $session, string $code): array
    {
        if ($session->expires_at->isPast()) {
            return ['ok' => false, 'error' => 'expired'];
        }

        $maxAttempts = (int) config('dpcris.verification.otp_max_attempts', 5);
        if ($session->attempts >= $maxAttempts) {
            return ['ok' => false, 'error' => 'too_many_attempts'];
        }

        $session->increment('attempts');

        $expected = (string) $session->otp_hash;
        $actual = hash_hmac('sha256', trim($code), (string) config('app.key'));

        if ($expected === '' || ! hash_equals($expected, $actual)) {
            return ['ok' => false, 'error' => 'invalid_code'];
        }

        $token = Str::random(48);
        $ttl = (int) config('dpcris.verification.token_ttl_minutes', 30);

        $session->update([
            'verified_at' => now(),
            'otp_hash' => null,
            'token_hash' => hash('sha256', $token),
            'token_expires_at' => now()->addMinutes($ttl),
        ]);

        return ['ok' => true, 'token' => $token];
    }

    public function hasValidToken(Parcel $parcel, ?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        return VerificationSession::query()
            ->where('parcel_id', $parcel->id)
            ->whereNotNull('verified_at')
            ->where('token_hash', hash('sha256', $token))
            ->where('token_expires_at', '>', now())
            ->exists();
    }

    public function canViewFull(Parcel $parcel, ?string $token, ?User $user = null): bool
    {
        if ($this->hasValidToken($parcel, $token)) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        if ($user->isMacra() && $user->hasPermission('parcels.view')) {
            return true;
        }

        if ($user->operator_id !== null && $user->operator_id === $parcel->operator_id && $user->hasPermission('parcels.view')) {
            return true;
        }

        return false;
    }
}
