<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Label {{ $label['tracking_no'] }}</title>
    <style>
        :root { --navy: #102A43; --teal: #087E8B; --ink: #1F2933; --muted: #52606D; --line: #D9E2EC; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; background: #F2F5F8; font-family: Inter, "Segoe UI", system-ui, sans-serif; color: var(--ink); }
        .toolbar { max-width: 640px; margin: 0 auto 16px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; }
        .toolbar a, .toolbar button {
            border: 1px solid var(--line); background: #fff; color: var(--ink); border-radius: 8px;
            padding: 8px 12px; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none;
        }
        .hint { font-size: 12px; color: var(--muted); max-width: 640px; margin: 0 auto 16px; }
        .label {
            width: 100mm; min-height: 150mm; margin: 0 auto; background: #fff;
            border: 1px solid var(--line); border-radius: 10px; padding: 8mm; display: flex; flex-direction: column; gap: 6mm;
        }
        .label-head { border-bottom: 2px solid var(--navy); padding-bottom: 4mm; }
        .label-head p { margin: 0; font-size: 10pt; font-weight: 700; color: var(--navy); letter-spacing: 0.04em; text-transform: uppercase; }
        .label-head small { color: var(--muted); font-size: 8pt; }
        .code { text-align: center; }
        .code svg { width: 52mm; height: 52mm; display: block; margin: 0 auto; }
        .tracking { font-family: "SF Mono", Consolas, monospace; font-size: 15pt; font-weight: 700; letter-spacing: 0.06em; margin: 3mm 0 1mm; text-align: center; }
        .payload { font-size: 7pt; color: var(--muted); word-break: break-all; text-align: center; }
        dl { margin: 0; display: grid; grid-template-columns: 1fr 1fr; gap: 3mm 4mm; font-size: 9pt; }
        dt { font-size: 7pt; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); }
        dd { margin: 1mm 0 0; font-weight: 600; }
        .charge { grid-column: span 2; border-top: 1px solid var(--line); padding-top: 3mm; }
        .foot { margin-top: auto; font-size: 7pt; color: var(--muted); border-top: 1px solid var(--line); padding-top: 3mm; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar, .hint { display: none; }
            .label { border: none; border-radius: 0; margin: 0; width: 100mm; height: 150mm; break-inside: avoid; }
            @page { size: 100mm 150mm; margin: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('operator.parcels.show', $parcel) }}">Back to parcel</a>
        <button type="button" onclick="window.print()">Print label</button>
    </div>
    <p class="hint">Print at 100% on a 100 mm × 150 mm label. The QR code opens the public tracking page for this parcel.</p>

    <div class="label">
        <div class="label-head">
            <p>{{ $label['operator'] !== '' ? $label['operator'] : 'DPCRIS operator' }}</p>
            <small>Parcel label · registered {{ $parcel->registered_at?->format('d M Y H:i') ?? '—' }}</small>
        </div>

        <div class="code">
            {!! $svg !!}
            <p class="tracking">{{ $label['tracking_no'] }}</p>
            <p class="payload">{{ $label['payload'] }}</p>
        </div>

        <dl>
            <div><dt>Route</dt><dd>{{ $label['route'] !== '' ? $label['route'] : '—' }}</dd></div>
            <div><dt>Service</dt><dd>{{ $label['service_type'] }}</dd></div>
            <div><dt>Weight</dt><dd>{{ $label['weight_kg'] }}</dd></div>
            <div><dt>Destination district</dt><dd>{{ $parcel->destinationDistrict?->name ?? '—' }}</dd></div>
            <div class="charge"><dt>Charge</dt><dd>{{ $label['charge_mwk'] }}</dd></div>
        </dl>

        <p class="foot">Scan the code to track this parcel. The page asks for a one-time code sent to the receiver before it shows details.</p>
    </div>
</body>
</html>
