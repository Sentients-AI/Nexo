<?php

declare(strict_types=1);

use App\Modules\Engagement\Application\CustomerStoreFollows;
use App\Modules\Identity\Contracts\UserNotFound;
use App\Modules\Identity\Domain\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->customer = User::factory()->create();
    $this->follows = app(CustomerStoreFollows::class);
    $this->vendorId = DB::table('vendors')->insertGetId(['name' => 'Books', 'slug' => 'books', 'status' => 'approved']);
});

it('follows and unfollows an approved store idempotently for one customer', function (): void {
    $other = User::factory()->create();

    expect($this->follows->follow($this->customer->id, $this->vendorId))->toBeTrue()
        ->and($this->follows->follow($this->customer->id, $this->vendorId))->toBeTrue()
        ->and($this->follows->approvedVendorIds($this->customer->id))->toBe([$this->vendorId])
        ->and($this->follows->approvedVendorIds($other->id))->toBe([]);
    $this->assertDatabaseCount('store_follows', 1);

    $this->follows->follow($other->id, $this->vendorId);
    $this->follows->unfollow($other->id, $this->vendorId);
    $this->follows->unfollow($other->id, $this->vendorId);
    $this->assertDatabaseHas('store_follows', ['customer_id' => $this->customer->id, 'vendor_id' => $this->vendorId]);
    $this->assertDatabaseMissing('store_follows', ['customer_id' => $other->id]);
});

it('suppresses suspended stores from the feed without deleting follows', function (): void {
    $this->follows->follow($this->customer->id, $this->vendorId);

    DB::table('vendors')->where('id', $this->vendorId)->update(['status' => 'suspended']);
    expect($this->follows->approvedVendorIds($this->customer->id))->toBe([]);
    $this->assertDatabaseHas('store_follows', ['customer_id' => $this->customer->id, 'vendor_id' => $this->vendorId]);

    DB::table('vendors')->where('id', $this->vendorId)->update(['status' => 'approved']);
    expect($this->follows->approvedVendorIds($this->customer->id))->toBe([$this->vendorId]);

    DB::table('vendors')->where('id', $this->vendorId)->update(['status' => 'suspended']);
    $this->follows->unfollow($this->customer->id, $this->vendorId);
    $this->assertDatabaseCount('store_follows', 0);
});

it('rejects new follows for unapproved or missing stores and requires a customer', function (): void {
    $pending = DB::table('vendors')->insertGetId(['name' => 'Art', 'slug' => 'art', 'status' => 'pending']);
    $staff = User::factory()->create(['platform_role' => 'admin']);

    expect($this->follows->follow($this->customer->id, $pending))->toBeFalse()
        ->and($this->follows->follow($this->customer->id, 0))->toBeFalse()
        ->and(fn () => $this->follows->follow($staff->id, $this->vendorId))->toThrow(DomainException::class)
        ->and(fn () => $this->follows->unfollow($staff->id, $this->vendorId))->toThrow(DomainException::class)
        ->and(fn () => $this->follows->approvedVendorIds($staff->id))->toThrow(DomainException::class)
        ->and(fn () => $this->follows->approvedVendorIds(0))->toThrow(UserNotFound::class);
    $this->assertDatabaseCount('store_follows', 0);
});

it('enforces a unique customer and vendor pair through raw writes', function (): void {
    $row = ['customer_id' => $this->customer->id, 'vendor_id' => $this->vendorId];
    DB::table('store_follows')->insert($row);

    expect(fn () => DB::table('store_follows')->insert($row))->toThrow(UniqueConstraintViolationException::class);
});
