<?php

declare(strict_types=1);

namespace Tests\Concurrency\Scenarios;

use App\Modules\Inventory\Application\VendorStock;
use App\Modules\Inventory\Contracts\DemoHolds;
use App\Modules\Vendors\Application\ResolveVendorContext;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Concurrency\Harness\Scenario;
use Tests\Concurrency\Harness\WorkerContext;

final class ReserveLastUnit implements Scenario
{
    public function prepare(Application $app, int $worker, array $arguments): void
    {
        DB::connection()->getPdo();
    }

    public function run(Application $app, int $worker, array $arguments, WorkerContext $context): array
    {
        if ($worker === 1 && isset($arguments['counter'])) {
            config(['cart.simulator' => true]);
            $vendor = $app->make(ResolveVendorContext::class)->handle((int) $arguments['counter']);
            if ($vendor === null) {
                throw new \RuntimeException('Missing stock membership');
            }
            $result = $app->make(VendorStock::class)->adjust($vendor, (string) $arguments['public'], (string) $arguments['order1'], 'count', 0, 'Physical count', 0);

            return ['status' => isset($result['error']) ? 409 : 200];
        }
        try {
            DB::transaction(fn () => $app->make(DemoHolds::class)->reserve((string) $arguments['order'.$worker], (int) $arguments['variant'], 1));

            return ['status' => 200];
        } catch (HttpException $e) {
            return ['status' => $e->getStatusCode()];
        }
    }
}
