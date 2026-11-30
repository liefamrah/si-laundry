<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStaffRequest;
use App\Http\Requests\UpdateStaffRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $query = User::where('role', 'admin')->latest();

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return UserResource::collection($query->get());
    }

    public function store(StoreStaffRequest $request)
    {
        $staff = User::create([
            ...$request->validated(),
            'role' => 'admin',
        ]);

        return (new UserResource($staff))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateStaffRequest $request, int $staff)
    {
        $user = User::where('role', 'admin')->findOrFail($staff);
        $data = $request->validated();

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return new UserResource($user);
    }

    public function destroy(int $staff)
    {
        $user = User::where('role', 'admin')->findOrFail($staff);

        if (
            $user->createdOrders()->exists()
            || $user->receivedPayments()->exists()
            || $user->statusChanges()->exists()
        ) {
            return response()->json([
                'message' => 'Akun admin sudah memiliki riwayat transaksi dan tidak dapat dihapus.',
            ], 422);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'Akun admin berhasil dihapus.']);
    }
}
