<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AuditLogger
{
    /**
     * Mencatat aksi sensitif tanpa pernah menggagalkan aksi utamanya.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        string $action,
        ?string $subject = null,
        ?string $description = null,
        array $metadata = []
    ): void {
        try {
            if (! Schema::hasTable('tbl_audit_log')) {
                return;
            }

            $user = auth()->user();

            AuditLog::query()->create([
                'user_id' => $user?->getKey(),
                'username' => $user?->username,
                'action' => $action,
                'subject' => $subject,
                'description' => $description,
                'ip_address' => request()->ip(),
                'user_agent' => substr((string) request()->userAgent(), 0, 2000),
                'metadata' => $metadata,
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            Log::warning('Gagal menulis audit log.', [
                'action' => $action,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
