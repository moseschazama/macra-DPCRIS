<?php

namespace App\Services;

use App\Models\Parcel;
use App\Support\QrCode;

/**
 * Builds the QR payload and the printed parcel label.
 * The payload is a public tracking link, so no personal data travels in the code.
 */
class ParcelLabelService
{
    public function payload(Parcel $parcel): string
    {
        return route('portal.track', ['tracking_no' => $parcel->tracking_no]);
    }

    /**
     * @return array{
     *     tracking_no: string,
     *     operator: string,
     *     route: string,
     *     service_type: string,
     *     weight_kg: string,
     *     charge_mwk: string,
     *     registered_at: string|null,
     *     payload: string,
     *     matrix: array<int, string>
     * }
     */
    public function label(Parcel $parcel): array
    {
        $parcel->loadMissing(['operator', 'originDistrict', 'destinationDistrict']);

        $payload = $this->payload($parcel);

        return [
            'tracking_no' => (string) $parcel->tracking_no,
            'operator' => (string) ($parcel->operator?->name ?? ''),
            'route' => trim(($parcel->originDistrict?->name ?? '').' → '.($parcel->destinationDistrict?->name ?? ''), ' →'),
            'service_type' => ucfirst(str_replace('_', ' ', (string) ($parcel->service_type ?? 'standard'))),
            'weight_kg' => number_format((float) $parcel->weight_kg, 2).' kg',
            'charge_mwk' => $parcel->applied_tariff_mwk !== null
                ? 'MWK '.number_format((float) $parcel->applied_tariff_mwk, 2)
                : 'not recorded',
            'registered_at' => $parcel->registered_at?->toIso8601String(),
            'payload' => $payload,
            'matrix' => $this->matrix($payload),
        ];
    }

    /**
     * Rows of '0' and '1' so that a mobile client can paint the code.
     *
     * @return array<int, string>
     */
    public function matrix(string $payload): array
    {
        return array_map(
            fn (array $row) => implode('', array_map(fn (bool $dark) => $dark ? '1' : '0', $row)),
            QrCode::matrix($payload),
        );
    }

    public function svg(Parcel $parcel, int $moduleSize = 4): string
    {
        return QrCode::svg($this->payload($parcel), $moduleSize);
    }
}
