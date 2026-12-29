<?php

namespace App\Enums;

enum ParcelStatus: string
{
    case Registered = 'registered';
    case Dispatched = 'dispatched';
    case InTransit = 'in_transit';
    case Arrived = 'arrived';
    case Collected = 'collected';
    case Exception = 'exception';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Registered',
            self::Dispatched => 'Dispatched',
            self::InTransit => 'In transit',
            self::Arrived => 'Arrived at destination',
            self::Collected => 'Collected',
            self::Exception => 'Exception',
            self::Cancelled => 'Cancelled',
            self::Returned => 'Returned to sender',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Collected, self::Cancelled, self::Returned], true);
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Registered => 'bg-slate-100 text-slate-700',
            self::Dispatched, self::InTransit => 'bg-sky-100 text-sky-800',
            self::Arrived => 'bg-indigo-100 text-indigo-800',
            self::Collected => 'bg-emerald-100 text-emerald-800',
            self::Exception => 'bg-rose-100 text-rose-800',
            self::Cancelled, self::Returned => 'bg-amber-100 text-amber-800',
        };
    }
}
