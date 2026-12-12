<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Http\Middleware;

use App\Modules\Vendors\Application\ResolveVendorContext;
use App\Modules\Vendors\Contracts\VendorContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class RequireVendorContext
{
    public function __construct(private ResolveVendorContext $resolve) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');
        if ($user === null) {
            abort_if($request->user('staff') !== null, 403);
            $locale = explode('.', (string) $request->route()?->getName(), 2)[0];

            return redirect()->route($locale.'.login');
        }

        abort_unless($user->hasVerifiedEmail(), 403);
        $id = $user->getAuthIdentifier();
        abort_unless(is_int($id), 403);
        $context = $this->resolve->handle($id);
        abort_if($context === null, 403);
        $request->attributes->set(VendorContext::class, $context);

        return $next($request);
    }
}
