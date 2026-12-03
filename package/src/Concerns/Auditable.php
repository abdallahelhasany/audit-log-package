<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Concerns;

use Abdallah\AuditLog\Models\AuditEntry;
use Abdallah\AuditLog\Recorder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;

/**
 * Add to an Eloquent model to record created, updated and deleted events.
 *
 * Optional properties on the model:
 *   protected array $auditInclude = [];   only these attributes (empty means all)
 *   protected array $auditExclude = [];   never record these
 *   protected array $auditRedact  = [];   record the change, hide the values
 *   protected array $auditEvents  = [];   narrow the configured events
 * Optional method: auditMeta(string $event): array, extra context stored with the entry.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(static fn ($model) => app(Recorder::class)->created($model));
        static::updated(static fn ($model) => app(Recorder::class)->updated($model));
        static::deleted(static fn ($model) => app(Recorder::class)->deleted($model));
    }

    /** @return MorphMany<AuditEntry, $this> */
    public function audits(): MorphMany
    {
        return $this->morphMany(AuditEntry::class, 'auditable')->orderBy('id');
    }

    /** @return Collection<int, AuditEntry> */
    public function auditHistory(bool $newestFirst = false): Collection
    {
        $query = $this->audits()->reorder();

        return ($newestFirst ? $query->orderByDesc('id') : $query->orderBy('id'))->get();
    }
}
