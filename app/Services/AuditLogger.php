<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    /** Keys whose values must always be redacted in audit logs. */
    private const REDACT_KEYS = [
        'password', 'secret', 'secret_ciphertext', 'secret_hash',
        'encrypted_secret', 'token', 'api_key', 'authorization',
        'two_factor_secret', 'paystack_secret',
    ];

    public static function log(
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        ?array $before = null,
        ?array $after = null,
        ?int $actorUserId = null,
        ?string $ipAddress = null,
    ): AuditLog {
        return AuditLog::create([
            'actor_user_id' => $actorUserId ?? Auth::id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before_json' => $before ? self::redact($before) : null,
            'after_json' => $after ? self::redact($after) : null,
            'ip_address' => $ipAddress ?? request()?->ip(),
            'created_at' => now('UTC'),
        ]);
    }

    private static function redact(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::REDACT_KEYS, true)) {
                $clean[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $clean[$key] = self::redact($value);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
