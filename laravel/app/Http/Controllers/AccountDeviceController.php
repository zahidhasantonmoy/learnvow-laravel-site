<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Services\DeviceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AccountDeviceController extends Controller
{
    public function __construct(
        private readonly DeviceService $devices,
    ) {}

    public function index(Request $request): View
    {
        $devices = $request->user()
            ->devices()
            ->orderByRaw('revoked_at IS NOT NULL')
            ->orderByDesc('last_seen_at')
            ->get();

        return view('account.devices', [
            'devices' => $devices,
            'activeCount' => $devices->whereNull('revoked_at')->count(),
            'maxDevices' => $this->devices->maxActiveDevices(),
            'currentDeviceId' => (string) ($request->cookie('learnvow_device_id') ?? ''),
            'noIndex' => true,
        ]);
    }

    public function destroy(Request $request, Device $device): RedirectResponse
    {
        Gate::authorize('revoke', $device);

        $this->devices->revoke(
            device: $device,
            actor: $request->user(),
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return redirect()
            ->route('account.devices.index')
            ->with('status', __('drm.devices.removed_flash'));
    }
}
