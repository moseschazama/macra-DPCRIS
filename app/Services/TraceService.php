<?php

namespace App\Services;

use App\Models\ComplianceAlert;
use App\Models\Operator;
use App\Models\Parcel;
use App\Models\ParcelTrace;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TraceService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationDispatcher $notifications,
        private readonly ServiceStandardResolver $standards,
    ) {}

    public function openAutoTrace(Parcel $parcel, ?ComplianceAlert $alert, string $reason): ParcelTrace
    {
        $existing = $this->openTraceFor($parcel);
        if ($existing !== null) {
            return $existing;
        }

        $params = $this->standards->effectiveParameters($parcel->serviceStandard);
        $dueAt = now()->addHours($params['escalate_after_hours']);

        $trace = ParcelTrace::query()->create([
            'public_id' => (string) Str::ulid(),
            'reference' => $this->nextReference(),
            'parcel_id' => $parcel->id,
            'operator_id' => $parcel->operator_id,
            'alert_id' => $alert?->id,
            'reason' => Str::limit($reason, 250, ''),
            'opened_by_type' => 'system',
            'status' => 'open',
            'opened_at' => now(),
            'due_at' => $dueAt,
        ]);

        $this->audit->log('trace.opened', $trace, [
            'parcel_id' => $parcel->id,
            'reference' => $trace->reference,
            'reason' => $trace->reason,
            'alert_id' => $alert?->id,
            'due_at' => $dueAt->toIso8601String(),
        ], null, 'system', 'Automation');

        $this->notifications->notifyOperator(
            $parcel->operator,
            'trace_opened',
            "DPCRIS trace {$trace->reference} opened for parcel {$parcel->tracking_no}",
            "MACRA has opened trace {$trace->reference} for parcel {$parcel->tracking_no}. Reason: {$trace->reason}. Respond before {$dueAt->toDateTimeString()}.",
            ['trace_reference' => $trace->reference, 'parcel_id' => $parcel->id],
        );

        return $trace;
    }

    public function openManualTrace(Parcel $parcel, User $user, string $reason, ?int $dueHours = null): ParcelTrace
    {
        $existing = $this->openTraceFor($parcel);
        if ($existing !== null) {
            return $existing;
        }

        $params = $this->standards->effectiveParameters($parcel->serviceStandard);
        $dueAt = now()->addHours($dueHours ?? $params['escalate_after_hours']);

        $trace = ParcelTrace::query()->create([
            'public_id' => (string) Str::ulid(),
            'reference' => $this->nextReference(),
            'parcel_id' => $parcel->id,
            'operator_id' => $parcel->operator_id,
            'alert_id' => null,
            'reason' => Str::limit($reason, 250, ''),
            'opened_by_type' => 'user',
            'opened_by_user_id' => $user->id,
            'status' => 'open',
            'opened_at' => now(),
            'due_at' => $dueAt,
        ]);

        $this->audit->log('trace.opened_manual', $trace, [
            'parcel_id' => $parcel->id,
            'reference' => $trace->reference,
            'reason' => $trace->reason,
        ]);

        $this->notifications->notifyOperator(
            $parcel->operator,
            'trace_opened',
            "DPCRIS trace {$trace->reference} opened for parcel {$parcel->tracking_no}",
            "MACRA has opened trace {$trace->reference} for parcel {$parcel->tracking_no}. Reason: {$trace->reason}. Respond before {$dueAt->toDateTimeString()}.",
            ['trace_reference' => $trace->reference, 'parcel_id' => $parcel->id],
        );

        return $trace;
    }

    public function respond(ParcelTrace $trace, User $user, string $response): ParcelTrace
    {
        abort_unless($trace->operator_id === $user->operator_id, 403);
        abort_unless($trace->isOpen(), 422, 'Trace is already closed.');

        $trace->update([
            'operator_response' => $response,
            'responded_at' => now(),
            'status' => 'responded',
        ]);

        $this->audit->log('trace.responded', $trace, [
            'parcel_id' => $trace->parcel_id,
            'reference' => $trace->reference,
        ]);

        $this->notifications->notifyRegulator(
            'trace_responded',
            "Operator response on trace {$trace->reference}",
            "{$user->name} ({$trace->operator->name}) responded to trace {$trace->reference}: {$response}",
            ['trace_reference' => $trace->reference, 'parcel_id' => $trace->parcel_id],
        );

        return $trace->fresh();
    }

    public function close(ParcelTrace $trace, User $user, string $outcome, ?string $note = null): ParcelTrace
    {
        abort_unless($user->isMacra(), 403);

        $trace->update([
            'status' => 'closed',
            'closed_at' => now(),
            'closed_by_user_id' => $user->id,
            'outcome' => $outcome.($note ? ': '.$note : ''),
        ]);

        $this->audit->log('trace.closed', $trace, [
            'parcel_id' => $trace->parcel_id,
            'reference' => $trace->reference,
            'outcome' => $trace->outcome,
        ]);

        return $trace->fresh();
    }

    public function openTraceFor(Parcel $parcel): ?ParcelTrace
    {
        return ParcelTrace::query()
            ->where('parcel_id', $parcel->id)
            ->whereNotIn('status', ['closed', 'cancelled'])
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Escalate open traces whose response window has lapsed.
     */
    public function escalateOverdue(): int
    {
        $escalated = 0;

        $traces = ParcelTrace::query()
            ->with(['parcel', 'operator', 'alert'])
            ->whereIn('status', ['open'])
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->get();

        foreach ($traces as $trace) {
            DB::transaction(function () use ($trace): void {
                $trace->update(['status' => 'escalated']);

                if ($trace->alert !== null) {
                    $trace->alert->update(['status' => 'escalated', 'escalated_at' => now()]);
                    $trace->alert->actions()->create([
                        'actor_type' => 'system',
                        'action' => 'escalated',
                        'note' => 'Response window elapsed on trace '.$trace->reference,
                        'created_at' => now(),
                    ]);
                }

                $this->audit->log('trace.escalated', $trace, [
                    'parcel_id' => $trace->parcel_id,
                    'reference' => $trace->reference,
                ], null, 'system', 'Automation');

                if ($trace->parcel !== null) {
                    $this->notifications->notifyRegulator(
                        'trace_escalated',
                        "Trace {$trace->reference} escalated — no operator response",
                        "Trace {$trace->reference} for parcel {$trace->parcel->tracking_no} ({$trace->operator?->name}) was escalated after the response window elapsed.",
                        ['trace_reference' => $trace->reference, 'parcel_id' => $trace->parcel_id],
                    );
                }
            });

            $escalated++;
        }

        return $escalated;
    }

    private function nextReference(): string
    {
        return DB::transaction(function (): string {
            $key = 'trace.sequence.'.now()->year;
            $setting = Setting::query()->where('key', $key)->lockForUpdate()->first();
            $next = $setting ? ((int) ($setting->value['value'] ?? 0)) + 1 : 1;
            Setting::query()->updateOrCreate(['key' => $key], ['group' => 'sequence', 'value' => ['value' => $next]]);

            return sprintf('TR-%d-%04d', now()->year, $next);
        });
    }
}
