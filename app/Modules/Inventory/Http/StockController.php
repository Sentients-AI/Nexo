<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http;

use App\Modules\Inventory\Application\VendorStock;
use App\Modules\Vendors\Contracts\VendorContext;
use App\Shared\DemoSimulator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final readonly class StockController
{
    public function __construct(private VendorStock $stock) {}

    private function context(Request $request): VendorContext
    {
        abort_unless(DemoSimulator::enabled(), 404);
        $context = $request->attributes->get(VendorContext::class);
        abort_unless($context instanceof VendorContext, 403);

        return $context;
    }

    public function show(Request $request): Response
    {
        $context = $this->context($request);
        $data = $request->validate([
            'variant' => 'sometimes|ulid',
            'page' => 'sometimes|integer|min:1|max:100000',
            'sku' => 'nullable|string|max:100',
            'availability' => 'nullable|in:available,reserved,empty,low',
            'movement' => 'nullable|string|in:receive,damage,correction,count,reserve,consume,release,restock,returned',
            'listPage' => 'sometimes|integer|min:1|max:100000',
        ]);

        return Inertia::render('Vendor/Stock', $this->stock->page(
            $context, $data['variant'] ?? null, (int) ($data['page'] ?? 1),
            $data['sku'] ?? '', $data['availability'] ?? '', $data['movement'] ?? ''
        ) + ['listPage' => (int) ($data['listPage'] ?? 1)]);
    }

    public function threshold(Request $request): JsonResponse
    {
        $context = $this->context($request);
        $limit = 'present|nullable|integer:strict|between:0,4294967295';
        $data = $request->validate(['variant' => 'required|ulid', 'expected' => $limit, 'threshold' => $limit]);
        $result = $this->stock->threshold($context, $data['variant'], $data['expected'], $data['threshold']);

        return response()->json($result, $result['conflict'] ? 409 : 200);
    }

    public function adjust(Request $request): JsonResponse
    {
        $context = $this->context($request);
        $data = $request->validate([
            'variant' => 'required|ulid', 'requestId' => 'required|uuid', 'kind' => 'required|in:receive,damage,correction,count',
            'quantity' => 'required|integer|between:-4294967295,4294967295', 'reason' => 'required|string|max:250',
            'version' => 'required|integer|between:0,4294967295',
        ]);
        try {
            $result = $this->stock->adjust($context, $data['variant'], $data['requestId'], $data['kind'], (int) $data['quantity'], $data['reason'], (int) $data['version']);
        } catch (UniqueConstraintViolationException) {
            abort(409);
        }

        return response()->json($result, match ($result['error'] ?? null) {
            'stale' => 409,'floor' => 422,default => 200,
        });
    }
}
