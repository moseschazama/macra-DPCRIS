<?php

namespace App\Enums;

enum ServiceState: string
{
    case OnTime = 'on_time';
    case AtRisk = 'at_risk';
    case Delayed = 'delayed';
    case Unassessed = 'unassessed';

    public function label(): string
    {
        return match ($this) {
            self::OnTime => 'On time',
            self::AtRisk => 'At risk',
            self::Delayed => 'Delayed',
            self::Unassessed => 'Unassessed',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::OnTime => 'bg-emerald-100 text-emerald-800',
            self::AtRisk => 'bg-amber-100 text-amber-800',
            self::Delayed => 'bg-rose-100 text-rose-800',
            self::Unassessed => 'bg-slate-100 text-slate-600',
        };
    }
}
