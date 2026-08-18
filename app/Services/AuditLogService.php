<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class AuditLogService
{
    public function log(
        ?User $actor,
        AuditAction|string $action,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        array $metadata = [],
    ): AuditLog {
        $actionValue = $action instanceof BackedEnum ? $action->value : $action;

        if (app()->bound('request') && request()->hasSession()) {
            $metadata = array_merge($metadata, array_filter([
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]));
        }

        return AuditLog::create([
            'actor_id' => $actor?->id,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),
            'action' => $actionValue,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'metadata' => Arr::where($metadata, static fn ($value) => $value !== null),
        ]);
    }
}
