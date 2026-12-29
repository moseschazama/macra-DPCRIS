<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'occurred_at',
        'actor_type',
        'actor_id',
        'actor_label',
        'action',
        'entity_type',
        'entity_id',
        'ip',
        'user_agent',
        'request_id',
        'meta',
        'prev_hash',
        'hash',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @param array<string, mixed> $data */
    public static function hashFor(array $data, ?string $prevHash): string
    {
        $meta = $data['meta'] ?? null;
        if (is_string($meta)) {
            $meta = json_decode($meta, true);
        }

        $canonical = json_encode([
            'occurred_at' => Carbon::parse($data['occurred_at'] ?? now())->utc()->format('Y-m-d\TH:i:s\Z'),
            'actor_type' => (string) ($data['actor_type'] ?? 'system'),
            'actor_id' => isset($data['actor_id']) ? (int) $data['actor_id'] : null,
            'actor_label' => $data['actor_label'] ?? null,
            'action' => (string) ($data['action'] ?? ''),
            'entity_type' => $data['entity_type'] ?? null,
            'entity_id' => $data['entity_id'] ?? null,
            'ip' => $data['ip'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
            'request_id' => $data['request_id'] ?? null,
            'meta' => $meta,
            'prev_hash' => $prevHash,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return hash('sha256', (string) $canonical);
    }

    public function verifyHash(): bool
    {
        return hash_equals($this->hash, self::hashFor($this->getAttributes(), $this->prev_hash));
    }
}
