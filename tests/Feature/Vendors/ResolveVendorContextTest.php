<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\User;
use App\Modules\Vendors\Application\InvalidVendorContext;
use App\Modules\Vendors\Application\ListVendorMembers;
use App\Modules\Vendors\Application\MissingVendorContext;
use App\Modules\Vendors\Application\ResolveVendorContext;
use App\Modules\Vendors\Contracts\VendorContext;
use App\Modules\Vendors\Domain\MemberRole;
use App\Modules\Vendors\Domain\Vendor;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Inserts a membership through a raw query, bypassing the membership use cases. */
function contextMember(int $vendorId, int $userId, string $role, string $status = 'active'): int
{
    return DB::table('vendor_members')->insertGetId([
        'vendor_id' => $vendorId,
        'user_id' => $userId,
        'role' => $role,
        'status' => $status,
        'deactivated_at' => $status === 'deactivated' ? '2026-11-01 12:00:00.000000' : null,
    ]);
}

it('resolves an active membership into a context with the exact membership fields', function (): void {
    $vendor = Vendor::factory()->create()->id;
    $other = Vendor::factory()->create()->id;
    $user = User::factory()->create()->id;
    contextMember($other, User::factory()->create()->id, 'manager');
    contextMember($other, $user, 'finance', 'deactivated');
    $member = contextMember($vendor, $user, 'fulfilment');

    $context = app(ResolveVendorContext::class)->handle($user);

    expect($context)->toBeInstanceOf(VendorContext::class)
        ->and($context?->vendorId)->toBe($vendor)
        ->and($context?->memberId)->toBe($member)
        ->and($context?->userId)->toBe($user)
        ->and($context?->role)->toBe(MemberRole::Fulfilment)
        ->and(fn () => $context->vendorId = $other)->toThrow(Error::class, 'readonly');
});

it('resolves an active member of a suspended vendor without filtering on vendor status', function (): void {
    $vendor = Vendor::factory()->create()->id;
    DB::table('vendors')->where('id', $vendor)->update(['status' => 'suspended']);
    $user = User::factory()->create()->id;
    $member = contextMember($vendor, $user, 'support');

    $context = app(ResolveVendorContext::class)->handle($user);

    expect($context?->vendorId)->toBe($vendor)
        ->and($context?->memberId)->toBe($member)
        ->and($context?->userId)->toBe($user)
        ->and($context?->role)->toBe(MemberRole::Support);
});

it('resolves no context for a deactivated membership, a nonmember or a missing user', function (): void {
    $vendor = Vendor::factory()->create()->id;
    $deactivated = User::factory()->create()->id;
    contextMember($vendor, $deactivated, 'manager', 'deactivated');
    $nonmember = User::factory()->create()->id;
    $missing = (int) DB::table('users')->max('id') + 1000;
    $resolve = app(ResolveVendorContext::class);

    expect($resolve->handle($deactivated))->toBeNull()
        ->and($resolve->handle($nonmember))->toBeNull()
        ->and($resolve->handle($missing))->toBeNull();
});

it('resolves no context for platform staff, even with an active membership row', function (): void {
    $vendor = Vendor::factory()->create()->id;
    $staff = User::factory()->create()->id;
    contextMember($vendor, $staff, 'owner');
    DB::table('users')->where('id', $staff)->update(['platform_role' => 'support']);

    expect(app(ResolveVendorContext::class)->handle($staff))->toBeNull();
});

it('propagates a database failure instead of resolving no context', function (): void {
    $vendor = Vendor::factory()->create()->id;
    $user = User::factory()->create()->id;
    contextMember($vendor, $user, 'manager');
    DB::connection()->beforeExecuting(function (string $sql, array $bindings, $connection): void {
        if (str_contains($sql, 'vendor_members')) {
            throw new QueryException((string) $connection->getName(), $sql, $bindings, new PDOException('Membership read failed.'));
        }
    });

    expect(fn () => app(ResolveVendorContext::class)->handle($user))
        ->toThrow(QueryException::class, 'Membership read failed.');
});

it('refuses a missing context', function (): void {
    expect(fn () => app(ListVendorMembers::class)->handle())
        ->toThrow(MissingVendorContext::class);
});

it('returns only the revalidated vendor roster including its historical membership rows', function (): void {
    $vendor = Vendor::factory()->create(['status' => 'approved'])->id;
    $otherVendor = Vendor::factory()->create(['status' => 'approved'])->id;
    $user = User::factory()->create()->id;
    $member = contextMember($vendor, $user, 'owner');
    $pastMember = contextMember($vendor, User::factory()->create()->id, 'manager', 'deactivated');
    contextMember($otherVendor, User::factory()->create()->id, 'manager');

    $context = app(ResolveVendorContext::class)->handle($user);
    $roster = app(ListVendorMembers::class)->handle($context);

    expect($roster->modelKeys())->toBe([$member, $pastMember]);
});

it('rejects a fabricated, inconsistent or stale vendor context', function (string $scenario): void {
    $vendor = Vendor::factory()->create(['status' => 'approved'])->id;
    $otherVendor = Vendor::factory()->create(['status' => 'approved'])->id;
    $user = User::factory()->create()->id;
    $otherUser = User::factory()->create()->id;
    $member = contextMember($vendor, $user, 'manager');
    $context = new VendorContext($vendor, $member, $user, MemberRole::Manager);

    switch ($scenario) {
        case 'fabricated':
            $context = new VendorContext($vendor, $member + 1, $user, MemberRole::Manager);
            break;
        case 'wrong vendor':
            $context = new VendorContext($otherVendor, $member, $user, MemberRole::Manager);
            break;
        case 'wrong user':
            $context = new VendorContext($vendor, $member, $otherUser, MemberRole::Manager);
            break;
        case 'deactivated':
            DB::table('vendor_members')->where('id', $member)->update([
                'status' => 'deactivated',
                'deactivated_at' => '2026-11-01 12:00:00.000000',
            ]);
            break;
        case 'role changed':
            DB::table('vendor_members')->where('id', $member)->update(['role' => 'finance']);
            break;
    }

    expect(fn () => app(ListVendorMembers::class)->handle($context))
        ->toThrow(InvalidVendorContext::class);
})->with(['fabricated', 'wrong vendor', 'wrong user', 'deactivated', 'role changed']);

it('rechecks vendor eligibility independently of resolution', function (string $status): void {
    $vendor = Vendor::factory()->create(['status' => $status])->id;
    $user = User::factory()->create()->id;
    contextMember($vendor, $user, 'manager');

    $context = app(ResolveVendorContext::class)->handle($user);

    expect($context)->toBeInstanceOf(VendorContext::class)
        ->and(fn () => app(ListVendorMembers::class)->handle($context))
        ->toThrow(InvalidVendorContext::class);
})->with(['pending', 'suspended']);
