<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http;

use App\Modules\Identity\Application\CustomerAddressBook;
use App\Modules\Identity\Domain\Address;
use App\Modules\Identity\Domain\AddressDetails;
use App\Modules\Identity\Domain\MalaysianState;
use App\Shared\Localization\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class AddressBookController
{
    public function __construct(private readonly CustomerAddressBook $book) {}

    public function index(Request $request): Response|RedirectResponse
    {
        $customer = CustomerSession::user($request);
        if ($customer === null) {
            return redirect()->route(Locale::fromCode(app()->getLocale())->value.'.login', ['account' => 'addresses']);
        }

        return Inertia::render('Storefront/AddressBook', [
            'addresses' => $this->book->list($customer->id)->map(static fn (Address $address): array => [
                'id' => (string) $address->id,
                'recipient_name' => $address->recipient_name,
                'phone' => $address->phone,
                'line1' => $address->line1,
                'line2' => $address->line2,
                'city' => $address->city,
                'postcode' => $address->postcode,
                'state' => $address->state,
                'zone_code' => $address->zone_code,
                'is_default' => $address->is_default,
            ])->all(),
            'states' => array_column(MalaysianState::cases(), 'value'),
            'status' => $request->session()->get('addressStatus'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = CustomerSession::user($request);
        if ($customer === null) {
            return $this->redirect('login');
        }

        [$details, $isDefault] = $this->input($request);
        $this->book->create($customer->id, $details, $isDefault);

        return $this->redirect('addresses.index', 303)->with('addressStatus', 'saved');
    }

    public function update(Request $request, string $address): RedirectResponse
    {
        $customer = CustomerSession::user($request);
        if ($customer === null) {
            return $this->redirect('login');
        }

        $addressId = $this->addressId($address);
        [$details, $isDefault] = $this->input($request);
        $this->book->update($customer->id, $addressId, $details, $isDefault);

        return $this->redirect('addresses.index', 303)->with('addressStatus', 'saved');
    }

    public function destroy(Request $request, string $address): RedirectResponse
    {
        $customer = CustomerSession::user($request);
        if ($customer === null) {
            return $this->redirect('login');
        }

        $this->book->delete($customer->id, $this->addressId($address));

        return $this->redirect('addresses.index', 303)->with('addressStatus', 'deleted');
    }

    /** @return array{AddressDetails, bool} */
    private function input(Request $request): array
    {
        $data = $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'postcode' => ['required', 'string', 'regex:/\A[0-9]{5}\z/'],
            'state' => ['required', Rule::enum(MalaysianState::class)],
            'is_default' => ['required', 'boolean'],
        ]);

        return [
            new AddressDetails(
                $data['recipient_name'],
                $data['phone'],
                $data['line1'],
                $data['line2'] ?? null,
                $data['city'],
                $data['postcode'],
                MalaysianState::from($data['state']),
            ),
            (bool) $data['is_default'],
        ];
    }

    private function addressId(string $address): int
    {
        $id = filter_var($address, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        return $id;
    }

    private function redirect(string $route, int $status = 302): RedirectResponse
    {
        return redirect()->route(Locale::fromCode(app()->getLocale())->value.'.'.$route, status: $status);
    }
}
