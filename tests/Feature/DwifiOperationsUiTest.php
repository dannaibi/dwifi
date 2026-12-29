<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Location;
use App\Models\Package;
use App\Models\User;
use App\Models\Voucher;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DwifiOperationsUiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        config(['dwifi.router_driver' => 'mock']);
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@dwifi.local')->firstOrFail();
    }

    public function test_dashboard_live_router_stats_and_search_api(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Live Router Health')
            ->assertSee('Live 3D Network Topology');

        $this->actingAs($this->admin)
            ->getJson(route('admin.api.router-stats'))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $voucher = Voucher::firstOrFail();
        $this->actingAs($this->admin)
            ->getJson(route('admin.api.search', ['q' => substr($voucher->username, 0, 5)]))
            ->assertOk()
            ->assertJsonStructure(['results']);
    }

    public function test_alerts_analytics_and_reconcile_pages(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.alerts'))
            ->assertOk()
            ->assertSee('Operational Alerts');

        $this->actingAs($this->admin)
            ->get(route('admin.analytics', ['range' => '30']))
            ->assertOk()
            ->assertSee('Peak-Hour Heatmap');

        $this->actingAs($this->admin)
            ->get(route('admin.network.reconcile'))
            ->assertOk()
            ->assertSee('Reconcile Router Users');
    }

    public function test_settings_update_reflects_on_portal(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.settings.update'), [
                'brand_name' => 'DWIFI PRO',
                'brand_tagline' => 'Fiber Fast',
                'support_phone' => '+2348099999999',
                'portal_banner' => 'Weekend Promo 20% Off',
                'portal_welcome' => 'Welcome aboard!',
                'receipt_footer' => 'Stay connected!',
                'low_stock_threshold' => 15,
            ])
            ->assertRedirect();

        $this->assertEquals('DWIFI PRO', Settings::get('brand_name'));

        $this->get(route('portal.index'))
            ->assertOk()
            ->assertSee('DWIFI PRO')
            ->assertSee('Weekend Promo 20% Off');
    }

    public function test_portal_language_manifest_speedtest_and_voucher_check(): void
    {
        $this->get(route('portal.lang', 'pcm'))->assertRedirect();
        $this->get(route('portal.index'))
            ->assertOk()
            ->assertSee('Put Voucher');

        $this->getJson(route('portal.manifest'))
            ->assertOk()
            ->assertJsonStructure(['name', 'short_name', 'start_url', 'display']);

        $this->get(route('portal.speedtest'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/octet-stream');

        $voucher = Voucher::firstOrFail();
        $this->post(route('portal.check-voucher'), ['code' => $voucher->username])
            ->assertRedirect()
            ->assertSessionHas('check_result');
    }

    public function test_customer_detail_and_notes_update(): void
    {
        $loc = Location::firstOrFail();
        $customer = Customer::create([
            'location_id' => $loc->id,
            'customer_no' => 'CUS-TEST-01',
            'full_name' => 'Chidi Okonkwo',
            'phone' => '08055551234',
            'status' => 'ACTIVE',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Chidi Okonkwo');

        $this->actingAs($this->admin)
            ->post(route('admin.customers.update', $customer), [
                'notes' => 'VIP monthly subscriber',
                'status' => 'ACTIVE',
            ])
            ->assertRedirect();

        $this->assertEquals('VIP monthly subscriber', $customer->fresh()->notes);
    }

    public function test_package_edit_csv_exports_and_nightly_backup(): void
    {
        $pkg = Package::firstOrFail();
        $this->actingAs($this->admin)
            ->put(route('admin.packages.update', $pkg), [
                'name' => 'Updated Express',
                'price_naira' => 250,
                'validity_type' => 'HOURS',
                'validity_value' => 2,
                'device_limit' => 2,
                'download_kbps' => 6000,
                'upload_kbps' => 2500,
                'router_profile_name' => 'dwifi-6m',
            ])
            ->assertRedirect();

        $this->assertEquals('Updated Express', $pkg->fresh()->name);
        $this->assertEquals(25000, (int) $pkg->fresh()->price_kobo);

        // Delete an unused package cleanly
        $unusedPkg = Package::orderByDesc('id')->firstOrFail();
        $this->actingAs($this->admin)
            ->delete(route('admin.packages.destroy', $unusedPkg))
            ->assertRedirect();
        $this->assertDatabaseMissing('packages', ['id' => $unusedPkg->id]);

        $this->actingAs($this->admin)->get(route('admin.vouchers.export'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.finance.payments.export'))->assertOk();

        $exit = Artisan::call('dwifi:backup');
        $this->assertEquals(0, $exit);
        $this->assertDatabaseHas('backup_logs', ['backup_type' => 'AUTO_SNAPSHOT', 'status' => 'COMPLETED']);
    }
}
