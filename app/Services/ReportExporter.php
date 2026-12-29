<?php

namespace App\Services;

use App\Models\ComplianceAlert;
use App\Models\Operator;
use App\Models\Parcel;
use App\Models\ReconciliationException;
use App\Support\PdfDocument;

/**
 * Builds CSV and PDF downloads for the MACRA and operator report pages.
 * Both formats use the same figures that the pages display.
 */
class ReportExporter
{
    public function __construct(
        private readonly ReportingService $reporting,
        private readonly RevenueAssuranceService $revenue,
    ) {}

    public function defaultPeriod(?string $period): string
    {
        return $this->revenue->normalizePeriod($period ?? ($this->revenue->availablePeriods()[0] ?? now()->format('Y-m')));
    }

    public function macraCsv(string $period): string
    {
        $period = $this->defaultPeriod($period);
        $overview = $this->reporting->macraOverview();
        $revenue = $this->revenue->overview($period);

        $lines = [];
        $lines[] = ['DPCRIS regulatory report'];
        $lines[] = ['Generated', now()->format('Y-m-d H:i')];
        $lines[] = ['Period', $period];
        $lines[] = ['Operators', $overview['operators_count']];
        $lines[] = ['Total parcels', $overview['total_parcels']];
        $lines[] = ['On-time rate (%)', $overview['on_time_rate'] ?? ''];
        $lines[] = ['Open alerts', $overview['open_alerts']];
        $lines[] = [];
        $lines[] = [
            'Operator', 'Licence valid', 'Parcels', 'Delivered', 'On-time %', 'Delayed', 'At risk',
            'Open alerts', 'Open traces', 'Open complaints', 'Tariff mismatches',
            'Recorded parcels', 'Declared parcels', 'Recorded charges (MWK)', 'Declared revenue (MWK)',
            'Revenue variance (MWK)', 'Assessed fee (MWK)', 'Paid (MWK)', 'Outstanding (MWK)', 'Fee status', 'Open exceptions',
        ];

        $exceptions = $this->openExceptionCounts($period);

        foreach ($overview['operators'] as $row) {
            $revenueRow = collect($revenue['operators'])->firstWhere('operator.id', $row['operator']->id);
            $lines[] = [
                $row['operator']->name,
                $row['licence_valid'] ? 'Yes' : 'No',
                $row['total_parcels'],
                $row['delivered_parcels'],
                $row['on_time_rate'] ?? '',
                $row['delayed_parcels'],
                $row['at_risk_parcels'],
                $row['open_alerts'],
                $row['open_traces'],
                $row['open_complaints'],
                $row['tariff_mismatch_count'],
                $revenueRow['recorded_parcels'] ?? 0,
                $revenueRow['declared_parcels'] ?? '',
                number_format((float) ($revenueRow['charges_mwk'] ?? 0), 2, '.', ''),
                $revenueRow['declared_revenue_mwk'] !== null ? number_format((float) $revenueRow['declared_revenue_mwk'], 2, '.', '') : '',
                $revenueRow['revenue_variance_mwk'] !== null ? number_format((float) $revenueRow['revenue_variance_mwk'], 2, '.', '') : '',
                $revenueRow['assessment'] !== null ? number_format((float) $revenueRow['assessed_mwk'], 2, '.', '') : '',
                $revenueRow['assessment'] !== null ? number_format((float) $revenueRow['paid_mwk'], 2, '.', '') : '',
                $revenueRow['assessment'] !== null ? number_format((float) $revenueRow['outstanding_mwk'], 2, '.', '') : 'not assessed',
                $exceptions[$row['operator']->id] ?? 0,
            ];
        }

        $lines[] = [
            'TOTAL', '', $overview['total_parcels'], '', '', $overview['delayed_parcels'], $overview['at_risk_parcels'],
            $overview['open_alerts'], $overview['open_traces'], $overview['open_complaints'], $overview['tariff_mismatch_count'],
            $revenue['totals']['recorded_parcels'], $revenue['totals']['declared_parcels'],
            number_format($revenue['totals']['charges_mwk'], 2, '.', ''),
            number_format($revenue['totals']['declared_revenue_mwk'], 2, '.', ''),
            number_format($revenue['totals']['revenue_variance_mwk'], 2, '.', ''),
            number_format($revenue['totals']['assessed_mwk'], 2, '.', ''),
            number_format($revenue['totals']['paid_mwk'], 2, '.', ''),
            number_format($revenue['totals']['outstanding_mwk'], 2, '.', ''),
            '',
            $revenue['totals']['open_exceptions'],
        ];

        return $this->toCsv($lines);
    }

    public function macraPdf(string $period): string
    {
        $period = $this->defaultPeriod($period);
        $overview = $this->reporting->macraOverview();
        $revenue = $this->revenue->overview($period);

        $pdf = new PdfDocument('DPCRIS regulatory report', 'Malawi Communications Regulatory Authority · period '.$period.' · generated '.now()->format('d M Y H:i'));
        $pdf->title();

        $pdf->heading('Service overview');
        $pdf->table(
            ['Measure', 'Value'],
            [
                ['Operators', (string) $overview['operators_count']],
                ['Total parcels', number_format($overview['total_parcels'])],
                ['Active parcels', number_format($overview['active_parcels'])],
                ['Delayed parcels', number_format($overview['delayed_parcels'])],
                ['On-time collection rate', $overview['on_time_rate'] !== null ? $overview['on_time_rate'].'%' : 'no deliveries yet'],
                ['Open compliance alerts', number_format($overview['open_alerts'])],
                ['Open traces', number_format($overview['open_traces'])],
                ['Open complaints', number_format($overview['open_complaints'])],
                ['Tariff mismatches', number_format($overview['tariff_mismatch_count'])],
            ],
            [260, 250],
        );

        $pdf->heading('Fees and revenue for '.$period);
        $pdf->table(
            ['Measure', 'Value (MWK)'],
            [
                ['Recorded charges', number_format($revenue['totals']['charges_mwk'], 2)],
                ['Tariff expected revenue', number_format($revenue['totals']['expected_mwk'], 2)],
                ['Declared revenue', number_format($revenue['totals']['declared_revenue_mwk'], 2)],
                ['Revenue variance', number_format($revenue['totals']['revenue_variance_mwk'], 2)],
                ['Fee assessed', number_format($revenue['totals']['assessed_mwk'], 2)],
                ['Fee paid', number_format($revenue['totals']['paid_mwk'], 2)],
                ['Fee outstanding', number_format($revenue['totals']['outstanding_mwk'], 2)],
                ['Open reconciliation exceptions', number_format($revenue['totals']['open_exceptions'])],
            ],
            [260, 250],
        );

        $pdf->heading('Operator performance');
        $rows = [];
        foreach ($overview['operators'] as $row) {
            $rows[] = [
                $row['operator']->name,
                $row['licence_valid'] ? 'Yes' : 'No',
                number_format($row['total_parcels']),
                $row['on_time_rate'] !== null ? $row['on_time_rate'].'%' : '-',
                number_format($row['delayed_parcels']),
                number_format($row['open_alerts']),
                number_format($row['open_complaints']),
                number_format($row['revenue_applied_mwk'], 0),
            ];
        }
        $pdf->table(
            ['Operator', 'Licence', 'Parcels', 'On time', 'Delayed', 'Alerts', 'Complaints', 'Charges'],
            $rows,
            [150, 48, 52, 52, 55, 48, 62, 86],
        );

        $pdf->heading('Fee and revenue reconciliation by operator');
        $feeRows = [];
        foreach ($revenue['operators'] as $row) {
            $feeRows[] = [
                $row['operator']->name,
                number_format($row['recorded_parcels']),
                $row['declared_parcels'] !== null ? number_format($row['declared_parcels']) : '-',
                number_format($row['charges_mwk'], 0),
                $row['declared_revenue_mwk'] !== null ? number_format($row['declared_revenue_mwk'], 0) : '-',
                $row['revenue_variance_mwk'] !== null ? number_format($row['revenue_variance_mwk'], 0) : '-',
                $row['assessment'] !== null ? number_format($row['assessed_mwk'], 0) : '-',
                $row['assessment'] !== null ? number_format($row['outstanding_mwk'], 0) : '-',
                number_format($row['open_exceptions']),
            ];
        }
        $pdf->table(
            ['Operator', 'Recorded', 'Declared', 'Charges', 'Declared rev.', 'Variance', 'Fee', 'Outstanding', 'Exceptions'],
            $feeRows,
            [130, 52, 52, 62, 66, 58, 52, 70, 56],
        );

        $exceptions = ReconciliationException::query()
            ->with('operator')
            ->where('period', $period)
            ->whereIn('status', ReconciliationException::OPEN_STATUSES)
            ->orderByDesc('detected_at')
            ->limit(25)
            ->get();

        $pdf->heading('Open reconciliation exceptions');
        $pdf->table(
            ['Reference', 'Operator', 'Type', 'Severity', 'Detail'],
            $exceptions->map(fn (ReconciliationException $exception) => [
                $exception->reference,
                $exception->operator?->name ?? '-',
                ReconciliationException::typeLabel($exception->type),
                ucfirst($exception->severity),
                $exception->description,
            ])->all(),
            [64, 88, 148, 46, 168],
            7.5,
        );

        return $pdf->output();
    }

    public function operatorCsv(Operator $operator, string $period): string
    {
        $period = $this->defaultPeriod($period);
        $summary = $this->reporting->operatorSummary($operator);
        $recorded = $this->revenue->recordedTotals($operator->id, $period);
        $declaration = $operator->revenueDeclarations()->where('period', $period)->first();
        $assessment = $operator->feeAssessments()->where('period', $period)->first();

        $lines = [];
        $lines[] = ['DPCRIS operator report', $operator->name];
        $lines[] = ['Generated', now()->format('Y-m-d H:i')];
        $lines[] = ['Period', $period];
        $lines[] = [];
        $lines[] = ['Measure', 'Value'];
        $lines[] = ['Licence valid', $summary['licence_valid'] ? 'Yes' : 'No'];
        $lines[] = ['Licence number', $summary['licence_no'] ?? ''];
        $lines[] = ['Total parcels', $summary['total_parcels']];
        $lines[] = ['Delivered', $summary['delivered_parcels']];
        $lines[] = ['Active', $summary['active_parcels']];
        $lines[] = ['Delayed', $summary['delayed_parcels']];
        $lines[] = ['At risk', $summary['at_risk_parcels']];
        $lines[] = ['On-time rate (%)', $summary['on_time_rate'] ?? ''];
        $lines[] = ['Open alerts', $summary['open_alerts']];
        $lines[] = ['High alerts', $summary['high_alerts']];
        $lines[] = ['Open traces', $summary['open_traces']];
        $lines[] = ['Open complaints', $summary['open_complaints']];
        $lines[] = ['Recorded charges for period (MWK)', number_format($recorded['charges_mwk'], 2, '.', '')];
        $lines[] = ['Tariff expected revenue (MWK)', number_format($recorded['expected_mwk'], 2, '.', '')];
        $lines[] = ['Declared parcels', $declaration?->declared_parcels ?? ''];
        $lines[] = ['Declared revenue (MWK)', $declaration !== null ? number_format((float) $declaration->declared_revenue_mwk, 2, '.', '') : ''];
        $lines[] = ['Fee assessed (MWK)', $assessment !== null ? number_format((float) $assessment->assessed_mwk, 2, '.', '') : ''];
        $lines[] = ['Fee paid (MWK)', $assessment !== null ? number_format((float) $assessment->paid_mwk, 2, '.', '') : ''];
        $lines[] = ['Fee outstanding (MWK)', $assessment !== null ? number_format((float) $assessment->outstanding_mwk, 2, '.', '') : ''];
        $lines[] = ['Fee status', $assessment?->statusLabel() ?? 'not assessed'];
        $lines[] = [];

        $lines[] = ['Parcels by destination district', 'Parcels', 'Active', 'Delayed'];
        foreach ($this->destinationRows($operator) as [$district, $count, $active, $delayed]) {
            $lines[] = [$district, $count, $active, $delayed];
        }
        $lines[] = [];

        $lines[] = ['Alerts by rule', 'Total'];
        foreach ($this->alertRows($operator) as [$label, $total]) {
            $lines[] = [$label, $total];
        }

        return $this->toCsv($lines);
    }

    public function operatorPdf(Operator $operator, string $period): string
    {
        $period = $this->defaultPeriod($period);
        $summary = $this->reporting->operatorSummary($operator);
        $recorded = $this->revenue->recordedTotals($operator->id, $period);
        $declaration = $operator->revenueDeclarations()->where('period', $period)->first();
        $assessment = $operator->feeAssessments()->where('period', $period)->first();

        $pdf = new PdfDocument('DPCRIS operator report', $operator->name.' · period '.$period.' · generated '.now()->format('d M Y H:i'));
        $pdf->title();

        $pdf->heading('Service performance');
        $pdf->table(
            ['Measure', 'Value'],
            [
                ['Licence', ($summary['licence_no'] ?? 'not on record').' · '.($summary['licence_valid'] ? 'valid' : 'not valid')],
                ['Total parcels', number_format($summary['total_parcels'])],
                ['Delivered', number_format($summary['delivered_parcels'])],
                ['Active', number_format($summary['active_parcels'])],
                ['Delayed', number_format($summary['delayed_parcels'])],
                ['At risk', number_format($summary['at_risk_parcels'])],
                ['On-time rate', $summary['on_time_rate'] !== null ? $summary['on_time_rate'].'%' : 'no deliveries yet'],
                ['Open alerts', number_format($summary['open_alerts']).' ('.number_format($summary['high_alerts']).' high or critical)'],
                ['Open traces', number_format($summary['open_traces'])],
                ['Open complaints', number_format($summary['open_complaints'])],
            ],
            [260, 250],
        );

        $pdf->heading('Fees and revenue for '.$period);
        $pdf->table(
            ['Measure', 'Value'],
            [
                ['Recorded charges (MWK)', number_format($recorded['charges_mwk'], 2)],
                ['Tariff expected revenue (MWK)', number_format($recorded['expected_mwk'], 2)],
                ['Declared parcels', $declaration?->declared_parcels !== null ? number_format($declaration->declared_parcels) : 'no declaration'],
                ['Declared revenue (MWK)', $declaration !== null ? number_format((float) $declaration->declared_revenue_mwk, 2) : 'no declaration'],
                ['Fee assessed (MWK)', $assessment !== null ? number_format((float) $assessment->assessed_mwk, 2) : 'not assessed'],
                ['Fee paid (MWK)', $assessment !== null ? number_format((float) $assessment->paid_mwk, 2) : '-'],
                ['Fee outstanding (MWK)', $assessment !== null ? number_format((float) $assessment->outstanding_mwk, 2) : '-'],
                ['Fee status', $assessment?->statusLabel() ?? 'not assessed'],
            ],
            [260, 250],
        );

        $pdf->heading('Parcels by destination district');
        $pdf->table(
            ['District', 'Parcels', 'Active', 'Delayed'],
            array_map(fn (array $row) => [(string) $row[0], (string) $row[1], (string) $row[2], (string) $row[3]], $this->destinationRows($operator)),
            [260, 90, 80, 80],
        );

        $pdf->heading('Alerts by rule');
        $pdf->table(
            ['Rule', 'Total'],
            array_map(fn (array $row) => [(string) $row[0], (string) $row[1]], $this->alertRows($operator)),
            [340, 120],
        );

        return $pdf->output();
    }

    public function macraFilename(string $period, string $format): string
    {
        return 'dpcris-regulatory-report-'.$this->defaultPeriod($period).'.'.$format;
    }

    public function operatorFilename(Operator $operator, string $period, string $format): string
    {
        return 'dpcris-'.$operator->short_code.'-report-'.$this->defaultPeriod($period).'.'.$format;
    }

    /**
     * @return array<int, array<int, int|string>>
     */
    private function destinationRows(Operator $operator): array
    {
        return Parcel::query()
            ->where('operator_id', $operator->id)
            ->with('destinationDistrict')
            ->get()
            ->groupBy(fn (Parcel $parcel) => $parcel->destinationDistrict?->name ?? 'Unknown')
            ->map(fn ($group, $district) => [
                $district,
                $group->count(),
                $group->filter(fn (Parcel $parcel) => ! $parcel->isTerminal())->count(),
                $group->filter(fn (Parcel $parcel) => $parcel->service_state === 'delayed')->count(),
            ])
            ->sortByDesc(fn (array $row) => $row[1])
            ->take(10)
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<int, int|string>>
     */
    private function alertRows(Operator $operator): array
    {
        return ComplianceAlert::query()
            ->selectRaw('type, count(*) as total')
            ->where('operator_id', $operator->id)
            ->groupBy('type')
            ->orderByDesc('total')
            ->get()
            ->map(fn (ComplianceAlert $alert) => [
                ucfirst(str_replace('_', ' ', (string) $alert->type)),
                (int) $alert->getAttribute('total'),
            ])
            ->all();
    }

    /**
     * @return array<int, int>
     */
    private function openExceptionCounts(string $period): array
    {
        return ReconciliationException::query()
            ->selectRaw('operator_id, count(*) as total')
            ->where('period', $period)
            ->whereIn('status', ReconciliationException::OPEN_STATUSES)
            ->groupBy('operator_id')
            ->pluck('total', 'operator_id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function toCsv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return '';
        }

        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn ($value) => $this->csvValue($value), $row), ',', '"', '');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    private function csvValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if ($value === null) {
            return '';
        }

        // Keep the export safe to open in a spreadsheet: no formula injection.
        // A real negative number keeps its minus sign.
        $text = (string) $value;
        $first = substr($text, 0, 1);
        $risky = in_array($first, ['=', '+', '@'], true)
            || ($first === '-' && ! is_numeric($text));

        return $risky ? "'".$text : $text;
    }
}
