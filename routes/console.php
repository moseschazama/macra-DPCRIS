<?php

use App\Models\Notification;
use App\Models\Parcel;
use App\Models\User;
use App\Services\ComplianceMonitor;
use App\Services\Integrations\NotificationGateway;
use App\Services\IntegrityVerifier;
use App\Services\LicensingService;
use App\Services\RetentionService;
use App\Services\TotpService;
use App\Services\TraceService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('standards:evaluate {--operator=} {--limit=200}', function (ComplianceMonitor $monitor): void {
    $query = Parcel::query()
        ->active()
        ->with(['serviceStandard', 'licenceSnapshot', 'operator', 'lastEvent']);

    if ($this->option('operator')) {
        $query->where('operator_id', (int) $this->option('operator'));
    }

    $parcels = $query->orderBy('id')->limit((int) $this->option('limit'))->get();
    $states = [];

    foreach ($parcels as $parcel) {
        $result = $monitor->evaluate($parcel);
        $state = $result['state']->value;
        $states[$state] = ($states[$state] ?? 0) + 1;
    }

    $this->info(sprintf(
        'Evaluated %d active parcel(s). States: %s',
        $parcels->count(),
        $states === [] ? 'none' : json_encode($states),
    ));
})->purpose('Re-run service standard, delay risk and alert evaluation for active parcels');

Artisan::command('licensing:sync', function (LicensingService $licensing): void {
    $synced = $licensing->syncAll();

    foreach ($synced as $licence) {
        $this->line(sprintf('%-10s %s [%s] expires %s', $licence->licence_no, 'operator#'.$licence->operator_id, $licence->status, $licence->expires_at?->toDateString() ?? 'n/a'));
    }

    $this->info(sprintf('Synced %d licence record(s) from the simulated MACRA registry.', count($synced)));
})->purpose('Refresh operator licences from the simulated MACRA registry connector');

Artisan::command('traces:escalate', function (TraceService $traces): void {
    $count = $traces->escalateOverdue();

    $this->info(sprintf('Escalated %d overdue trace(s).', $count));
})->purpose('Escalate open traces whose response window has elapsed');

Artisan::command('audit:verify', function (IntegrityVerifier $verifier): int {
    $result = $verifier->all();

    $audit = $result['audit'];
    $parcels = $result['parcels'];

    $this->line(sprintf('Audit chain: %s (%d record(s) checked%s)', $audit['ok'] ? 'OK' : 'BROKEN', $audit['checked'], $audit['broken_at'] !== null ? ', first break at #'.$audit['broken_at'] : ''));
    $this->line(sprintf('Parcel event chains: %s (%d parcel(s), %d event(s) checked%s)', $parcels['ok'] ? 'OK' : 'BROKEN', $parcels['checked_parcels'], $parcels['checked_events'], $parcels['broken_parcels'] !== [] ? ', broken parcels: '.implode(',', $parcels['broken_parcels']) : ''));

    if ($result['ok']) {
        $this->info('All hash chains verified.');

        return 0;
    }

    $this->error('Integrity verification failed.');

    return 1;
})->purpose('Verify the audit log hash chain and every parcel event hash chain');

Artisan::command('privacy:anonymise', function (RetentionService $retention): void {
    $counts = $retention->anonymise();

    foreach ($counts as $key => $value) {
        $this->line(sprintf('%s: %d', $key, $value));
    }

    $this->info('Retention policy applied.');
})->purpose('Anonymise personal data past the retention window and purge expired transient records');

Artisan::command('dpcris:totp {email}', function (string $email, TotpService $totp): int {
    $user = User::query()->where('email', $email)->first();

    if ($user === null) {
        $this->error('No user found with email '.$email);

        return 1;
    }

    if ($user->mfa_secret === null) {
        $this->error('This user has no MFA secret enrolled. Sign in via the web portal to enrol.');

        return 1;
    }

    $code = $totp->code((string) $user->mfa_secret);
    $remaining = 30 - (time() % 30);

    $this->info(sprintf('Current TOTP code for %s: %s (valid for %d s)', $user->email, $code, $remaining));

    return 0;
})->purpose('Print the current TOTP code for a user (local demo and support use)');

Artisan::command('notifications:send {--limit=100}', function (NotificationGateway $gateway): int {
    $notifications = Notification::query()
        ->whereIn('status', ['queued', 'failed'])
        ->where('attempts', '<', 5)
        ->orderBy('id')
        ->limit((int) $this->option('limit'))
        ->get();

    foreach ($notifications as $notification) {
        $gateway->send($notification);
    }

    $this->info(sprintf('Processed %d queued notification(s).', $notifications->count()));

    return 0;
})->purpose('Deliver queued SMS, WhatsApp and email notifications through configured gateways');

Schedule::command('standards:evaluate')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('traces:escalate')->everyTenMinutes()->withoutOverlapping();
Schedule::command('licensing:sync')->hourly();
Schedule::command('privacy:anonymise')->dailyAt('02:00');
Schedule::command('notifications:send')->everyMinute()->withoutOverlapping();
