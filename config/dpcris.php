<?php

return [
    'demo' => [
        'label' => 'DEMO DATA — MOCK',
        'password' => env('DPCRIS_DEMO_PASSWORD', 'Dpcris#2026'),
        'reveal_otp' => (bool) env('DPCRIS_REVEAL_OTP', true),
    ],

    'permissions' => [
        'dashboard.view', 'parcels.view', 'parcels.manage',
        'licensing.view', 'licensing.manage',
        'tariffs.view', 'tariffs.manage',
        'standards.view', 'standards.manage',
        'alerts.view', 'alerts.manage',
        'traces.respond', 'traces.manage',
        'imports.manage',
        'complaints.view', 'complaints.manage', 'complaints.respond',
        'reports.view', 'audit.view', 'users.view', 'users.manage',
        'settings.manage', 'api-clients.manage', 'devices.manage',
    ],

    'roles' => [
        'macra_admin' => [
            'label' => 'MACRA Administrator',
            'scope' => 'macra',
            'permissions' => ['*'],
        ],
        'macra_officer' => [
            'label' => 'MACRA Officer',
            'scope' => 'macra',
            'permissions' => [
                'dashboard.view', 'parcels.view', 'licensing.view', 'licensing.manage',
                'tariffs.view', 'tariffs.manage', 'standards.view', 'standards.manage',
                'alerts.view', 'alerts.manage', 'traces.manage', 'imports.manage',
                'complaints.view', 'complaints.manage', 'reports.view', 'audit.view',
                'users.view', 'settings.manage',
            ],
        ],
        'operator_admin' => [
            'label' => 'Operator Administrator',
            'scope' => 'operator',
            'permissions' => [
                'dashboard.view', 'parcels.view', 'parcels.manage', 'licensing.view',
                'tariffs.view', 'tariffs.manage', 'standards.view', 'alerts.view',
                'traces.respond', 'imports.manage', 'complaints.view', 'complaints.respond',
                'reports.view', 'users.view', 'users.manage', 'api-clients.manage', 'devices.manage',
            ],
        ],
        'branch_manager' => [
            'label' => 'Branch Manager',
            'scope' => 'operator',
            'permissions' => [
                'dashboard.view', 'parcels.view', 'parcels.manage', 'alerts.view',
                'traces.respond', 'complaints.view', 'complaints.respond', 'reports.view',
                'imports.manage',
            ],
        ],
        'agent' => [
            'label' => 'Field Agent',
            'scope' => 'operator',
            'permissions' => ['parcels.view', 'parcels.manage'],
        ],
        'consumer' => [
            'label' => 'Consumer',
            'scope' => 'consumer',
            'permissions' => [],
        ],
    ],

    'risk' => [
        'version' => 'RM-2026.1',
        'weights' => [
            'time_elapsed' => 35,
            'stale_scan' => 25,
            'missing_milestone' => 20,
            'route_history' => 10,
            'exception' => 10,
        ],
        'bands' => [
            'low' => 25,
            'elevated' => 50,
            'high' => 75,
            'critical' => 101,
        ],
        'missing_milestone_hours' => 24,
        'default_stale_after_hours' => 48,
        'route_history_days' => 90,
        'route_history_min_parcels' => 5,
        'route_history_delay_ratio' => 0.25,
    ],

    'defaults' => [
        'commitment_hours' => 72,
        'at_risk_ratio' => 0.75,
        'stale_after_hours' => 48,
        'auto_trace_after_hours' => 48,
        'escalate_after_hours' => 24,
        'severe_ratio' => 1.5,
    ],

    'retention' => [
        'parcels_days' => 1095,
        'complaints_days' => 1095,
        'notifications_days' => 365,
        'verification_sessions_days' => 30,
        'idempotency_days' => 7,
    ],

    'verification' => [
        'otp_ttl_minutes' => 10,
        'otp_max_attempts' => 5,
        'token_ttl_minutes' => 30,
    ],

    'sync' => [
        'max_events_per_batch' => 200,
    ],

    'import' => [
        'max_rows' => 2000,
        'max_bytes' => 2_097_152,
        'profiles' => [
            'default' => [
                'tracking_id' => 'client_ref',
                'service_type' => 'service_type',
                'weight_kg' => 'weight_kg',
                'sender_name' => 'sender_name',
                'sender_phone' => 'sender_phone',
                'sender_email' => 'sender_email',
                'receiver_name' => 'receiver_name',
                'receiver_phone' => 'receiver_phone',
                'receiver_email' => 'receiver_email',
                'origin_district' => 'origin_district',
                'destination_district' => 'destination_district',
                'applied_tariff_mwk' => 'applied_tariff_mwk',
                'declared_value_mwk' => 'declared_value_mwk',
                'registered_at' => 'registered_at',
                'sender_sms_consent' => 'sender_sms_consent',
                'receiver_sms_consent' => 'receiver_sms_consent',
                'receiver_whatsapp_consent' => 'receiver_whatsapp_consent',
                'receiver_email_consent' => 'receiver_email_consent',
            ],
        ],
    ],

    'mock_licensing' => [
        'MKC' => [
            'licence_no' => 'MOCK-MACRA-CL-0001',
            'category' => 'National Courier & Express',
            'status' => 'active',
            'issued_at' => '2025-07-01',
            'expires_at' => '2027-06-30',
            'coverage' => ['domestic', 'last_mile', 'express'],
        ],
        'MLK' => [
            'licence_no' => 'MOCK-MACRA-CL-0002',
            'category' => 'National Courier',
            'status' => 'active',
            'issued_at' => '2025-12-01',
            'expires_at' => '2026-11-30',
            'coverage' => ['domestic', 'last_mile'],
        ],
        'MFL' => [
            'licence_no' => 'MOCK-MACRA-CL-0003',
            'category' => 'Last-Mile Domestic Only',
            'status' => 'active',
            'issued_at' => '2026-04-01',
            'expires_at' => '2027-03-31',
            'coverage' => ['domestic', 'last_mile'],
        ],
        'MCD' => [
            'licence_no' => 'MOCK-MACRA-CL-0004',
            'category' => 'Courier & Cross-Border',
            'status' => 'active',
            'issued_at' => '2026-01-15',
            'expires_at' => '2026-12-01',
            'coverage' => ['domestic', 'last_mile', 'cross_border'],
        ],
    ],
];
