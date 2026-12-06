<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditService
{
    public function record(?User $actor, string $action, ?Model $resource = null, string $result = 'success', array $metadata = []): AuditLog
    {
        $request = app()->bound('request') ? request() : null;

        return AuditLog::create([
            'user_id' => $actor?->id,
            'auditable_type' => $resource?->getMorphClass(),
            'auditable_id' => $resource?->getKey(),
            'action' => substr($action, 0, 64),
            'result' => substr($result, 0, 24),
            'metadata' => $this->safeMetadata($metadata),
            'ip_address' => $request?->ip(),
            'user_agent' => substr((string) $request?->userAgent(), 0, 500),
            'created_at' => now(),
        ]);
    }

    private function safeMetadata(array $metadata): array
    {
        $safe = [];
        foreach ($metadata as $key => $value) {
            if (preg_match('/password|secret|token|proof|credential|account|reference|email|phone|address|filename|file_path|reason|notes/i', (string) $key)) {
                continue;
            }
            if (is_array($value)) {
                $safe[$key] = $this->safeMetadata($value);
            } elseif (is_bool($value) || is_int($value) || is_float($value) || $value === null) {
                $safe[$key] = $value;
            } elseif (is_string($value)) {
                $safe[$key] = substr($value, 0, 500);
            }
        }
        return $safe;
    }
}