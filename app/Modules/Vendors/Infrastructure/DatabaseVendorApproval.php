<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Infrastructure;

use App\Modules\Vendors\Contracts\VendorApproval;
use App\Modules\Vendors\Domain\Vendor;
use App\Modules\Vendors\Domain\VendorStatus;
use Illuminate\Database\Eloquent\Builder;

final class DatabaseVendorApproval implements VendorApproval
{
    public function isApproved(int $vendorId): bool
    {
        return $this->approvedIds([$vendorId]) !== [];
    }

    public function approvedIds(array $vendorIds): array
    {
        if ($vendorIds === []) {
            return [];
        }

        return $this->approved()
            ->whereIntegerInRaw('id', $vendorIds)
            ->pluck('id')->values()->all();
    }

    public function approvedStoreBySlug(string $slug): ?array
    {
        return $this->store($this->approved()->where('slug', $slug));
    }

    public function approvedStoreById(int $vendorId): ?array
    {
        return $this->store($this->approved()->whereKey($vendorId));
    }

    public function approvedStores(array $vendorIds): array
    {
        return $this->approved()->whereIntegerInRaw('id', $vendorIds)->get(['id', 'slug', 'name'])
            ->mapWithKeys(static fn (Vendor $vendor): array => [
                $vendor->id => ['slug' => $vendor->slug, 'name' => $vendor->name],
            ])->all();
    }

    public function listApprovedStores(int $limit): array
    {
        return $this->approved()
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['slug', 'name'])
            ->map(static fn (Vendor $vendor): array => ['slug' => $vendor->slug, 'name' => $vendor->name])
            ->values()->all();
    }

    public function browseApprovedStores(int $limit, ?string $after): array
    {
        $stores = $this->approved()->orderBy('slug')->limit($limit);
        if ($after !== null) {
            $stores->where('slug', '>', $after);
        }

        return $stores->get(['slug', 'name'])
            ->map(static fn (Vendor $vendor): array => ['slug' => $vendor->slug, 'name' => $vendor->name])
            ->values()->all();
    }

    /** @return Builder<Vendor> */
    private function approved(): Builder
    {
        return Vendor::query()->where('status', VendorStatus::Approved->value);
    }

    /**
     * @param  Builder<Vendor>  $query
     * @return array{id: int, slug: string, name: string}|null
     */
    private function store(Builder $query): ?array
    {
        $vendor = $query->first(['id', 'slug', 'name']);

        return $vendor === null ? null : ['id' => $vendor->id, 'slug' => $vendor->slug, 'name' => $vendor->name];
    }
}
