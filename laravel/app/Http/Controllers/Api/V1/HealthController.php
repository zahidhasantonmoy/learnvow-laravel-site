<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\FeatureFlag;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'app' => config('app.name'),
            'version' => 'v1',
            'min_android_version' => (string) config('learnvow.android.min_android_version', '1.0.0'),
            'latest_android_version' => (string) config('learnvow.android.latest_android_version', '1.0.0'),
            'update_url' => (string) config('learnvow.android.update_url', 'https://vynixcore.top/'),
            'maintenance_mode' => (bool) config('learnvow.android.maintenance_mode', false),
            'maintenance_message_en' => (string) config(
                'learnvow.android.maintenance_message_en',
                'LearnVow is undergoing scheduled maintenance. Please try again shortly.'
            ),
            'maintenance_message_bn' => (string) config(
                'learnvow.android.maintenance_message_bn',
                'লার্নভাউে নির্ধারিত রক্ষণাবেক্ষণ চলছে। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।'
            ),
            'features' => FeatureFlag::all(),
            'server_time' => now()->toIso8601String(),
        ]);
    }
}
