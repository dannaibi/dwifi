<?php

namespace App\Services\Sync;

use App\Models\SyncEvent;
use App\Models\SyncNode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Transactional Outbox coordinator for offline/local -> cloud synchronization.
 * Commits sync_events in the same DB transaction as the business mutation.
 */
class SyncCoordinator
{
    public function getOrCreateLocalNode(?int $locationId = null): SyncNode
    {
        $node = SyncNode::where('role', 'LOCAL')->orderBy('id')->first();
        if ($node) {
            return $node;
        }

        return SyncNode::create([
            'node_uuid' => (string) Str::uuid(),
            'name' => config('app.name', 'D.WIFI') . ' Local Edge Node',
            'location_id' => $locationId,
            'role' => 'LOCAL',
            'last_sequence_no' => 0,
            'status' => 'ACTIVE',
            'software_version' => '1.0.0',
        ]);
    }

    public function recordEvent(
        string $entityType,
        int $entityId,
        string $eventType,
        array $payload,
        ?int $locationId = null,
        int $payloadVersion = 1,
    ): SyncEvent {
        return DB::transaction(function () use ($entityType, $entityId, $eventType, $payload, $locationId, $payloadVersion) {
            $node = $this->getOrCreateLocalNode($locationId);

            // Lock the node row to allocate a strictly monotonic sequence number
            $locked = SyncNode::whereKey($node->id)->lockForUpdate()->firstOrFail();
            $nextSeq = $locked->last_sequence_no + 1;
            $locked->update(['last_sequence_no' => $nextSeq]);

            return SyncEvent::create([
                'event_uuid' => (string) Str::uuid(),
                'node_uuid' => $locked->node_uuid,
                'sequence_no' => $nextSeq,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'event_type' => $eventType,
                'payload_version' => $payloadVersion,
                'payload_json' => $payload,
                'status' => 'PENDING',
                'attempts' => 0,
            ]);
        });
    }
}
