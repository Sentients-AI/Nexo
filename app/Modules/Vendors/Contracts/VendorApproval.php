<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Contracts;

interface VendorApproval
{
    /**
     * Reads approval on the default connection, participating in any caller
     * transaction. Missing vendors are treated as unapproved.
     */
    public function isApproved(int $vendorId): bool;

    /**
     * Same approval rules and connection as isApproved().
     *
     * @param  list<int>  $vendorIds
     * @return list<int>
     */
    public function approvedIds(array $vendorIds): array;

    /** @return array{id: int, slug: string, name: string}|null */
    public function approvedStoreBySlug(string $slug): ?array;

    /** @return array{id: int, slug: string, name: string}|null */
    public function approvedStoreById(int $vendorId): ?array;

    /**
     * @param  list<int>  $vendorIds
     * @return array<int, array{slug: string, name: string}>
     */
    public function approvedStores(array $vendorIds): array;

    /**
     * Lists approved public stores, newest registered first.
     *
     * @param  positive-int  $limit
     * @return list<array{slug: string, name: string}>
     */
    public function listApprovedStores(int $limit): array;

    /**
     * Lists approved public stores in slug order, starting after the given public slug.
     *
     * @param  positive-int  $limit
     * @return list<array{slug: string, name: string}>
     */
    public function browseApprovedStores(int $limit, ?string $after): array;
}
