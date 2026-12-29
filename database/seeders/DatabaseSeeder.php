<?php

namespace Database\Seeders;

use App\Models\AccessPoint;
use App\Models\Business;
use App\Models\Location;
use App\Models\Package;
use App\Models\PackageProfile;
use App\Models\PaymentMethod;
use App\Models\Permission;
use App\Models\Reseller;
use App\Models\ResellerWallet;
use App\Models\Role;
use App\Models\Router;
use App\Models\RouterProfile;
use App\Models\StaffProfile;
use App\Models\SyncNode;
use App\Models\User;
use App\Services\Vouchers\VoucherIssuer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Business & Location
        $business = Business::firstOrCreate(
            ['name' => 'D.WIFI'],
            [
                'legal_name' => 'D.WIFI Internet Services',
                'phone' => '+234 800 000 0000',
                'email' => 'support@dwifi.local',
                'currency' => 'NGN',
                'timezone' => 'Africa/Lagos',
                'status' => 'ACTIVE',
            ],
        );

        $location = Location::firstOrCreate(
            ['business_id' => $business->id, 'code' => 'MAIN-01'],
            [
                'name' => 'Main Hotspot Location',
                'address' => 'Primary Site (Configure address in Settings)',
                'timezone' => 'Africa/Lagos',
                'status' => 'ACTIVE',
            ],
        );

        // 2. Roles (Manual Section 1.1)
        $roleDefinitions = [
            'super_admin' => 'Full platform access, locations, routers, users, audit and reports',
            'network_admin' => 'Router/AP setup, profiles, sessions and diagnostics',
            'cashier' => 'Sell vouchers, record cash/POS, print receipts, view shift totals',
            'reseller' => 'Sell allocated voucher stock, view wallet and commission',
            'accountant' => 'Payments, bank verification, expenses and financial reports',
            'support_agent' => 'Customer lookup, session status and support notes',
            'customer' => 'Buy package, redeem voucher, view own subscription and usage',
        ];

        $roles = [];
        foreach ($roleDefinitions as $name => $description) {
            $roles[$name] = Role::firstOrCreate(['name' => $name], [
                'guard_name' => 'web',
                'description' => $description,
            ]);
        }

        // 3. Permissions
        $permissionList = [
            'dashboard.view',
            'network.manage',
            'packages.manage',
            'vouchers.generate',
            'vouchers.reveal',
            'pos.sell',
            'payments.view',
            'bank_transfers.claim',
            'bank_transfers.verify',
            'expenses.manage',
            'resellers.manage',
            'customers.view',
            'reports.view',
            'audit.view',
            'settings.manage',
        ];

        $permissions = [];
        foreach ($permissionList as $permName) {
            $permissions[$permName] = Permission::firstOrCreate(['name' => $permName], [
                'guard_name' => 'web',
                'description' => $permName,
            ]);
        }

        $roles['super_admin']->permissions()->sync(collect($permissions)->pluck('id'));
        $roles['network_admin']->permissions()->sync([
            $permissions['dashboard.view']->id,
            $permissions['network.manage']->id,
            $permissions['customers.view']->id,
        ]);
        $roles['cashier']->permissions()->sync([
            $permissions['dashboard.view']->id,
            $permissions['pos.sell']->id,
            $permissions['bank_transfers.claim']->id,
            $permissions['customers.view']->id,
        ]);
        $roles['accountant']->permissions()->sync([
            $permissions['dashboard.view']->id,
            $permissions['payments.view']->id,
            $permissions['bank_transfers.verify']->id,
            $permissions['expenses.manage']->id,
            $permissions['reports.view']->id,
        ]);
        $roles['support_agent']->permissions()->sync([
            $permissions['dashboard.view']->id,
            $permissions['customers.view']->id,
        ]);

        // 4. Default Staff Users
        $admin = User::firstOrCreate(
            ['email' => 'admin@dwifi.local'],
            [
                'name' => 'D.WIFI Super Admin',
                'phone' => '+2348000000001',
                'password' => Hash::make('Admin@12345'),
                'status' => 'ACTIVE',
            ],
        );
        $admin->roles()->syncWithoutDetaching([$roles['super_admin']->id]);
        StaffProfile::firstOrCreate(['user_id' => $admin->id], [
            'location_id' => $location->id,
            'employee_code' => 'EMP-001',
            'job_title' => 'Super Administrator',
        ]);

        $cashier = User::firstOrCreate(
            ['email' => 'cashier@dwifi.local'],
            [
                'name' => 'Front Desk Cashier',
                'phone' => '+2348000000002',
                'password' => Hash::make('Cashier@12345'),
                'status' => 'ACTIVE',
            ],
        );
        $cashier->roles()->syncWithoutDetaching([$roles['cashier']->id]);
        StaffProfile::firstOrCreate(['user_id' => $cashier->id], [
            'location_id' => $location->id,
            'employee_code' => 'EMP-002',
            'job_title' => 'Cashier',
        ]);

        $accountant = User::firstOrCreate(
            ['email' => 'accountant@dwifi.local'],
            [
                'name' => 'Finance Accountant',
                'phone' => '+2348000000003',
                'password' => Hash::make('Accountant@12345'),
                'status' => 'ACTIVE',
            ],
        );
        $accountant->roles()->syncWithoutDetaching([$roles['accountant']->id]);
        StaffProfile::firstOrCreate(['user_id' => $accountant->id], [
            'location_id' => $location->id,
            'employee_code' => 'EMP-003',
            'job_title' => 'Accountant',
        ]);

        $netadmin = User::firstOrCreate(
            ['email' => 'netadmin@dwifi.local'],
            [
                'name' => 'Network Administrator',
                'phone' => '+2348000000004',
                'password' => Hash::make('NetAdmin@12345'),
                'status' => 'ACTIVE',
            ],
        );
        $netadmin->roles()->syncWithoutDetaching([$roles['network_admin']->id]);
        StaffProfile::firstOrCreate(['user_id' => $netadmin->id], [
            'location_id' => $location->id,
            'employee_code' => 'EMP-004',
            'job_title' => 'Network Administrator',
        ]);

        // 5. Payment Methods
        $methods = [
            ['code' => 'paystack', 'name' => 'Paystack Online', 'method_type' => 'ONLINE'],
            ['code' => 'bank_transfer', 'name' => 'Bank Transfer', 'method_type' => 'BANK'],
            ['code' => 'cash', 'name' => 'Cash', 'method_type' => 'CASH'],
            ['code' => 'pos', 'name' => 'POS Terminal', 'method_type' => 'POS'],
        ];
        foreach ($methods as $m) {
            PaymentMethod::firstOrCreate(['code' => $m['code']], array_merge($m, ['enabled' => true]));
        }

        // 6. Core Router (MikroTik hAP ax3 placeholder in LAB mode)
        $router = Router::firstOrCreate(
            ['location_id' => $location->id, 'name' => 'Main hAP ax3 Gateway'],
            [
                'identity' => 'DWIFI-HAPAX3-01',
                'management_host' => '10.20.0.1',
                'api_port' => 8728,
                'api_tls_port' => 8729,
                'use_tls' => false,
                'routeros_version' => 'TBD (Inspect live)',
                'model' => 'MikroTik hAP ax3',
                'status' => 'LAB',
            ],
        );

        // Planned AP inventory (Manual Section 18)
        AccessPoint::firstOrCreate(
            ['location_id' => $location->id, 'name' => 'AP-RUIJIE-01'],
            [
                'router_id' => $router->id,
                'vendor' => 'Ruijie',
                'model' => 'TBD — confirm exact SKU/label',
                'management_ip' => '10.20.0.10',
                'mode' => 'AP_BRIDGE',
                'physical_location' => 'Primary Zone (confirm during survey)',
                'status' => 'PLANNED',
            ],
        );

        AccessPoint::firstOrCreate(
            ['location_id' => $location->id, 'name' => 'AP-WAVLINK-01'],
            [
                'router_id' => $router->id,
                'vendor' => 'WAVLINK',
                'model' => 'TBD — confirm exact revision/label',
                'management_ip' => '10.20.0.11',
                'mode' => 'AP_BRIDGE',
                'physical_location' => 'Secondary Zone (confirm during survey)',
                'status' => 'PLANNED',
            ],
        );

        // 7. Hotspot Packages (NGN in integer kobo!)
        $packages = [
            [
                'code' => '1HR-UNLIM',
                'name' => '1 Hour Express',
                'description' => 'Fast browsing and streaming for 1 continuous hour.',
                'price_kobo' => 20000, // ₦200
                'validity_type' => 'HOURS',
                'validity_value' => 1,
                'data_limit_bytes' => null,
                'device_limit' => 1,
                'download_kbps' => 5000,
                'upload_kbps' => 2000,
                'profile' => 'dwifi-5m',
            ],
            [
                'code' => '3HR-UNLIM',
                'name' => '3 Hours Value',
                'description' => '3 continuous hours, unlimited data on 1 device.',
                'price_kobo' => 50000, // ₦500
                'validity_type' => 'HOURS',
                'validity_value' => 3,
                'data_limit_bytes' => null,
                'device_limit' => 1,
                'download_kbps' => 5000,
                'upload_kbps' => 2000,
                'profile' => 'dwifi-5m',
            ],
            [
                'code' => '24HR-UNLIM',
                'name' => 'Daily Unlimited',
                'description' => '24 continuous hours unlimited access.',
                'price_kobo' => 100000, // ₦1,000
                'validity_type' => 'DAYS',
                'validity_value' => 1,
                'data_limit_bytes' => null,
                'device_limit' => 1,
                'download_kbps' => 8000,
                'upload_kbps' => 3000,
                'profile' => 'dwifi-8m',
            ],
            [
                'code' => '7D-UNLIM',
                'name' => 'Weekly Unlimited',
                'description' => '7 days unlimited browsing and work.',
                'price_kobo' => 350000, // ₦3,500
                'validity_type' => 'DAYS',
                'validity_value' => 7,
                'data_limit_bytes' => null,
                'device_limit' => 1,
                'download_kbps' => 10000,
                'upload_kbps' => 4000,
                'profile' => 'dwifi-10m',
            ],
            [
                'code' => '30D-DUO',
                'name' => 'Monthly Duo',
                'description' => '30 days unlimited access for up to 2 devices.',
                'price_kobo' => 1200000, // ₦12,000
                'validity_type' => 'DAYS',
                'validity_value' => 30,
                'data_limit_bytes' => null,
                'device_limit' => 2,
                'download_kbps' => 15000,
                'upload_kbps' => 5000,
                'profile' => 'dwifi-15m',
            ],
        ];

        $seededPackages = [];
        foreach ($packages as $p) {
            $pkg = Package::firstOrCreate(
                ['location_id' => $location->id, 'code' => $p['code']],
                [
                    'name' => $p['name'],
                    'description' => $p['description'],
                    'price_kobo' => $p['price_kobo'],
                    'currency' => 'NGN',
                    'validity_type' => $p['validity_type'],
                    'validity_value' => $p['validity_value'],
                    'validity_start_mode' => 'FIRST_LOGIN',
                    'time_model' => 'CONTINUOUS',
                    'data_limit_bytes' => $p['data_limit_bytes'],
                    'device_limit' => $p['device_limit'],
                    'expiry_behaviour' => 'DISCONNECT',
                    'available_online' => true,
                    'available_cashier' => true,
                    'status' => 'ACTIVE',
                ],
            );

            PackageProfile::firstOrCreate(
                ['package_id' => $pkg->id],
                [
                    'download_kbps' => $p['download_kbps'],
                    'upload_kbps' => $p['upload_kbps'],
                    'router_profile_name' => $p['profile'],
                ],
            );

            RouterProfile::firstOrCreate(
                ['router_id' => $router->id, 'name' => $p['profile']],
                [
                    'rate_limit' => ($p['upload_kbps'] / 1000) . 'M/' . ($p['download_kbps'] / 1000) . 'M',
                    'shared_users' => $p['device_limit'],
                    'status' => 'ACTIVE',
                ],
            );

            $seededPackages[] = $pkg;
        }

        // 8. Sample Reseller
        $reseller = Reseller::firstOrCreate(
            ['reseller_code' => 'RSL-001'],
            [
                'location_id' => $location->id,
                'business_name' => 'Kiosk Partner Alpha',
                'commission_type' => 'PERCENT',
                'commission_value' => 10,
                'status' => 'ACTIVE',
            ],
        );
        ResellerWallet::firstOrCreate(['reseller_id' => $reseller->id], ['balance_kobo' => 0, 'status' => 'ACTIVE']);

        // 9. Local Sync Node
        SyncNode::firstOrCreate(
            ['role' => 'LOCAL', 'location_id' => $location->id],
            [
                'node_uuid' => (string) Str::uuid(),
                'name' => 'D.WIFI Local Edge Node',
                'last_sequence_no' => 0,
                'status' => 'ACTIVE',
                'software_version' => '1.0.0',
            ],
        );

        // 10. Seed a small initial voucher batch (10 vouchers per first 2 packages) if none exist
        if (\App\Models\Voucher::count() === 0 && count($seededPackages) >= 2) {
            $issuer = app(VoucherIssuer::class);
            $issuer->generateBatch($seededPackages[0], 10, 'DW1H', null, null, $admin->id, false);
            $issuer->generateBatch($seededPackages[2], 10, 'DW1D', null, null, $admin->id, false);
        }
    }
}
