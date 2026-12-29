<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SyncEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyncApiController extends Controller
{
    public function ingest(Request $request): JsonResponse
    {
        $configuredToken = (string) config('dwifi.sync.api_token');
        if ($configuredToken !== '' && ! hash_equals($configuredToken, (string) $request->bearerToken())) {
            return response()->json(['message' => 'Unauthorized sync node.'], 401);
        }

        $validated = $request->validate([
            'event_uuid' => ['required', 'uuid'],
            'node_uuid' => ['required', 'uuid'],
            'sequence_no' => ['required', 'integer', 'min:1'],
            'entity_type' => ['required', 'string', 'max:80'],
            'entity_id' => ['required', 'integer'],
            'event_type' => ['required', 'string', 'max:80'],
            'payload_version' => ['nullable', 'integer', 'min:1'],
            'payload_json' => ['required', 'array'],
        ]);

        // Deduplicate strictly by event_uuid
        $existing = SyncEvent::where('event_uuid', $validated['event_uuid'])->first();
        if ($existing) {
            return response()->json([
                'status' => 'duplicate',
                'event_uuid' => $existing->event_uuid,
                'acknowledged' => true,
            ]);
        }

        $event = SyncEvent::create([
            'event_uuid' => $validated['event_uuid'],
            'node_uuid' => $validated['node_uuid'],
            'sequence_no' => $validated['sequence_no'],
            'entity_type' => $validated['entity_type'],
            'entity_id' => $validated['entity_id'],
            'event_type' => $validated['event_type'],
            'payload_version' => $validated['payload_version'] ?? 1,
            'payload_json' => $validated['payload_json'],
            'status' => 'ACKNOWLEDGED',
            'synced_at' => now('UTC'),
        ]);

        return response()->json([
            'status' => 'accepted',
            'event_uuid' => $event->event_uuid,
            'acknowledged' => true,
        ], 201);
    }
}
