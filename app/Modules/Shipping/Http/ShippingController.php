<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Http;

use App\Modules\Shipping\Application\ShippingSettings;
use App\Modules\Vendors\Contracts\VendorContext;
use App\Shared\DemoSimulator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final readonly class ShippingController
{
    public function __construct(private ShippingSettings $settings) {}

    private function context(Request $request): VendorContext
    {
        abort_unless(DemoSimulator::enabled(), 404);
        $context = $request->attributes->get(VendorContext::class);
        abort_unless($context instanceof VendorContext, 403);

        return $context;
    }

    public function show(Request $request): Response
    {
        return Inertia::render('Vendor/Shipping', $this->settings->read($this->context($request)));
    }

    public function update(Request $request): JsonResponse
    {
        $context = $this->context($request);
        $money = ['present', 'nullable', 'string', 'regex:/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/'];
        $data = $request->validate([
            'token' => 'required|string|size:64',
            'peninsular' => $money,
            'east_malaysia' => $money,
            'threshold' => $money,
        ]);

        return response()->json($this->settings->save($context, $data['token'],
            $this->sen($data['peninsular']), $this->sen($data['east_malaysia']), $this->sen($data['threshold'])));
    }

    private function sen(?string $amount): ?int
    {
        if ($amount === null) {
            return null;
        }

        $parts = explode('.', $amount);
        $sen = (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
        abort_if($sen > 4294967295, 422);

        return $sen;
    }
}
