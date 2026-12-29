<?php

namespace App\Enums;

enum AlertStatus: string
{
    case Open = 'open';
    case Acknowledged = 'acknowledged';
    case Escalated = 'escalated';
    case Resolved = 'resolved';
    case Overridden = 'overridden';
    case Closed = 'closed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Open, self::Acknowledged, self::Escalated], true);
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Open => 'bg-rose-100 text-rose-800',
            self::Acknowledged => 'bg-amber-100 text-amber-800',
            self::Escalated => 'bg-purple-100 text-purple-800',
            self::Resolved => 'bg-emerald-100 text-emerald-800',
            self::Overridden => 'bg-sky-100 text-sky-800',
            self::Closed => 'bg-slate-100 text-slate-600',
        };
    }
}
