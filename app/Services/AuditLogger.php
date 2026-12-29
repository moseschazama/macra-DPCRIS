<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuditLogger
{
    public function log(
        string $action,
        ?Model $entity = null,
        array $meta = [],
        ?int $actorId = null,
        ?string $actorType = null,
        ?string $actorLabel = null,
    ): AuditLog {
        return DB::transaction(function () use ($action, $entity, $meta, $actorId, $actorType, $actorLabel): AuditLog {
            $previous = AuditLog::query()->orderByDesc('id')->lockForUpdate()->first();

            $request = app()->runningInConsole() ? null : request();
            $user = auth()->user();

            $data = [
                'occurred_at' => now(),
                'actor_type' => $actorType ?? ($user ? 'user' : ($request ? 'guest' : 'system')),
                'actor_id' => $actorId ?? $user?->getAuthIdentifier(),
                'actor_label' => $actorLabel ?? $user?->name ?? ($request ? 'guest' : 'system'),
                'action' => $action,
                'entity_type' => $entity ? $entity::class : null,
                'entity_id' => $entity?->getKey() !== null ? (string) $entity->getKey() : null,
                'ip' => $request?->ip(),
                'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
                'request_id' => $request?->attributes->get('request_id'),
                'meta' => $meta === [] ? null : $meta,
                'created_at' => now(),
            ];

            $data['prev_hash'] = $previous?->hash;
            $data['hash'] = AuditLog::hashFor($data, $previous?->hash);

            return AuditLog::query()->create($data);
        });
    }

    /**
     * Recompute every hash in sequence and report the first tampered record.
     *
     * @return array{ok: bool, checked: int, broken_at: int|null}
     */
    public function verifyChain(): array
    {
        $checked = 0;
        $previous = null;
        $brokenAt = null;

        foreach (AuditLog::query()->orderBy('id')->cursor() as $log) {
            $checked++;

            if ($log->prev_hash !== $previous || ! $log->verifyHash()) {
                $brokenAt = $log->id;
                break;
            }

            $previous = $log->hash;
        }

        return ['ok' => $brokenAt === null, 'checked' => $checked, 'broken_at' => $brokenAt];
    }
}
