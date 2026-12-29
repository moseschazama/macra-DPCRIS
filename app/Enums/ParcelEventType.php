<?php

namespace App\Enums;

enum ParcelEventType: string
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
            self::Arrived => 'Arrived',
            self::Collected => 'Collected',
            self::Exception => 'Exception',
            self::Cancelled => 'Cancelled',
            self::Returned => 'Returned',
        };
    }

    public function status(): ParcelStatus
    {
        return ParcelStatus::from($this->value);
    }

    public function isMilestone(): bool
    {
        return in_array($this, [self::Registered, self::Dispatched, self::InTransit, self::Arrived, self::Collected], true);
    }

    public function isNegative(): bool
    {
        return in_array($this, [self::Exception, self::Returned, self::Cancelled], true);
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
