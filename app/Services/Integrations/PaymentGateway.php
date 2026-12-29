<?php

namespace App\Services\Integrations;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaymentGateway
{
    public function createCharge(array $payload): array
    {
        $driver = (string) config('dpcris.integrations.payments.driver', 'simulated');

        if ($driver === 'paychangu') {
            $config = (array) config('dpcris.integrations.payments.paychangu');
            if (! $config['secret_key']) {
                throw new \RuntimeException('PayChangu secret key is not configured.');
            }

            $response = Http::withToken($config['secret_key'])->post(rtrim((string) $config['base_url'], '/').'/payment', [
                'amount' => $payload['amount'],
                'currency' => $payload['currency'] ?? 'MWK',
                'email' => $payload['email'] ?? null,
                'first_name' => $payload['name'] ?? null,
                'callback_url' => $payload['callback_url'] ?? null,
                'tx_ref' => $payload['reference'],
                'return_url' => $payload['return_url'] ?? null,
            ]);
            $response->throw();

            return [
                'provider' => 'paychangu',
                'provider_reference' => $response->json('data.tx_ref') ?? $payload['reference'],
                'checkout_url' => $response->json('data.checkout_url') ?? $response->json('data.payment_url'),
                'status' => 'pending',
            ];
        }

        if ($driver === 'flutterwave') {
            $config = (array) config('dpcris.integrations.payments.flutterwave');
            if (! $config['secret_key']) {
                throw new \RuntimeException('Flutterwave secret key is not configured.');
            }

            $response = Http::withToken($config['secret_key'])->post(rtrim((string) $config['base_url'], '/').'/payments', [
                'tx_ref' => $payload['reference'],
                'amount' => $payload['amount'],
                'currency' => $payload['currency'] ?? 'MWK',
                'redirect_url' => $payload['callback_url'] ?? $payload['return_url'] ?? null,
                'customer' => [
                    'email' => $payload['email'] ?? null,
                    'name' => $payload['name'] ?? null,
                    'phone_number' => $payload['phone'] ?? null,
                ],
            ]);
            $response->throw();

            return [
                'provider' => 'flutterwave',
                'provider_reference' => $payload['reference'],
                'checkout_url' => $response->json('data.link'),
                'status' => 'pending',
            ];
        }

        return [
            'provider' => 'simulated',
            'provider_reference' => 'PAY-SIM-'.$payload['reference'].'-'.Str::upper(Str::random(6)),
            'checkout_url' => null,
            'status' => 'pending',
        ];
    }
}
