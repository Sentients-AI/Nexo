<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('shows only approved stores to guests, including stores with no listed products', function (string $prefix, string $locale): void {
    DB::table('vendors')->insert([
        ['slug' => 'zulu', 'name' => 'Zulu Books', 'status' => 'approved'],
        ['slug' => 'pending', 'name' => 'Pending Store', 'status' => 'pending'],
        ['slug' => 'suspended', 'name' => 'Suspended Store', 'status' => 'suspended'],
        ['slug' => 'alpha', 'name' => 'Alpha Books', 'status' => 'approved'],
    ]);

    $this->get($prefix.'/stores')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Storefront/Stores')
        ->where('locale', $locale)
        ->where('stores', [
            ['name' => 'Alpha Books', 'href' => url($prefix.'/stores/alpha')],
            ['name' => 'Zulu Books', 'href' => url($prefix.'/stores/zulu')],
        ])
        ->where('firstHref', null)
        ->where('nextHref', null));
    $this->get($prefix.'/stores/alpha')->assertOk();
})->with([['', 'en'], ['/ms', 'ms'], ['/ar', 'ar']]);

it('paginates by public slug and preserves the page when switching languages', function (): void {
    foreach (range(25, 1) as $index) {
        $slug = sprintf('shop-%02d', $index);
        DB::table('vendors')->insert(['slug' => $slug, 'name' => $slug, 'status' => 'approved']);
    }

    $this->get('/ar/stores')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('stores', 24)
        ->where('stores.0.href', url('/ar/stores/shop-01'))
        ->where('stores.23.href', url('/ar/stores/shop-24'))
        ->where('nextHref', url('/ar/stores?after=shop-24'))
        ->where('languageLinks', null));

    $this->get('/ar/stores?after=shop-24&ignored=value')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('stores', [['name' => 'shop-25', 'href' => url('/ar/stores/shop-25')]])
        ->where('firstHref', url('/ar/stores'))
        ->where('nextHref', null)
        ->where('languageLinks.en', '/stores?after=shop-24')
        ->where('languageLinks.ms', '/ms/stores?after=shop-24')
        ->where('alternates.ms', url('/ms/stores')));
});

it('renders an empty directory and rejects malformed cursors', function (): void {
    $this->get('/stores')->assertOk()->assertInertia(fn (Assert $page) => $page->where('stores', []));
    $this->get('/stores?after[]=shop-24')->assertNotFound();
    $this->get('/ms/stores?after=UPPER_CASE')->assertNotFound();
});
