<?php

declare(strict_types=1);

use App\Modules\Catalogue\Application\Queries\ListStorefrontCategories;
use App\Modules\Inventory\Contracts\DemoHolds;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

function verifyDemo(bool $ok, string $message): void
{
    if (! $ok) {
        throw new RuntimeException($message);
    }
}

function rejectedWrite(Closure $write, int $code): void
{
    try {
        $write();
    } catch (QueryException $e) {
        if (($e->errorInfo[1] ?? null) === $code) {
            return;
        }
        throw $e;
    }
    throw new RuntimeException("Expected database error $code");
}

verifyDemo(getenv('GITHUB_ACTIONS') === 'true' && $app->environment('testing')
    && ! $app->configurationIsCached() && DB::getDefaultConnection() === 'mariadb'
    && config('cache.stores.database.lock_connection') === 'mariadb_locks', 'Expected isolated CI');

foreach (['mariadb', 'mariadb_locks'] as $name) {
    $connection = DB::connection($name);
    foreach (['driver' => 'mariadb', 'database' => 'nexo_testing', 'host' => '127.0.0.1', 'username' => 'nexo_test'] as $key => $value) {
        verifyDemo($connection->getConfig($key) === $value, "Unexpected $key");
    }
    verifyDemo(! $connection->getConfig('unix_socket') && ! $connection->getConfig('url')
        && (string) $connection->getConfig('port') === '3306', 'Unexpected endpoint');
    $server = $connection->selectOne('SELECT DATABASE() AS db, VERSION() AS ver, CURRENT_USER() AS account');
    verifyDemo($server->db === 'nexo_testing' && str_starts_with($server->account, 'nexo_test@')
        && str_starts_with($server->ver, '11.4.') && str_contains($server->ver, 'MariaDB'), 'Unexpected server');
}
verifyDemo(DB::select('SHOW TABLES') === [], 'Expected empty CI database');
verifyDemo($kernel->call('migrate', ['--force' => true]) === 0, $kernel->output());

$names = ['en' => 'Books', 'ar' => 'كتب', 'ms' => 'Buku'];
$id = (string) Str::ulid();
$row = ['public_id' => $id, 'slug' => 'books', 'name' => json_encode($names), 'is_active' => true];
$category = DB::table('categories')->insertGetId($row);
verifyDemo((new ListStorefrontCategories)->handle()[0]['name'] === $names, 'Translation mismatch');
verifyDemo(DB::table('categories')->value('path') === "/$id/", 'Wrong generated path');
rejectedWrite(fn () => DB::table('categories')->update(['name' => '{}']), 4025);
rejectedWrite(fn () => DB::table('categories')->update(['public_id' => str_repeat('a', 26)]), 4025);

$vendor = DB::table('vendors')->insertGetId(['slug' => 'shop', 'name' => 'Shop']);
$other = DB::table('vendors')->insertGetId(['slug' => 'other', 'name' => 'Other']);
foreach (['PENDING', 'pending '] as $invalid) {
    rejectedWrite(fn () => DB::table('vendors')->where('id', $vendor)->update(['status' => $invalid]), 4025);
}
$product = DB::table('products')->insertGetId([
    'vendor_id' => $vendor, 'category_id' => $category, 'public_id' => (string) Str::ulid(),
    'slug' => 'book', 'title' => 'Book', 'description' => 'Demo',
]);
$image = ['product_id' => $product, 'width' => 100, 'height' => 100, 'path' => 'demo.webp'];
rejectedWrite(fn () => DB::table('product_images')->insert($image + ['vendor_id' => $other, 'position' => 1]), 1452);
rejectedWrite(fn () => DB::table('product_images')->insert($image + ['vendor_id' => $vendor, 'position' => 7]), 4025);
DB::table('product_images')->insert($image + ['vendor_id' => $vendor, 'position' => 1]);
rejectedWrite(fn () => DB::table('product_images')->insert(['path' => 'other.webp', 'vendor_id' => $vendor, 'position' => 1] + $image), 1062);

$variant = ['product_id' => $product, 'public_id' => (string) Str::ulid(), 'sku' => 'BOOK', 'price_minor' => 100, 'weight_grams' => 50];
rejectedWrite(fn () => DB::table('variants')->insert($variant + ['vendor_id' => $other]), 1452);
$variantId = DB::table('variants')->insertGetId($variant + ['vendor_id' => $vendor]);
rejectedWrite(fn () => DB::table('stock_levels')->insert(['variant_id' => $variantId, 'vendor_id' => $other]), 1452);
rejectedWrite(fn () => DB::table('stock_levels')->insert(['variant_id' => $variantId, 'vendor_id' => $vendor, 'reserved' => 1]), 4025);
$cart = DB::table('carts')->insertGetId(['session_token_hash' => hash('sha256', 'demo')]);
rejectedWrite(fn () => DB::table('cart_lines')->insert(['cart_id' => $cart, 'variant_id' => $variantId, 'qty' => 21, 'price_minor' => 100]), 4025);

$user = DB::table('users')->insertGetId(['name' => 'Demo', 'email' => 'demo@example.invalid', 'password' => 'disabled']);
$application = ['user_id' => $user, 'store_name' => 'A', 'description' => 'Demo', 'contact_phone' => '000', 'category_focus' => 'Books'];
DB::table('vendor_applications')->insert($application + ['public_id' => (string) Str::ulid()]);
rejectedWrite(fn () => DB::table('vendor_applications')->insert($application + ['public_id' => (string) Str::ulid()]), 1062);

DB::table('stock_levels')->insert(['variant_id' => $variantId, 'vendor_id' => $vendor, 'on_hand' => 1]);
$order = ['id' => (string) Str::uuid(), 'user_id' => $user, 'checkout_key' => (string) Str::uuid(), 'total' => 900, 'status' => 'pending', 'address' => 'Demo', 'expires_at' => now()->addMinutes(15)];
DB::table('demo_orders')->insert($order);
rejectedWrite(fn () => DB::table('demo_orders')->insert(['id' => (string) Str::uuid()] + $order), 1062);
rejectedWrite(fn () => DB::table('demo_holds')->insert(['order_id' => $order['id'], 'variant_id' => $variantId, 'qty' => 0, 'status' => 'active']), 4025);
$holds = new DemoHolds;
DB::beginTransaction();
$holds->reserve($order['id'], $variantId, 1);
verifyDemo(DB::table('stock_levels')->value('reserved') === 1, 'Reserve failed');
DB::rollBack();
verifyDemo(DB::table('stock_levels')->value('reserved') === 0, 'Reservation rollback failed');
DB::transaction(function () use ($holds, $order, $variantId): void {
    $holds->reserve($order['id'], $variantId, 1);
    $holds->finish($order['id'], true);
    $holds->finish($order['id'], true);
});
verifyDemo(DB::table('stock_levels')->value('on_hand') === 0 && DB::table('demo_movements')->count() === 2, 'Duplicate movement');

$key = ['order_id' => $order['id'], 'vendor_id' => $vendor];
DB::table('demo_vendor_orders')->insert($key + ['snapshot' => '{}', 'status' => 'awaiting_fulfilment']);
$event = $key + ['user_id' => $user, 'previous' => 'awaiting_fulfilment', 'status' => 'cancelled', 'reason' => 'Demo'];
rejectedWrite(fn () => DB::table('demo_fulfilment_events')->insert(['vendor_id' => $other] + $event), 1452);
DB::table('demo_fulfilment_events')->insert($event);
rejectedWrite(fn () => DB::table('demo_fulfilment_events')->insert($event), 1062);
DB::transaction(function () use ($key, $holds, $vendor, $order): void {
    $holds->restoreStore($order['id'], $vendor);
    DB::table('demo_refunds')->insert($key + ['amount' => 900]);
});
rejectedWrite(fn () => DB::table('demo_refunds')->insert($key + ['amount' => 900]), 1062);
verifyDemo(DB::table('stock_levels')->value('on_hand') === 1, 'Missing stock return');

$delivery = $key + ['actor' => 'system', 'confirmed_at' => now()];
rejectedWrite(fn () => DB::table('demo_deliveries')->insert(['vendor_id' => $other] + $delivery), 1452);
rejectedWrite(fn () => DB::table('demo_deliveries')->insert(['actor' => 'buyer'] + $delivery), 4025);
DB::table('demo_deliveries')->insert($delivery);
rejectedWrite(fn () => DB::table('demo_deliveries')->insert($delivery), 1062);

$returnRow = $key + ['line_no' => 0, 'qty' => 1, 'status' => 'requested', 'reason' => 'Demo'];
rejectedWrite(fn () => DB::table('demo_returns')->insert(['vendor_id' => $other] + $returnRow), 1452);
rejectedWrite(fn () => DB::table('demo_returns')->insert(['qty' => 0] + $returnRow), 4025);
DB::table('demo_returns')->insert($returnRow);
