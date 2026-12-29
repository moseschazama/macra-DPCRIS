<?php

namespace App\Services\Integrations;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SmsGateway
{
    public function send(string $phone, string $message): array
    {
        $driver = (string) config('dpcris.integrations.sms.driver', 'simulated');

        if ($driver === 'africas_talking') {
            $config = (array) config('dpcris.integrations.sms.africas_talking');
            if (! $config['username'] || ! $config['api_key']) {
                throw new \RuntimeException('Africa\'s Talking credentials are not configured.');
            }

            $response = Http::asForm()
                ->withHeaders(['apiKey' => $config['api_key'], 'Accept' => 'application/json'])
                ->post(rtrim((string) $config['base_url'], '/').'/messaging', [
                    'username' => $config['username'],
                    'to' => $phone,
                    'message' => $message,
                    'from' => $config['sender_id'] ?: null,
                ]);

            $response->throw();
            $data = $response->json();

            return [
                'provider' => 'africas_talking',
                'provider_message_id' => data_get($data, 'SMSMessageData.Recipients.0.messageId'),
            ];
        }

        if ($driver === 'twilio') {
            $config = (array) config('dpcris.integrations.sms.twilio');
            if (! $config['account_sid'] || ! $config['auth_token'] || ! $config['from']) {
                throw new \RuntimeException('Twilio SMS credentials are not configured.');
            }

            $response = Http::withBasicAuth($config['account_sid'], $config['auth_token'])
                ->asForm()
                ->post("https://api.twilio.com/2010-04-01/Accounts/{$config['account_sid']}/Messages.json", [
                    'From' => $config['from'],
                    'To' => $phone,
                    'Body' => $message,
                ]);

            $response->throw();

            return [
                'provider' => 'twilio',
                'provider_message_id' => $response->json('sid'),
            ];
        }

        return [
            'provider' => 'simulated',
            'provider_message_id' => 'SIM-SMS-'.strtoupper(Str::random(10)),
        ];
    }
}
