<?php

namespace App\Services\Mikrotik;

use App\Contracts\RouterAdapterInterface;
use App\Models\Router;
use App\Models\RouterCommand;
use App\Models\RouterEvent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * RouterOS adapter boundary. Never place raw RouterOS commands in controllers or views.
 */
class MikrotikService implements RouterAdapterInterface
{
    public function __construct(
        private ?string $driver = null,
    ) {
        $this->driver = $driver ?? config('dwifi.router_driver', 'mock');
    }

    public function testConnection(Router $router): array
    {
        if ($this->driver === 'mock') {
            $router->update([
                'status' => 'LAB',
                'last_seen_at' => now('UTC'),
                'identity' => $router->identity ?: 'DWIFI-HAPAX3-LAB',
                'routeros_version' => $router->routeros_version ?: '7.x (mock)',
            ]);

            $this->logEvent($router, 'CONNECTION_TEST', 'INFO', 'Mock/lab connection test succeeded.');

            return [
                'ok' => true,
                'identity' => $router->identity,
                'version' => $router->routeros_version,
                'model' => $router->model ?? 'hAP ax3',
                'uptime' => 'simulated',
                'message' => 'Connected via mock/lab driver (configure RouterOS API after hardware inventory).',
            ];
        }

        $client = null;
        try {
            $client = $this->connectClient($router);
            $identityRows = $client->execute('/system/identity/print');
            $resourceRows = $client->execute('/system/resource/print');

            $identity = $identityRows[0]['name'] ?? $router->identity;
            $version = $resourceRows[0]['version'] ?? $router->routeros_version;
            $board = $resourceRows[0]['board-name'] ?? $router->model;
            $uptime = $resourceRows[0]['uptime'] ?? null;

            $router->update([
                'identity' => $identity,
                'routeros_version' => $version,
                'model' => $board,
                'status' => 'ONLINE',
                'last_seen_at' => now('UTC'),
            ]);

            $this->logEvent($router, 'CONNECTION_TEST', 'INFO', "Connected to {$identity} ({$board}, RouterOS {$version}).", [
                'identity' => $identity,
                'version' => $version,
                'board_name' => $board,
                'uptime' => $uptime,
            ]);

            return [
                'ok' => true,
                'identity' => $identity,
                'version' => $version,
                'model' => $board,
                'uptime' => $uptime,
                'message' => "Connected to {$identity} ({$board}, RouterOS {$version}).",
            ];
        } catch (\Throwable $e) {
            $router->update(['status' => 'OFFLINE']);
            $this->logEvent($router, 'CONNECTION_FAILED', 'ERROR', $e->getMessage());

            return [
                'ok' => false,
                'message' => $e->getMessage(),
            ];
        } finally {
            $client?->close();
        }
    }

    public function queueCommand(Router $router, string $commandType, array $payload, ?int $requestedBy = null): RouterCommand
    {
        return RouterCommand::create([
            'router_id' => $router->id,
            'command_uuid' => (string) Str::uuid(),
            'command_type' => $commandType,
            'payload_encrypted' => $payload,
            'status' => 'QUEUED',
            'attempts' => 0,
            'requested_by' => $requestedBy ?? Auth::id(),
            'queued_at' => now('UTC'),
        ]);
    }

    public function executeQueuedCommand(RouterCommand $command): bool
    {
        if (! in_array($command->status, ['QUEUED', 'RETRY_WAIT'], true)) {
            return false;
        }

        $command->update([
            'status' => 'RUNNING',
            'attempts' => $command->attempts + 1,
        ]);

        $router = $command->router;
        $payload = $command->payload_encrypted ?? [];

        try {
            $result = match ($command->command_type) {
                'PROVISION_USER' => $this->provisionHotspotUser(
                    $router,
                    (string) ($payload['username'] ?? ''),
                    (string) ($payload['password'] ?? ''),
                    (string) ($payload['profile_name'] ?? 'default'),
                    isset($payload['data_limit_bytes']) ? (int) $payload['data_limit_bytes'] : null,
                    isset($payload['uptime_limit_seconds']) ? (int) $payload['uptime_limit_seconds'] : null,
                ),
                'DISABLE_USER' => $this->disableHotspotUser($router, (string) ($payload['username'] ?? '')),
                'DISCONNECT_SESSION' => $this->disconnectSession($router, (string) ($payload['username'] ?? '')),
                default => ['ok' => false, 'message' => "Unsupported command type: {$command->command_type}"],
            };

            if ($result['ok']) {
                $command->update([
                    'status' => 'SUCCEEDED',
                    'last_error' => null,
                    'completed_at' => now('UTC'),
                ]);

                return true;
            }

            $status = $command->attempts >= 5 ? 'FAILED' : 'RETRY_WAIT';
            $command->update([
                'status' => $status,
                'last_error' => $result['message'] ?? 'Unknown router error',
            ]);

            return false;
        } catch (\Throwable $e) {
            $status = $command->attempts >= 5 ? 'FAILED' : 'RETRY_WAIT';
            $command->update([
                'status' => $status,
                'last_error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function provisionHotspotUser(
        Router $router,
        string $username,
        string $password,
        string $profileName,
        ?int $dataLimitBytes = null,
        ?int $uptimeLimitSeconds = null,
    ): array {
        if ($this->driver === 'mock') {
            $this->logEvent($router, 'USER_PROVISIONED', 'INFO', "Provisioned hotspot user {$username} (profile: {$profileName}) via mock driver.", [
                'username' => $username,
                'profile' => $profileName,
                'data_limit_bytes' => $dataLimitBytes,
                'uptime_limit_seconds' => $uptimeLimitSeconds,
            ]);

            return [
                'ok' => true,
                'message' => 'Provisioned in mock/lab mode.',
                'router_user_id' => 'mock-' . $username,
            ];
        }

        $client = null;
        try {
            $client = $this->connectClient($router);

            // Ensure the requested RouterOS user profile exists (auto-create if missing)
            if ($profileName !== '' && $profileName !== 'default') {
                $profileCheck = $client->execute('/ip/hotspot/user/profile/print', [], ['?name=' . $profileName]);
                if (empty($profileCheck)) {
                    $dbProfile = \App\Models\RouterProfile::where('router_id', $router->id)
                        ->where('name', $profileName)
                        ->first();
                    $pkgProfile = \App\Models\PackageProfile::with('package')
                        ->where('router_profile_name', $profileName)
                        ->first();

                    $rateLimit = $dbProfile?->rate_limit;
                    if (! $rateLimit && $pkgProfile) {
                        $up = max(1, (int) round($pkgProfile->upload_kbps / 1000));
                        $down = max(1, (int) round($pkgProfile->download_kbps / 1000));
                        $rateLimit = "{$up}M/{$down}M";
                    }
                    $sharedUsers = (int) ($dbProfile?->shared_users ?? $pkgProfile?->package?->device_limit ?? 1);

                    $createParams = [
                        'name' => $profileName,
                        'shared-users' => (string) max(1, $sharedUsers),
                    ];
                    if ($rateLimit) {
                        $createParams['rate-limit'] = $rateLimit;
                    }
                    $client->execute('/ip/hotspot/user/profile/add', $createParams);
                    $this->logEvent($router, 'PROFILE_CREATED', 'INFO', "Auto-created RouterOS profile {$profileName} ({$rateLimit}, shared-users: {$sharedUsers}).");
                }
            }

            $existing = $client->execute('/ip/hotspot/user/print', [], ['?name=' . $username]);
            $params = [
                'name' => $username,
                'password' => $password,
                'profile' => $profileName,
                'disabled' => 'no',
            ];
            if ($dataLimitBytes !== null && $dataLimitBytes > 0) {
                $params['limit-bytes-total'] = (string) $dataLimitBytes;
            }
            if ($uptimeLimitSeconds !== null && $uptimeLimitSeconds > 0) {
                $params['limit-uptime'] = $uptimeLimitSeconds . 's';
            }

            if (! empty($existing[0]['.id'])) {
                $params['.id'] = $existing[0]['.id'];
                $client->execute('/ip/hotspot/user/set', $params);
                $userId = $existing[0]['.id'];
            } else {
                $res = $client->execute('/ip/hotspot/user/add', $params);
                $userId = $res[0]['ret'] ?? null;
            }

            $this->logEvent($router, 'USER_PROVISIONED', 'INFO', "Provisioned hotspot user {$username} (profile: {$profileName}, uptime: " . ($uptimeLimitSeconds ? "{$uptimeLimitSeconds}s" : 'unlimited') . ").");

            return [
                'ok' => true,
                'message' => "Provisioned hotspot user {$username}.",
                'router_user_id' => $userId,
            ];
        } catch (\Throwable $e) {
            $this->logEvent($router, 'PROVISION_FAILED', 'ERROR', "Failed to provision {$username}: {$e->getMessage()}");

            return ['ok' => false, 'message' => $e->getMessage()];
        } finally {
            $client?->close();
        }
    }

    public function disableHotspotUser(Router $router, string $username): array
    {
        if ($this->driver === 'mock') {
            $this->logEvent($router, 'USER_DISABLED', 'INFO', "Disabled hotspot user {$username} via mock driver.");

            return ['ok' => true, 'message' => 'Disabled in mock/lab mode.'];
        }

        $client = null;
        try {
            $client = $this->connectClient($router);
            $existing = $client->execute('/ip/hotspot/user/print', [], ['?name=' . $username]);
            if (empty($existing[0]['.id'])) {
                return ['ok' => true, 'message' => "User {$username} not found on router."];
            }

            $client->execute('/ip/hotspot/user/set', [
                '.id' => $existing[0]['.id'],
                'disabled' => 'yes',
            ]);

            // Remove any saved router login cookies so disabled/expired users cannot auto-reconnect
            $this->removeHotspotCookies($client, $username);

            $this->logEvent($router, 'USER_DISABLED', 'INFO', "Disabled hotspot user {$username}.");

            return ['ok' => true, 'message' => "Disabled hotspot user {$username}."];
        } catch (\Throwable $e) {
            $this->logEvent($router, 'DISABLE_FAILED', 'ERROR', "Failed to disable {$username}: {$e->getMessage()}");

            return ['ok' => false, 'message' => $e->getMessage()];
        } finally {
            $client?->close();
        }
    }

    public function disconnectSession(Router $router, string $username): array
    {
        if ($this->driver === 'mock') {
            $this->logEvent($router, 'SESSION_DISCONNECTED', 'INFO', "Disconnected active session for {$username} via mock driver.");

            return ['ok' => true, 'message' => 'Disconnected in mock/lab mode.'];
        }

        $client = null;
        try {
            $client = $this->connectClient($router);
            $active = $client->execute('/ip/hotspot/active/print', [], ['?user=' . $username]);
            foreach ($active as $row) {
                if (! empty($row['.id'])) {
                    $client->execute('/ip/hotspot/active/remove', ['.id' => $row['.id']]);
                }
            }

            // Also clear any router login cookies for this voucher
            $this->removeHotspotCookies($client, $username);

            $this->logEvent($router, 'SESSION_DISCONNECTED', 'INFO', "Disconnected active session(s) for {$username}.");

            return ['ok' => true, 'message' => "Disconnected active session(s) for {$username}."];
        } catch (\Throwable $e) {
            $this->logEvent($router, 'DISCONNECT_FAILED', 'ERROR', "Failed to disconnect {$username}: {$e->getMessage()}");

            return ['ok' => false, 'message' => $e->getMessage()];
        } finally {
            $client?->close();
        }
    }

    public function listActiveSessions(Router $router): array
    {
        if ($this->driver === 'mock') {
            return [];
        }

        $client = null;
        try {
            $client = $this->connectClient($router);

            return $client->execute('/ip/hotspot/active/print');
        } finally {
            $client?->close();
        }
    }

    /**
     * List all hotspot users configured on the router (name => row).
     *
     * @return array<string, array<string, string>>
     */
    public function listHotspotUsers(Router $router): array
    {
        if ($this->driver === 'mock') {
            return [];
        }

        $client = null;
        try {
            $client = $this->connectClient($router);
            $users = [];
            foreach ($client->execute('/ip/hotspot/user/print') as $row) {
                if (! empty($row['name'])) {
                    $users[$row['name']] = $row;
                }
            }

            return $users;
        } finally {
            $client?->close();
        }
    }

    public function removeHotspotUser(Router $router, string $username): array
    {
        if ($this->driver === 'mock') {
            return ['ok' => true, 'message' => 'Removed (mock).'];
        }

        $client = null;
        try {
            $client = $this->connectClient($router);
            $existing = $client->execute('/ip/hotspot/user/print', [], ['?name=' . $username]);
            if (! empty($existing[0]['.id'])) {
                $client->execute('/ip/hotspot/user/remove', ['.id' => $existing[0]['.id']]);
            }
            $this->logEvent($router, 'USER_REMOVED', 'INFO', "Removed orphan hotspot user {$username}.");

            return ['ok' => true, 'message' => "Removed {$username}."];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        } finally {
            $client?->close();
        }
    }

    /**
     * Read WAN-facing interface byte counters (for live throughput calculation).
     *
     * @return array{rx: int, tx: int, name: string}|null
     */
    public function getWanCounters(Router $router): ?array
    {
        if ($this->driver === 'mock') {
            return ['rx' => random_int(1_000_000, 9_000_000), 'tx' => random_int(500_000, 2_000_000), 'name' => 'ether1'];
        }

        $client = null;
        try {
            $client = $this->connectClient($router);
            $rows = $client->execute('/interface/print', [], ['?name=ether1']);
            $r = $rows[0] ?? null;

            return $r ? ['rx' => (int) ($r['rx-byte'] ?? 0), 'tx' => (int) ($r['tx-byte'] ?? 0), 'name' => 'ether1'] : null;
        } catch (\Throwable $e) {
            return null;
        } finally {
            $client?->close();
        }
    }

    /**
     * Fetch CPU, RAM, uptime, board info AND WAN counters over ONE fast connection (1.2s timeout).
     *
     * @return array{ok: bool, cpu_load?: int, free_memory_pct?: int, uptime?: string, version?: string, board?: string, wan_rx?: int, wan_tx?: int}
     */
    public function getLiveSnapshot(Router $router): array
    {
        if ($this->driver === 'mock') {
            return [
                'ok' => true,
                'cpu_load' => 4,
                'free_memory_pct' => 78,
                'uptime' => 'simulated',
                'version' => $router->routeros_version ?? '7.x',
                'board' => $router->model ?? 'hAP ax3',
                'wan_rx' => random_int(1_000_000, 9_000_000),
                'wan_tx' => random_int(500_000, 2_000_000),
            ];
        }

        $client = null;
        try {
            $credential = $router->credential;
            if (! $credential) {
                return ['ok' => false];
            }
            $port = $router->use_tls ? $router->api_tls_port : $router->api_port;
            $client = new RouterOsClient($router->management_host, (int) $port, (bool) $router->use_tls, 1);
            $client->connect($credential->username, (string) $credential->encrypted_secret);

            $resRows = $client->execute('/system/resource/print');
            $wanRows = $client->execute('/interface/print', [], ['?name=ether1']);

            $r = $resRows[0] ?? [];
            $w = $wanRows[0] ?? [];
            $totalMem = max(1, (int) ($r['total-memory'] ?? 1));
            $freeMem = (int) ($r['free-memory'] ?? 0);

            return [
                'ok' => true,
                'cpu_load' => (int) ($r['cpu-load'] ?? 0),
                'free_memory_pct' => (int) round(($freeMem / $totalMem) * 100),
                'uptime' => (string) ($r['uptime'] ?? '—'),
                'version' => (string) ($r['version'] ?? $router->routeros_version),
                'board' => (string) ($r['board-name'] ?? $router->model),
                'wan_rx' => (int) ($w['rx-byte'] ?? 0),
                'wan_tx' => (int) ($w['tx-byte'] ?? 0),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false];
        } finally {
            $client?->close();
        }
    }

    /**
     * Fetch live CPU, memory, uptime and board info from the router.
     *
     * @return array{ok: bool, cpu_load?: int, free_memory_pct?: int, uptime?: string, version?: string, board?: string}
     */
    public function getRouterResources(Router $router): array
    {
        if ($this->driver === 'mock') {
            return [
                'ok' => true,
                'cpu_load' => 4,
                'free_memory_pct' => 78,
                'uptime' => 'simulated',
                'version' => $router->routeros_version ?? '7.x',
                'board' => $router->model ?? 'hAP ax3',
            ];
        }

        $client = null;
        try {
            $client = $this->connectClient($router);
            $rows = $client->execute('/system/resource/print');
            $r = $rows[0] ?? [];
            $totalMem = max(1, (int) ($r['total-memory'] ?? 1));
            $freeMem = (int) ($r['free-memory'] ?? 0);

            return [
                'ok' => true,
                'cpu_load' => (int) ($r['cpu-load'] ?? 0),
                'free_memory_pct' => (int) round(($freeMem / $totalMem) * 100),
                'uptime' => (string) ($r['uptime'] ?? '—'),
                'version' => (string) ($r['version'] ?? $router->routeros_version),
                'board' => (string) ($r['board-name'] ?? $router->model),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false];
        } finally {
            $client?->close();
        }
    }

    /**
     * Ensure a RouterOS Hotspot user profile exists (create or update rate-limit & shared-users).
     */
    public function syncUserProfile(Router $router, string $profileName, string $rateLimit, int $sharedUsers = 1): array
    {
        if ($this->driver === 'mock') {
            return ['ok' => true, 'message' => "Profile {$profileName} synced (mock)."];
        }

        $client = null;
        try {
            $client = $this->connectClient($router);
            $existing = $client->execute('/ip/hotspot/user/profile/print', [], ['?name=' . $profileName]);
            $params = [
                'name' => $profileName,
                'rate-limit' => $rateLimit,
                'shared-users' => (string) max(1, $sharedUsers),
                'add-mac-cookie' => 'yes',
                'mac-cookie-timeout' => '30d',
            ];
            if (! empty($existing[0]['.id'])) {
                $params['.id'] = $existing[0]['.id'];
                $client->execute('/ip/hotspot/user/profile/set', $params);
            } else {
                $client->execute('/ip/hotspot/user/profile/add', $params);
            }
            $this->logEvent($router, 'PROFILE_SYNCED', 'INFO', "Synced RouterOS profile {$profileName} ({$rateLimit}, shared: {$sharedUsers}).");

            return ['ok' => true, 'message' => "Profile {$profileName} synced."];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        } finally {
            $client?->close();
        }
    }

    /**
     * Bulk-remove hotspot users, active sessions, and saved login cookies in a single RouterOS API connection.
     *
     * @param  list<string>  $usernames
     * @return array{ok: bool, removed_users: int, removed_sessions: int, removed_cookies: int, message: string}
     */
    public function purgeHotspotUsers(Router $router, array $usernames): array
    {
        if (empty($usernames)) {
            return ['ok' => true, 'removed_users' => 0, 'removed_sessions' => 0, 'removed_cookies' => 0, 'message' => 'No users to purge.'];
        }

        if ($this->driver === 'mock') {
            $count = count($usernames);
            $this->logEvent($router, 'USERS_PURGED', 'INFO', "Purged {$count} hotspot user(s) via mock driver.");

            return ['ok' => true, 'removed_users' => $count, 'removed_sessions' => 0, 'removed_cookies' => 0, 'message' => "Purged {$count} user(s) in mock mode."];
        }

        $targetSet = array_fill_keys(array_map('strtoupper', $usernames), true);
        $removedUsers = 0;
        $removedSessions = 0;
        $removedCookies = 0;
        $client = null;

        try {
            $client = $this->connectClient($router);

            foreach ($client->execute('/ip/hotspot/active/print') as $row) {
                $u = strtoupper((string) ($row['user'] ?? ''));
                if ($u !== '' && isset($targetSet[$u]) && ! empty($row['.id'])) {
                    $client->execute('/ip/hotspot/active/remove', ['.id' => $row['.id']]);
                    $removedSessions++;
                }
            }

            try {
                foreach ($client->execute('/ip/hotspot/cookie/print') as $row) {
                    $u = strtoupper((string) ($row['user'] ?? ''));
                    if ($u !== '' && isset($targetSet[$u]) && ! empty($row['.id'])) {
                        $client->execute('/ip/hotspot/cookie/remove', ['.id' => $row['.id']]);
                        $removedCookies++;
                    }
                }
            } catch (\Throwable) {
                // Non-fatal if router has no cookies
            }

            foreach ($client->execute('/ip/hotspot/user/print') as $row) {
                $u = strtoupper((string) ($row['name'] ?? ''));
                if ($u !== '' && isset($targetSet[$u]) && ! empty($row['.id'])) {
                    $client->execute('/ip/hotspot/user/remove', ['.id' => $row['.id']]);
                    $removedUsers++;
                }
            }

            $this->logEvent($router, 'USERS_PURGED', 'INFO', "Purged {$removedUsers} user(s), {$removedSessions} session(s), {$removedCookies} cookie(s) from router.");

            return [
                'ok' => true,
                'removed_users' => $removedUsers,
                'removed_sessions' => $removedSessions,
                'removed_cookies' => $removedCookies,
                'message' => "Purged {$removedUsers} user(s) from router.",
            ];
        } catch (\Throwable $e) {
            $this->logEvent($router, 'PURGE_FAILED', 'ERROR', "Failed purging hotspot users: {$e->getMessage()}");

            return [
                'ok' => false,
                'removed_users' => $removedUsers,
                'removed_sessions' => $removedSessions,
                'removed_cookies' => $removedCookies,
                'message' => $e->getMessage(),
            ];
        } finally {
            $client?->close();
        }
    }

    private function removeHotspotCookies(RouterOsClient $client, string $username): void
    {
        try {
            $cookies = $client->execute('/ip/hotspot/cookie/print', [], ['?user=' . $username]);
            foreach ($cookies as $cookie) {
                if (! empty($cookie['.id'])) {
                    $client->execute('/ip/hotspot/cookie/remove', ['.id' => $cookie['.id']]);
                }
            }
        } catch (\Throwable) {
            // Non-fatal if no cookies exist
        }
    }

    private function connectClient(Router $router): RouterOsClient
    {
        $credential = $router->credential;
        if (! $credential) {
            throw new \RuntimeException('No encrypted router credentials configured for this router.');
        }

        $port = $router->use_tls ? $router->api_tls_port : $router->api_port;
        $client = new RouterOsClient($router->management_host, (int) $port, (bool) $router->use_tls, 5);
        $client->connect($credential->username, (string) $credential->encrypted_secret);

        return $client;
    }

    private function logEvent(Router $router, string $type, string $severity, string $message, ?array $metadata = null): void
    {
        RouterEvent::create([
            'router_id' => $router->id,
            'event_type' => $type,
            'severity' => $severity,
            'message' => $message,
            'metadata_json' => $metadata,
            'occurred_at' => now('UTC'),
        ]);
    }
}
