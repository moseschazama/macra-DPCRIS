<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class ParcelEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'parcel_id',
        'operator_id',
        'client_event_id',
        'type',
        'occurred_at',
        'received_at',
        'source',
        'actor_type',
        'agent_id',
        'user_id',
        'branch_id',
        'district_id',
        'latitude',
        'longitude',
        'notes',
        'payload',
        'sequence',
        'prev_hash',
        'hash',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'received_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'payload' => 'array',
            'sequence' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Parcel, $this> */
    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }

    /** @return BelongsTo<Operator, $this> */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    /** @return BelongsTo<Agent, $this> */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<District, $this> */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /** @return HasMany<EvidenceFile, $this> */
    public function evidenceFiles(): HasMany
    {
        return $this->hasMany(EvidenceFile::class);
    }

    /**
     * Canonical hash input so any verifier can recompute the chain deterministically.
     *
     * @param  array<string, mixed>  $data
     */
    public static function hashFor(array $data, ?string $prevHash): string
    {
        $canonical = json_encode([
            'parcel_id' => (int) ($data['parcel_id'] ?? 0),
            'operator_id' => (int) ($data['operator_id'] ?? 0),
            'client_event_id' => (string) ($data['client_event_id'] ?? ''),
            'type' => (string) ($data['type'] ?? ''),
            'occurred_at' => Carbon::parse($data['occurred_at'] ?? now())->utc()->format('Y-m-d\TH:i:s\Z'),
            'sequence' => (int) ($data['sequence'] ?? 0),
            'source' => (string) ($data['source'] ?? 'dashboard'),
            'actor_type' => (string) ($data['actor_type'] ?? 'system'),
            'agent_id' => isset($data['agent_id']) ? (int) $data['agent_id'] : null,
            'branch_id' => isset($data['branch_id']) ? (int) $data['branch_id'] : null,
            'district_id' => isset($data['district_id']) ? (int) $data['district_id'] : null,
            'latitude' => isset($data['latitude']) ? number_format((float) $data['latitude'], 7, '.', '') : null,
            'longitude' => isset($data['longitude']) ? number_format((float) $data['longitude'], 7, '.', '') : null,
            'notes' => $data['notes'] ?? null,
            'prev_hash' => $prevHash,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return hash('sha256', (string) $canonical);
    }

    public function verifyHash(): bool
    {
        return hash_equals($this->hash, self::hashFor($this->getAttributes(), $this->prev_hash));
    }
}
