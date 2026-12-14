<?php

declare(strict_types=1);

use App\Modules\Identity\Contracts\UserNotFound;
use App\Modules\Identity\Domain\User;
use App\Modules\Vendors\Application\SubmitVendorApplication;
use App\Modules\Vendors\Application\UserIsPlatformStaff;
use App\Modules\Vendors\Application\VendorApplicationUnavailable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('records one open application per customer without creating a vendor or membership', function (): void {
    $applicant = User::factory()->create();
    $other = User::factory()->create();
    $submit = app(SubmitVendorApplication::class);
    $details = [' Books ', 'Local books.', '+60123456789', 'Books'];
    $publicId = $submit->handle($applicant->id, ...$details);

    $this->assertDatabaseHas('vendor_applications', [
        'public_id' => $publicId,
        'user_id' => $applicant->id,
        'store_name' => 'Books',
        'status' => 'submitted',
        'open_marker' => 1,
    ]);
    expect(fn () => $submit->handle($applicant->id, ...$details))->toThrow(VendorApplicationUnavailable::class);
    expect($submit->handle($other->id, ...$details))->not->toBe($publicId);
    $this->assertDatabaseCount('vendor_applications', 2);
    $this->assertDatabaseCount('vendors', 0);
    $this->assertDatabaseCount('vendor_members', 0);
});

it('enforces one open application even when a write bypasses the application action', function (): void {
    $applicant = User::factory()->create();
    $fields = [
        'user_id' => $applicant->id,
        'store_name' => 'Books',
        'description' => 'Local books.',
        'contact_phone' => '+60123456789',
        'category_focus' => 'Books',
    ];
    DB::table('vendor_applications')->insert([...$fields, 'public_id' => (string) Str::ulid()]);
    expect(fn () => DB::table('vendor_applications')->insert([...$fields, 'public_id' => (string) Str::ulid()]))
        ->toThrow(UniqueConstraintViolationException::class, 'vendor_applications_one_open_per_user');
});

it('permits a new application after 30 days while keeping the rejected record', function (): void {
    $this->freezeTime();
    $applicant = User::factory()->create();
    $operator = User::factory()->create(['platform_role' => 'operations']);
    $submit = app(SubmitVendorApplication::class);
    $details = ['Books', 'Local books.', '+60123456789', 'Books'];
    $old = $submit->handle($applicant->id, ...$details);
    DB::table('vendor_applications')->where('public_id', $old)->update([
        'status' => 'rejected',
        'decided_at' => now(),
        'decided_by' => $operator->id,
        'decision_reason' => 'Missing information.',
    ]);

    $this->travel(29)->days();
    expect(fn () => $submit->handle($applicant->id, ...$details))->toThrow(VendorApplicationUnavailable::class);
    $this->travel(1)->days();
    $submit->handle($applicant->id, ...$details);
    $this->assertDatabaseCount('vendor_applications', 2);
    $this->assertDatabaseHas('vendor_applications', ['public_id' => $old, 'status' => 'rejected', 'open_marker' => null]);
});

it('rejects missing users, staff and blank application fields without writing', function (): void {
    $staff = User::factory()->create(['platform_role' => 'operations']);
    $applicant = User::factory()->create();
    $submit = app(SubmitVendorApplication::class);
    $details = ['Books', 'Local books.', '+60123456789', 'Books'];

    expect(fn () => $submit->handle(0, ...$details))->toThrow(UserNotFound::class)
        ->and(fn () => $submit->handle($staff->id, ...$details))->toThrow(UserIsPlatformStaff::class)
        ->and(fn () => $submit->handle($applicant->id, ' ', 'Local books.', '+60123456789', 'Books'))
        ->toThrow(InvalidArgumentException::class);
    $this->assertDatabaseCount('vendor_applications', 0);
});
