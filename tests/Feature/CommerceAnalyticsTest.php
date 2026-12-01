<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CommerceAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_store_records_views_and_cart_changes_with_consistent_session(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 Mobile');
        $this->get('/?utm_source=instagram&utm_campaign=winter')->assertOk();
        $this->get('/shop/category/ring')->assertOk();
        $this->get('/product/ring')->assertOk();
        $this->post('/cart/ring')->assertRedirect('/cart');
        $this->post('/cart/ring')->assertRedirect('/cart');
        $this->assertDatabaseHas('analytics_events', ['event' => 'product_view', 'product' => 'ring', 'category' => 'ring', 'source' => 'instagram', 'device' => 'mobile']);
        $this->assertSame(1, DB::table('analytics_events')->where('event', 'add_to_cart')->count());
        $this->assertSame(1, DB::table('analytics_events')->distinct()->count('visit'));
        $this->post('/cart/ring', ['remove' => 1])->assertRedirect('/cart');
        $this->assertDatabaseHas('analytics_events', ['event' => 'remove_from_cart', 'product' => 'ring']);
    }

    public function test_public_endpoint_rejects_forged_purchase_and_honors_privacy(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0');
        $this->postJson('/analytics/event', ['event' => 'purchase_completed', 'product' => 'ring'])->assertUnprocessable();
        $this->postJson('/analytics/event', ['event' => 'size_guide_open', 'product' => 'ring'])->assertNoContent();
        $this->assertDatabaseHas('analytics_events', ['event' => 'size_guide_open', 'product' => 'ring']);
        $this->withHeader('DNT', '1')->get('/product/ring')->assertOk();
        $this->assertDatabaseMissing('analytics_events', ['event' => 'product_view']);
        $this->withHeaders(['DNT' => '0', 'User-Agent' => 'Googlebot'])->get('/product/ring')->assertOk();
        $this->assertDatabaseMissing('analytics_events', ['event' => 'product_view']);
    }

    public function test_dashboard_and_export_are_restricted_and_show_real_events(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0');
        $this->get('/product/ring')->assertOk();
        $this->actingAs(User::factory()->create())->get('/admin?tab=analytics')->assertForbidden();
        $this->get('/admin/analytics/export')->assertForbidden();
        $owner = User::factory()->create(['email' => config('barin.admin_email')]);
        $this->actingAs($owner)->get('/admin?tab=analytics')->assertOk()
            ->assertViewHas('totalViews', 1)->assertSee('عملکرد محصولات');
        $this->get('/admin/analytics/export')->assertOk()->assertDownload('barin-analytics.csv');
        $this->get('/product/ring')->assertOk();
        $this->assertSame(1, DB::table('analytics_events')->where('event', 'product_view')->count());
    }
}
