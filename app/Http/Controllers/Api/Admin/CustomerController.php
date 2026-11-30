<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = User::where('role', 'customer')->latest();

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return UserResource::collection($query->get());
    }

    public function store(StoreCustomerRequest $request)
    {
        $data = $request->validated();

        $customer = User::create([
            ...$data,
            'password' => $data['password'] ?? 'password',
            'role' => 'customer',
        ]);

        return (new UserResource($customer))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $customer)
    {
        $user = User::where('role', 'customer')->findOrFail($customer);

        return new UserResource($user);
    }

    public function update(UpdateCustomerRequest $request, int $customer)
    {
        $user = User::where('role', 'customer')->findOrFail($customer);
        $data = $request->validated();

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return new UserResource($user);
    }
}
