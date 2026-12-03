<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Services\DeviceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DeviceController extends Controller
{
    public function __construct(
        private readonly DeviceService $devices,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $devices = $request->user()
            ->devices()
            ->orderByDesc('last_seen_at')
            ->get(['id', 'device_id', 'device_name', 'platform', 'last_seen_at', 'revoked_at']);

        return response()->json([
            'max_devices' => Device::MAX_ACTIVE_DEVICES,
            'active_count' => $devices->whereNull('revoked_at')->count(),
            'devices' => $devices,
        ]);
    }

    public function destroy(Request $request, Device $device): JsonResponse
    {
        Gate::authorize('revoke', $device);

        $revoked = $this->devices->revoke($device, $request->user(), $request->ip(), $request->userAgent());

        return response()->json([
            'message' => 'Device revoked.',
            'device' => [
                'id' => $revoked->id,
                'device_id' => $revoked->device_id,
                'revoked_at' => $revoked->revoked_at?->toIso8601String(),
            ],
        ]);
    }
}
