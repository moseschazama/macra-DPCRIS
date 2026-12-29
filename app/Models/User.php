<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'operator_id',
        'branch_id',
        'status',
        'must_change_password',
        'mfa_confirmed_at',
        'mfa_last_used_step',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'mfa_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'mfa_secret' => 'encrypted',
            'mfa_confirmed_at' => 'datetime',
            'mfa_last_used_step' => 'integer',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Operator, $this> */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /** @return HasOne<Agent, $this> */
    public function agent(): HasOne
    {
        return $this->hasOne(Agent::class);
    }

    /** @return HasOne<Customer, $this> */
    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    /** @return HasOne<Merchant, $this> */
    public function merchant(): HasOne
    {
        return $this->hasOne(Merchant::class);
    }

    public function hasRole(string $role): bool
    {
        return $this->roles->contains('name', $role);
    }

    public function hasAnyRole(array $roles): bool
    {
        return $this->roles->whereIn('name', $roles)->isNotEmpty();
    }

    public function primaryRole(): ?UserRole
    {
        $role = $this->roles->first();

        return $role ? UserRole::tryFrom($role->name) : null;
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->hasRole('macra_admin')) {
            return true;
        }

        return $this->roles->flatMap(fn (Role $role) => $role->permissions->pluck('name'))->contains($permission);
    }

    public function isMacra(): bool
    {
        return $this->hasAnyRole(['macra_admin', 'macra_officer']);
    }

    public function isOperatorStaff(): bool
    {
        return $this->hasAnyRole(['operator_admin', 'branch_manager']);
    }

    public function isAgent(): bool
    {
        return $this->hasRole('agent');
    }

    public function homeRouteName(): string
    {
        return $this->primaryRole()?->homeRoute() ?? 'portal.track';
    }
}
