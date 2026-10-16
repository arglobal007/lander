<?php
declare(strict_types=1);

/**
 * Settings Schema Definitions & Permissions Group Registry
 * Modular separation for Admin Settings Hub (Rule 3 compliant).
 */

function settings_get_permission_groups(): array
{
    return [
        'orders' => ['label' => 'Orders & Fulfilment', 'permissions' => [
            'orders.view' => ['label' => 'View Orders', 'description' => 'Access dashboards, search, and read order timelines.'],
            'orders.manage' => ['label' => 'Manage Orders', 'description' => 'Update statuses, assign couriers, and edit fulfilment data.'],
            'orders.refund' => ['label' => 'Approve Refunds', 'description' => 'Issue refunds or cancellations for escalated cases.'],
        ]],
        'team' => ['label' => 'Team & Workforce', 'permissions' => [
            'admins.manage' => ['label' => 'Manage Admin Accounts', 'description' => 'Create, update, or deactivate admin and moderator accounts.'],
            'admins.invite' => ['label' => 'Send Admin Invites', 'description' => 'Generate invite links for new leadership members.'],
            'admins.audit' => ['label' => 'Audit Team Activity', 'description' => 'Review audit logs and investigate sensitive actions.'],
        ]],
        'platform' => ['label' => 'Platform Settings & Integrations', 'permissions' => [
            'settings.general' => ['label' => 'Edit General Settings', 'description' => 'Update brand identity, defaults, and contact info.'],
            'settings.integrations' => ['label' => 'Manage Integrations', 'description' => 'Maintain SMTP, courier, and SMS credentials.'],
            'settings.security' => ['label' => 'Manage Security Policies', 'description' => 'Adjust password rules and security automations.'],
        ]],
        'intelligence' => ['label' => 'Insights & Reporting', 'permissions' => [
            'reports.view' => ['label' => 'View Reports', 'description' => 'See performance dashboards and export summaries.'],
            'reports.download' => ['label' => 'Download Data', 'description' => 'Export CSV or Excel datasets for deeper analysis.'],
        ]],
    ];
}

function settings_get_integration_field_groups(): array
{
    return [
        'smtp' => [
            'label' => 'Email (SMTP)', 'icon' => 'fa-solid fa-envelope-open-text',
            'description' => 'Used for transactional alerts, password resets, and internal notifications.',
            'fields' => [
                'smtp_host' => ['label' => 'SMTP Host', 'env' => 'SMTP_HOST', 'type' => 'text', 'placeholder' => 'smtp.mailgun.org'],
                'smtp_port' => ['label' => 'SMTP Port', 'env' => 'SMTP_PORT', 'type' => 'number', 'placeholder' => '587'],
                'smtp_username' => ['label' => 'SMTP Username', 'env' => 'SMTP_USERNAME', 'type' => 'text', 'placeholder' => 'postmaster@mail.yourdomain.com'],
                'smtp_password' => ['label' => 'SMTP Password', 'env' => 'SMTP_PASSWORD', 'type' => 'password'],
                'smtp_encryption' => ['label' => 'Encryption', 'env' => 'SMTP_ENCRYPTION', 'type' => 'select', 'options' => ['' => 'Auto (STARTTLS)', 'tls' => 'TLS', 'ssl' => 'SSL', 'none' => 'None']],
                'smtp_from_name' => ['label' => 'From Name', 'env' => 'SMTP_FROM_NAME', 'type' => 'text', 'placeholder' => 'Lander HQ'],
                'smtp_from_email' => ['label' => 'From Email', 'env' => 'SMTP_FROM_EMAIL', 'type' => 'email', 'placeholder' => 'no-reply@yourdomain.com'],
            ],
        ],
        'courier' => [
            'label' => 'Courier Service API', 'icon' => 'fa-solid fa-truck-fast',
            'description' => 'Authenticates the courier gateway for shipment scheduling & tracking.',
            'fields' => [
                'courier_api_url' => ['label' => 'Base URL', 'env' => 'COURIER_API_URL', 'type' => 'text', 'placeholder' => 'https://api.courier.example/v1'],
                'courier_api_key' => ['label' => 'API Key', 'env' => 'COURIER_API_KEY', 'type' => 'text'],
                'courier_api_secret' => ['label' => 'API Secret', 'env' => 'COURIER_API_SECRET', 'type' => 'password'],
            ],
        ],
        'sms' => [
            'label' => 'SMS Gateway API', 'icon' => 'fa-solid fa-signal',
            'description' => 'Configures OTP alerts, order confirmations, and employee broadcast messaging.',
            'fields' => [
                'sms_gateway_base_url' => ['label' => 'Endpoint URL', 'env' => 'SMS_GATEWAY_BASE_URL', 'type' => 'text', 'placeholder' => 'https://sms.example/v2'],
                'sms_gateway_api_key' => ['label' => 'API Key', 'env' => 'SMS_GATEWAY_API_KEY', 'type' => 'text'],
                'sms_gateway_api_secret' => ['label' => 'API Secret', 'env' => 'SMS_GATEWAY_API_SECRET', 'type' => 'password'],
                'sms_gateway_sender_id' => ['label' => 'Sender ID', 'env' => 'SMS_GATEWAY_SENDER_ID', 'type' => 'text', 'placeholder' => 'LANDER'],
            ],
        ],
    ];
}
