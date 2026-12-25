<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['platform_name', 'WorkBridge', 'general', 'string', 'Public platform brand name'],
            ['platform_tagline', 'Unified Job Recruitment & Verified Service Marketplace', 'general', 'string', 'Homepage tagline'],
            ['footer_about', 'A trusted employment and skilled service marketplace uniting verified employers, job seekers, certified technicians, and customers.', 'general', 'string', 'Footer brand summary'],
            ['support_email', '', 'contact', 'string', 'Official support email configured by platform owner'],
            ['support_phone', '', 'contact', 'string', 'Official support telephone configured by platform owner'],
            ['support_address', '', 'contact', 'string', 'Official office or mailing address'],
            ['social_linkedin', '', 'contact', 'string', 'LinkedIn profile or company URL'],
            ['social_twitter', '', 'contact', 'string', 'X / Twitter URL'],
            ['social_facebook', '', 'contact', 'string', 'Facebook page URL'],
            ['default_currency', 'INR', 'payment', 'string', 'Default currency code'],
            ['service_charge_percent', '5', 'payment', 'number', 'Default platform service charge percentage'],
            ['booking_fee_amount', '25', 'payment', 'number', 'Flat booking convenience fee'],
            ['platform_commission_percent', '10', 'payment', 'number', 'Worker payout commission percentage'],
            ['payment_mode', 'manual_offline', 'payment', 'string', 'Active payment mode (manual_offline or razorpay)'],
            ['cancellation_window_hours', '6', 'booking', 'number', 'Minimum hours before booking date for customer cancellation'],
            ['auto_approve_workers', '0', 'security', 'boolean', 'Require admin verification before worker appears verified'],
            ['auto_approve_employers', '0', 'security', 'boolean', 'Require admin verification for employers'],
        ];

        foreach ($defaults as [$key, $value, $group, $type, $description]) {
            SystemSetting::firstOrCreate(
                ['key' => $key],
                [
                    'value' => $value,
                    'group' => $group,
                    'type' => $type,
                    'description' => $description,
                ]
            );
        }
    }
}
