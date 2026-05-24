<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreAddressRequest;
use App\Http\Requests\Customer\UpdateAddressRequest;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(): View
    {
        $addresses = auth()->user()->addresses()->latest()->get();

        return view('customer.addresses.index', compact('addresses'));
    }

    public function create(): View
    {
        return view('customer.addresses.create');
    }

    public function store(StoreAddressRequest $request): RedirectResponse
    {
        auth()->user()->addresses()->create($request->validated());

        return redirect()
            ->route('customer.addresses.index')
            ->with('address.created', true);
    }

    public function edit(Address $address): View
    {
        $this->authorize('update', $address);

        return view('customer.addresses.edit', compact('address'));
    }

    public function update(UpdateAddressRequest $request, Address $address): RedirectResponse
    {
        $this->authorize('update', $address);

        $address->update($request->validated());

        return redirect()
            ->route('customer.addresses.index')
            ->with('address.updated', true);
    }

    public function destroy(Address $address): RedirectResponse
    {
        $this->authorize('delete', $address);

        if ($address->orders()->exists()) {
            return back()->with('address.has_orders', true);
        }

        $address->delete();

        return redirect()
            ->route('customer.addresses.index')
            ->with('address.deleted', true);
    }
}
