<?php

namespace App\Services;

use App\Models\Operator;
use App\Models\OperatorLicence;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class LicensingService
{
    public const SOURCE = 'mock_macra';

    /**
     * Pull licence records from the simulated MACRA registry for all active operators.
     *
     * @return array<int, OperatorLicence>
     */
    public function syncAll(): array
    {
        $synced = [];

        foreach (Operator::query()->orderBy('id')->get() as $operator) {
            $synced[] = $this->syncOperator($operator);
        }

        return $synced;
    }

    public function syncOperator(Operator $operator): OperatorLicence
    {
        $payload = $this->fetchFromRegistry($operator);
        $externalRef = self::SOURCE.':'.$payload['licence_no'];
        $rawHash = hash('sha256', (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return OperatorLicence::query()->updateOrCreate(
            ['source' => self::SOURCE, 'external_ref' => $externalRef],
            [
                'operator_id' => $operator->id,
                'licence_no' => $payload['licence_no'],
                'category' => $payload['category'] ?? null,
                'status' => $payload['status'],
                'issued_at' => $payload['issued_at'] ?? null,
                'expires_at' => $payload['expires_at'] ?? null,
                'raw_payload' => $payload,
                'raw_payload_hash' => $rawHash,
                'last_synced_at' => now(),
            ],
        );
    }

    /**
     * Simulated MACRA licensing registry connector. Deterministic, no external calls.
     *
     * @return array<string, mixed>
     */
    public function fetchFromRegistry(Operator $operator): array
    {
        if ((string) config('dpcris.integrations.licensing.driver', 'simulated') === 'http') {
            $url = config('dpcris.integrations.licensing.api_url');
            $key = config('dpcris.integrations.licensing.api_key');

            if (! is_string($url) || $url === '' || ! is_string($key) || $key === '') {
                throw new \RuntimeException('MACRA licensing API credentials are not configured.');
            }

            $response = Http::withToken($key)
                ->acceptJson()
                ->get(rtrim($url, '/').'/operators/'.rawurlencode($operator->short_code));
            $response->throw();
            $payload = $response->json();

            if (! is_array($payload)) {
                throw new \RuntimeException('MACRA licensing API returned an invalid response.');
            }

            return array_merge($payload, [
                'holder' => $operator->name,
                'registry' => 'macra-api',
            ]);
        }

        $records = (array) config('dpcris.mock_licensing', []);
        $code = strtoupper($operator->short_code);

        if (isset($records[$code])) {
            return [
                'licence_no' => $records[$code]['licence_no'],
                'category' => $records[$code]['category'],
                'status' => $records[$code]['status'],
                'issued_at' => $records[$code]['issued_at'],
                'expires_at' => $records[$code]['expires_at'],
                'holder' => $operator->name,
                'coverage' => $records[$code]['coverage'] ?? ['domestic', 'last_mile'],
                'registry' => 'simulated-macra-registry',
            ];
        }

        return [
            'licence_no' => 'MOCK-MACRA-UNKNOWN-'.$code,
            'category' => null,
            'status' => 'pending',
            'issued_at' => null,
            'expires_at' => null,
            'holder' => $operator->name,
            'coverage' => [],
            'registry' => 'simulated-macra-registry',
        ];
    }

    /**
     * Snapshot of the operator's licence position at a moment in time.
     *
     * @return array{licence_id: int|null, licence_no: string|null, category: string|null, status: string, issued_at: string|null, expires_at: string|null, source: string|null, raw_payload_hash: string|null, valid: bool}
     */
    public function statusAt(Operator|int $operator, mixed $at = null): array
    {
        $operatorId = $operator instanceof Operator ? $operator->id : $operator;
        $at = $at ? Carbon::parse($at) : now();

        $licence = OperatorLicence::query()
            ->where('operator_id', $operatorId)
            ->orderByDesc('last_synced_at')
            ->orderByDesc('id')
            ->first();

        if ($licence === null) {
            return [
                'licence_id' => null,
                'licence_no' => null,
                'category' => null,
                'status' => 'missing',
                'issued_at' => null,
                'expires_at' => null,
                'source' => null,
                'raw_payload_hash' => null,
                'valid' => false,
            ];
        }

        $status = 'valid';
        if (! in_array($licence->status, ['active', 'valid'], true)) {
            $status = $licence->status === 'suspended' ? 'suspended' : 'invalid';
        } elseif ($licence->expires_at !== null && $licence->expires_at->copy()->endOfDay()->lt($at)) {
            $status = 'expired';
        }

        return [
            'licence_id' => $licence->id,
            'licence_no' => $licence->licence_no,
            'category' => $licence->category,
            'status' => $status,
            'issued_at' => $licence->issued_at?->toDateString(),
            'expires_at' => $licence->expires_at?->toDateString(),
            'source' => $licence->source,
            'raw_payload_hash' => $licence->raw_payload_hash,
            'valid' => $status === 'valid',
        ];
    }

    public function coversServiceType(Operator|int $operator, string $serviceType): bool
    {
        $operatorId = $operator instanceof Operator ? $operator->id : $operator;
        $licence = OperatorLicence::query()
            ->where('operator_id', $operatorId)
            ->orderByDesc('last_synced_at')
            ->orderByDesc('id')
            ->first();

        $coverage = $licence?->raw_payload['coverage'] ?? null;

        if (! is_array($coverage)) {
            return true;
        }

        $needed = strtolower($serviceType) === 'cross_border' ? 'cross_border' : 'domestic';

        return in_array($needed, $coverage, true);
    }
}
