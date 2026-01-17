<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogService
{
    public function log(?User $actor, string $action, ?string $resourceType = null, ?int $resourceId = null, array $metadata = []): void
    {
        AuditLog::create([
            'actor_user_id' => $actor?->id,
            'action' => $action,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'metadata_json' => $metadata === [] ? null : $metadata,
        ]);
    }
}
