<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreAddressRequest;
use App\Http\Requests\Customer\UpdateAddressRequest;
use App\Http\Resources\V1\AddressResource;
use App\Models\Address;
use Illuminate\Http\JsonResponse;

class AddressController extends Controller
{
    public function index(): JsonResponse
    {
        $addresses = auth()->user()->addresses()->latest()->get();

        return AddressResource::collection($addresses)->response();
    }

    public function store(StoreAddressRequest $request): JsonResponse
    {
        $address = $request->user()->addresses()->create($request->validated());

        return (new AddressResource($address))->response()->setStatusCode(201);
    }

    public function update(UpdateAddressRequest $request, Address $address): JsonResponse
    {
        $this->authorize('update', $address);

        $address->update($request->validated());

        return (new AddressResource($address))->response();
    }

    public function destroy(Address $address): JsonResponse
    {
        $this->authorize('delete', $address);

        if ($address->orders()->exists()) {
            return response()->json([
                'message' => 'This address cannot be deleted because it is linked to orders.',
            ], 422);
        }

        $address->delete();

        return response()->json(['message' => 'Address deleted.']);
    }
}
