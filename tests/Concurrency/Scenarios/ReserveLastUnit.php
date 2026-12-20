<?php

declare(strict_types=1);

namespace Tests\Concurrency\Scenarios;

use App\Modules\Inventory\Contracts\DemoHolds;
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
        try {
            DB::transaction(fn () => $app->make(DemoHolds::class)->reserve((string) $arguments['order'.$worker], (int) $arguments['variant'], 1));

            return ['status' => 200];
        } catch (HttpException $e) {
            return ['status' => $e->getStatusCode()];
        }
    }
}
