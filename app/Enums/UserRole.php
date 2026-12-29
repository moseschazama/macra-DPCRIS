<?php

namespace App\Enums;

enum UserRole: string
{
    case MacraAdmin = 'macra_admin';
    case MacraOfficer = 'macra_officer';
    case OperatorAdmin = 'operator_admin';
    case BranchManager = 'branch_manager';
    case Agent = 'agent';
    case Consumer = 'consumer';
    case Merchant = 'merchant';

    public function label(): string
    {
        return match ($this) {
            self::MacraAdmin => 'MACRA Administrator',
            self::MacraOfficer => 'MACRA Officer',
            self::OperatorAdmin => 'Operator Administrator',
            self::BranchManager => 'Branch Manager',
            self::Agent => 'Field Agent',
            self::Consumer => 'Consumer',
            self::Merchant => 'Merchant',
        };
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::MacraAdmin, self::MacraOfficer => 'macra.dashboard',
            self::OperatorAdmin, self::BranchManager => 'operator.dashboard',
            self::Agent => 'agent.home',
            self::Consumer => 'portal.track',
            self::Merchant => 'merchant.dashboard',
        };
    }

    public function isMacra(): bool
    {
        return in_array($this, [self::MacraAdmin, self::MacraOfficer], true);
    }

    public function isOperatorStaff(): bool
    {
        return in_array($this, [self::OperatorAdmin, self::BranchManager], true);
    }
}
