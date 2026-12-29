<?php

namespace App\Contracts;

use App\Models\SyncEvent;

interface SyncTransportInterface
{
    /**
     * Push a single outbox event to the configured remote cloud node.
     *
     * @return array{ok: bool, acknowledged: bool, permanent_failure: bool, error?: string}
     */
    public function push(SyncEvent $event): array;
}
