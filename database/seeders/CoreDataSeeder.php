<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\Setting;
use App\Models\SmsGateway;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CoreDataSeeder extends Seeder
{
    public function run(): void
    {
        // ---- Settings ------------------------------------------------------
        $settings = [
            'app_name' => 'SendDesk',
            'default_currency' => 'USD',
            'default_timezone' => 'UTC',
            'unsubscribe_text' => 'Reply STOP to unsubscribe',
            'spam_words' => 'loan,lottery,viagra,bitcoin scam',
            'tax_percent' => '0',
            'maintenance_mode' => '0',
            'low_balance_threshold' => '5',
            'max_credit_transfer' => '1000',
            'credit_transfer_fee_percent' => '0',
            'openai_model' => 'gpt-4o-mini',
            'referral_reward' => '5',
            'senderid_provider_email' => '',
            'senderid_test_number' => '',
            'sender_require_provider_approval' => '0', // Broadnet accepts any alphanumeric sender
        ];
        foreach ($settings as $k => $v) {
            Setting::set($k, $v);
        }

        // ---- Default editable email templates ------------------------------
        $emailTemplates = [
            ['key' => 'welcome', 'name' => 'Welcome', 'subject' => 'Welcome to {app_name}',
             'body' => 'Hi {name}, your {app_name} account is ready. Visit {url} to get started.'],
            ['key' => 'low_balance', 'name' => 'Low balance', 'subject' => 'Low balance warning',
             'body' => 'Hi {name}, your balance is low: {balance}. Please top up.'],
            ['key' => 'campaign_completed', 'name' => 'Campaign completed', 'subject' => 'Campaign “{campaign}” completed',
             'body' => 'Your campaign “{campaign}” finished. Delivered: {delivered}, Failed: {failed}.'],
        ];
        foreach ($emailTemplates as $t) {
            \App\Models\EmailTemplate::firstOrCreate(['key' => $t['key']], $t + ['enabled' => true]);
        }

        // ---- Default plan --------------------------------------------------
        $plan = Plan::firstOrCreate(
            ['name' => 'Starter'],
            [
                'description' => 'Default starter plan',
                'price' => 0,
                'billing_cycle' => 'monthly',
                'included_credits' => 100,
                'speed_limit' => 60,
                'sender_id_limit' => 2,
                'features' => ['Quick send', 'Campaigns', 'Contacts', 'Reports'],
                'allowed_sms_types' => ['plain', 'mms', 'whatsapp', 'voice'],
                'is_popular' => true,
                'is_active' => true,
            ]
        );

        // ---- Sandbox gateway (works with zero credentials) -----------------
        SmsGateway::firstOrCreate(
            ['name' => 'Sandbox'],
            [
                'driver' => 'log',
                'settings' => ['cost' => 0],
                'is_active' => true,
                'sms_types' => ['plain', 'mms', 'whatsapp', 'voice'],
                'priority' => 100,
                'supports_inbound' => false,
            ]
        );

        // ---- Default payment gateway (manual/offline works with no creds) --
        \App\Models\PaymentGateway::firstOrCreate(
            ['driver' => 'manual'],
            [
                'name' => 'Offline / Bank transfer',
                'settings' => ['instructions' => 'Pay by bank transfer; an admin will confirm your invoice.'],
                'is_active' => true,
                'test_mode' => false,
                'sort' => 100,
            ]
        );

        // ---- Super admin ---------------------------------------------------
        $admin = User::firstOrCreate(
            ['email' => 'admin@senddesk.test'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'is_admin' => true,
                'status' => 'active',
                'balance' => 0,
                'email_verified_at' => now(),
            ]
        );
        $admin->syncRoles(['super-admin']);

        // ---- Demo customer with starter credits ----------------------------
        $customer = User::firstOrCreate(
            ['email' => 'customer@senddesk.test'],
            [
                'name' => 'Demo Customer',
                'password' => Hash::make('password'),
                'is_admin' => false,
                'status' => 'active',
                'plan_id' => $plan->id,
                'balance' => 50,
                'email_verified_at' => now(),
            ]
        );
        $customer->syncRoles(['customer']);
    }
}
