<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\RevenueAssuranceService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    private string $period;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->period = app(RevenueAssuranceService::class)->availablePeriods()[0];
    }

    public function test_macra_report_page_shows_period_and_download_links(): void
    {
        $officer = User::query()->where('email', 'macra.officer@dpcris.mw')->firstOrFail();

        $this->actingAs($officer)
            ->withSession(['mfa_passed_at' => now()->toIso8601String()])
            ->get(route('macra.reports.index', ['period' => $this->period]))
            ->assertOk()
            ->assertSee('Download CSV')
            ->assertSee('Download PDF')
            ->assertSee('Fees and revenue reconciliation for '.$this->period);
    }

    public function test_macra_report_exports_csv_and_pdf(): void
    {
        $officer = User::query()->where('email', 'macra.officer@dpcris.mw')->firstOrFail();
        $session = ['mfa_passed_at' => now()->toIso8601String()];

        $csv = $this->actingAs($officer)->withSession($session)
            ->get(route('macra.reports.export', ['format' => 'csv', 'period' => $this->period]));

        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertStringContainsString(
            'attachment; filename="dpcris-regulatory-report-'.$this->period.'.csv"',
            (string) $csv->headers->get('Content-Disposition'),
        );
        $csvBody = (string) $csv->getContent();
        $this->assertStringContainsString('DPCRIS regulatory report', $csvBody);
        $this->assertStringContainsString('Recorded charges (MWK)', $csvBody);
        $this->assertStringContainsString('TOTAL', $csvBody);

        $pdf = $this->actingAs($officer)->withSession($session)
            ->get(route('macra.reports.export', ['format' => 'pdf', 'period' => $this->period]));

        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringContainsString(
            'attachment; filename="dpcris-regulatory-report-'.$this->period.'.pdf"',
            (string) $pdf->headers->get('Content-Disposition'),
        );
        $pdfBody = (string) $pdf->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdfBody);
        $this->assertStringEndsWith("%%EOF\n", $pdfBody);
    }

    public function test_macra_report_rejects_unknown_export_format(): void
    {
        $officer = User::query()->where('email', 'macra.officer@dpcris.mw')->firstOrFail();

        $this->actingAs($officer)
            ->withSession(['mfa_passed_at' => now()->toIso8601String()])
            ->get('/macra/reports/export/xlsx')
            ->assertNotFound();
    }

    public function test_operator_report_page_and_exports_use_the_period_figures(): void
    {
        $operatorAdmin = User::query()->where('email', 'admin@mkc.mock')->firstOrFail();

        $this->actingAs($operatorAdmin)
            ->get(route('operator.reports.index', ['period' => $this->period]))
            ->assertOk()
            ->assertSee('Download CSV')
            ->assertSee('Download PDF')
            ->assertSee('Fees and revenue for '.$this->period);

        $csv = $this->actingAs($operatorAdmin)
            ->get(route('operator.reports.export', ['format' => 'csv', 'period' => $this->period]));

        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertStringContainsString(
            'attachment; filename="dpcris-MKC-report-'.$this->period.'.csv"',
            (string) $csv->headers->get('Content-Disposition'),
        );
        $csvBody = (string) $csv->getContent();
        $this->assertStringContainsString('DPCRIS operator report', $csvBody);
        $this->assertStringContainsString('Fee assessed (MWK)', $csvBody);

        $pdf = $this->actingAs($operatorAdmin)
            ->get(route('operator.reports.export', ['format' => 'pdf', 'period' => $this->period]));

        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringContainsString(
            'attachment; filename="dpcris-MKC-report-'.$this->period.'.pdf"',
            (string) $pdf->headers->get('Content-Disposition'),
        );
        $pdfBody = (string) $pdf->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdfBody);
        $this->assertStringEndsWith("%%EOF\n", $pdfBody);
    }
}
