<?php

namespace App\Services\Integrations;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WhatsAppGateway
{
    public function send(string $phone, string $message): array
    {
        $driver = (string) config('dpcris.integrations.whatsapp.driver', 'simulated');

        if ($driver === 'twilio') {
            $config = (array) config('dpcris.integrations.whatsapp.twilio');
            if (! $config['account_sid'] || ! $config['auth_token'] || ! $config['from']) {
                throw new \RuntimeException('Twilio WhatsApp credentials are not configured.');
            }

            $response = Http::withBasicAuth($config['account_sid'], $config['auth_token'])
                ->asForm()
                ->post("https://api.twilio.com/2010-04-01/Accounts/{$config['account_sid']}/Messages.json", [
                    'From' => $config['from'],
                    'To' => 'whatsapp:'.preg_replace('/\s+/', '', $phone),
                    'Body' => $message,
                ]);
            $response->throw();

            return ['provider' => 'twilio', 'provider_message_id' => $response->json('sid')];
        }

        if ($driver === 'meta') {
            $config = (array) config('dpcris.integrations.whatsapp.meta');
            if (! $config['phone_number_id'] || ! $config['access_token']) {
                throw new \RuntimeException('Meta WhatsApp credentials are not configured.');
            }

            $response = Http::withToken($config['access_token'])->post(
                "https://graph.facebook.com/{$config['api_version']}/{$config['phone_number_id']}/messages",
                [
                    'messaging_product' => 'whatsapp',
                    'to' => preg_replace('/^\+/', '', preg_replace('/\s+/', '', $phone)),
                    'type' => 'text',
                    'text' => ['body' => $message],
                ],
            );
            $response->throw();

            return ['provider' => 'meta', 'provider_message_id' => data_get($response->json(), 'messages.0.id')];
        }

        return [
            'provider' => 'simulated',
            'provider_message_id' => 'SIM-WA-'.Str::upper(Str::random(10)),
        ];
    }
}
