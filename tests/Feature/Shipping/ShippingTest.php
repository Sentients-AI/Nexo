<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\User;
use App\Modules\Shipping\Application\ShippingSettings;
use App\Modules\Shipping\Contracts\DemoShipping;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    config(['cart.simulator' => true]);
    $this->shop = DB::table('vendors')->insertGetId(['name' => 'Shop', 'slug' => 'shop', 'status' => 'approved']);
    $this->actor = User::factory()->create();
    $this->actingAs($this->actor);
});

it('saves scoped rates, rejects stale edits and keeps free and unavailable zones distinct', function (string $role): void {
    DB::table('vendor_members')->insert(['user_id' => $this->actor->id, 'vendor_id' => $this->shop, 'role' => $role]);
    $other = DB::table('vendors')->insertGetId(['name' => 'Other', 'slug' => 'other', 'status' => 'approved']);
    ShippingSettings::seedDefaults($this->shop);
    $token = $this->get('/vendor/shipping')->assertOk()->viewData('page')['props']['token'];
    $data = ['token' => $token, 'vendor_id' => $other, 'peninsular' => '8.05', 'east_malaysia' => '0', 'threshold' => '100'];
    $url = '/vendor/shipping';
    foreach (['-1', '0.001', '42949672.96', '1e4'] as $bad) {
        $this->postJson($url, ['peninsular' => $bad] + $data)->assertUnprocessable();
    }
    $next = $this->postJson($url, $data)->assertOk()->json('token');
    $this->postJson($url, $data)->assertConflict();
    $rates = app(DemoShipping::class);
    expect($rates->quote($this->shop, 'peninsular', 9999, false))->toBe(805)
        ->and($rates->quote($this->shop, 'peninsular', 10000, false))->toBe(0)
        ->and($rates->quote($this->shop, 'east_malaysia', 1, false))->toBe(0)
        ->and($rates->quote($other, 'peninsular', 1, false))->toBeNull();
    $this->postJson($url, ['token' => $next, 'peninsular' => null, 'east_malaysia' => null] + $data)->assertOk()->assertJsonPath('values.threshold', null);
    ShippingSettings::seedDefaults($this->shop);
    expect($rates->quote($this->shop, 'peninsular', 10000, false))->toBeNull();
    $this->postJson($url, $data)->assertConflict();
    $this->assertDatabaseHas('audit_log', ['action' => 'shipping.updated', 'subject_id' => $this->shop, 'actor_user_id' => $this->actor->id]);
    config(['cart.simulator' => false]);
    $this->get($url)->assertNotFound();
})->with(['owner', 'manager']);

it('denies shipping access to other roles', function (string $role): void {
    DB::table('vendor_members')->insert(['user_id' => $this->actor->id, 'vendor_id' => $this->shop, 'role' => $role]);
    $this->get('/ar/vendor/shipping')->assertForbidden();
    $this->postJson('/ms/vendor/shipping', ['token' => str_repeat('a', 64), 'peninsular' => '0', 'east_malaysia' => null, 'threshold' => null])->assertForbidden();
})->with(['finance', 'fulfilment', 'support']);
