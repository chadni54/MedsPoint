<?php

namespace App\Domains\ActivityLogs\Enums;

enum ActivityModule: string
{
    case Account = 'account';
    case Patients = 'patients';
    case Reminders = 'reminders';
    case GpRequests = 'gp_requests';
    case Orders = 'orders';
    case Medicines = 'medicines';
    case Inventory = 'inventory';
    case Deliveries = 'deliveries';
    case Packages = 'packages';
    case DeliveryLists = 'delivery_lists';
    case Schedule = 'schedule';
    case FailedDeliveries = 'failed_deliveries';
    case Returns = 'returns';
    case Riders = 'riders';
    case Users = 'users';
    case Settings = 'settings';

    public function label(): string
    {
        return match ($this) {
            self::Account => 'Account',
            self::Patients => 'Patients & customers',
            self::Reminders => 'Reminders',
            self::GpRequests => 'GP requests',
            self::Orders => 'Orders',
            self::Medicines => 'Medicines',
            self::Inventory => 'Inventory',
            self::Deliveries => 'Deliveries',
            self::Packages => 'Packages',
            self::DeliveryLists => 'Delivery lists',
            self::Schedule => 'Schedule',
            self::FailedDeliveries => 'Failed deliveries',
            self::Returns => 'Returns',
            self::Riders => 'Riders',
            self::Users => 'Users and roles',
            self::Settings => 'Settings',
        };
    }
}
