<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Models;

use Illuminate\Database\Eloquent\Model;

/** The single row that points at the newest entry of the chain. */
final class AuditHead extends Model
{
    public const ROW_ID = 1;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['entries' => 'integer'];

    public function getConnectionName(): ?string
    {
        return config('audit-log.connection');
    }

    public function getTable(): string
    {
        return (string) config('audit-log.head_table', 'audit_log_heads');
    }
}
