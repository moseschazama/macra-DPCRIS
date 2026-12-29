<?php

namespace App\Support;

class ParcelEventLabel
{
    public static function for(string $type): string
    {
        return match ($type) {
            'registered' => 'Registered',
            'dispatched' => 'Dispatched',
            'in_transit' => 'In transit',
            'arrived' => 'Arrived',
            'collected' => 'Collected',
            'exception' => 'Exception reported',
            'cancelled' => 'Cancelled',
            'returned' => 'Returned',
            default => ucfirst($type),
        };
    }
}
