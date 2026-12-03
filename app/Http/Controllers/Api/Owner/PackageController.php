<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePackageRequest;
use App\Http\Requests\UpdatePackageRequest;
use App\Http\Resources\PackageResource;
use App\Models\Package;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    public function index(Request $request)
    {
        $query = Package::query()->latest();

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return PackageResource::collection($query->get());
    }

    public function store(StorePackageRequest $request)
    {
        $package = Package::create($request->validated())->refresh();

        return (new PackageResource($package))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Package $package)
    {
        return new PackageResource($package);
    }

    public function update(UpdatePackageRequest $request, Package $package)
    {
        $package->update($request->validated());

        return new PackageResource($package);
    }

    public function destroy(Package $package)
    {
        if ($package->orders()->exists()) {
            return response()->json([
                'message' => 'Paket sudah digunakan pada pesanan dan tidak dapat dihapus. Nonaktifkan paket melalui is_active.',
            ], 422);
        }

        $package->delete();

        return response()->json(['message' => 'Paket berhasil dihapus.']);
    }
}
