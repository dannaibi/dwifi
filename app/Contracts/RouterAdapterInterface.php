<?php

namespace App\Contracts;

use App\Models\Router;

interface RouterAdapterInterface
{
    /**
     * Test connectivity to the router and return identity/version metadata.
     *
     * @return array{ok: bool, identity?: string, version?: string, model?: string, uptime?: string, message: string}
     */
    public function testConnection(Router $router): array;

    /**
     * Provision a hotspot user on the router.
     *
     * @return array{ok: bool, message: string, router_user_id?: string}
     */
    public function provisionHotspotUser(Router $router, string $username, string $password, string $profileName, ?int $dataLimitBytes = null, ?int $uptimeLimitSeconds = null): array;

    /**
     * Disable a hotspot user on the router.
     *
     * @return array{ok: bool, message: string}
     */
    public function disableHotspotUser(Router $router, string $username): array;

    /**
     * Disconnect an active hotspot session.
     *
     * @return array{ok: bool, message: string}
     */
    public function disconnectSession(Router $router, string $username): array;

    /**
     * Fetch active hotspot sessions from the router.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listActiveSessions(Router $router): array;
}
