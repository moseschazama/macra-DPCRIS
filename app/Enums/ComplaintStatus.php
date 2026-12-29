<?php

namespace App\Enums;

enum ComplaintStatus: string
{
    case Submitted = 'submitted';
    case Acknowledged = 'acknowledged';
    case Investigating = 'investigating';
    case Escalated = 'escalated';
    case Resolved = 'resolved';
    case Rejected = 'rejected';
    case Closed = 'closed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Submitted => 'bg-slate-100 text-slate-700',
            self::Acknowledged, self::Investigating => 'bg-sky-100 text-sky-800',
            self::Escalated => 'bg-purple-100 text-purple-800',
            self::Resolved => 'bg-emerald-100 text-emerald-800',
            self::Rejected, self::Closed => 'bg-rose-100 text-rose-800',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
