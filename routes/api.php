<?php

use App\Http\Controllers\Api\V1\SyncApiController;
use App\Models\Package;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
        'node_mode' => config('dwifi.node_mode'),
        'time_utc' => now('UTC')->toIso8601String(),
    ]));

    Route::get('/packages', function () {
        $packages = Package::with('profile')
            ->where('status', 'ACTIVE')
            ->where('available_online', true)
            ->orderBy('price_kobo')
            ->get()
            ->map(fn (Package $p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'price_kobo' => (int) $p->price_kobo,
                'currency' => $p->currency,
                'validity' => $p->formattedValidity(),
                'quota' => $p->formattedQuota(),
                'speed' => $p->formattedSpeed(),
                'device_limit' => (int) $p->device_limit,
            ]);

        return response()->json(['data' => $packages]);
    });

    // Cloud/local sync event ingestion endpoint (idempotent by event_uuid)
    Route::post('/sync/events', [SyncApiController::class, 'ingest']);
});
