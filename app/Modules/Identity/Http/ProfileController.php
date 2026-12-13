<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http;

use App\Modules\Identity\Application\CustomerAccounts;
use App\Modules\Identity\Domain\User;
use App\Shared\Localization\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class ProfileController
{
    public function edit(Request $request): Response|RedirectResponse
    {
        $customer = $this->customer($request);
        if ($customer === null) {
            return redirect()->route(Locale::fromCode(app()->getLocale())->value.'.login');
        }

        return Inertia::render('Storefront/Profile', [
            'profile' => [
                'name' => $customer->name,
                'preferredLocale' => $customer->preferred_locale ?? Locale::fromCode(app()->getLocale())->value,
            ],
            'saved' => $request->session()->get('profileSaved', false),
        ]);
    }

    public function update(Request $request, CustomerAccounts $accounts): RedirectResponse
    {
        $customer = $this->customer($request);
        if ($customer === null) {
            return redirect()->route(Locale::fromCode(app()->getLocale())->value.'.login');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'preferred_locale' => ['required', Rule::enum(Locale::class)],
        ]);

        abort_unless($accounts->updateProfile($customer->id, $data['name'], $data['preferred_locale']), 403);

        return redirect()->route($data['preferred_locale'].'.profile.edit')->with('profileSaved', true);
    }

    private function customer(Request $request): ?User
    {
        $user = $request->user('web');
        abort_if($request->user('staff') !== null || ($user instanceof User && $user->platform_role !== null), 403);

        return $user instanceof User ? $user : null;
    }
}
