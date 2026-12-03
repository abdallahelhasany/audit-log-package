<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Models;

use Abdallah\AuditLog\Support\FieldChange;
use Abdallah\AuditLog\Support\ImmutableAuditEntry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property string $event
 * @property string $auditable_type
 * @property string $auditable_id
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property string $actor_kind
 * @property string|null $actor_type
 * @property string|null $actor_id
 * @property string|null $actor_name
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property array<string, mixed>|null $meta
 * @property string|null $prev_hash
 * @property string $hash
 */
class AuditEntry extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'meta' => 'array',
    ];

    public function getConnectionName(): ?string
    {
        return config('audit-log.connection');
    }

    public function getTable(): string
    {
        return (string) config('audit-log.table', 'audit_logs');
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw ImmutableAuditEntry::forAction('update');
        });

        static::deleting(function (): never {
            throw ImmutableAuditEntry::forAction('delete');
        });
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo('auditable');
    }

    public function occurredAt(): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $this->getRawOriginal('created_at'), 'UTC');
    }

    /**
     * Field by field comparison of the old and the new value.
     *
     * @return Collection<int, FieldChange>
     */
    public function changes(): Collection
    {
        $old = $this->old_values ?? [];
        $new = $this->new_values ?? [];
        $fields = array_unique([...array_keys($old), ...array_keys($new)]);
        sort($fields);

        return collect($fields)->map(fn (string $field) => new FieldChange(
            $field,
            $old[$field] ?? null,
            $new[$field] ?? null,
            array_key_exists($field, $old),
            array_key_exists($field, $new),
        ))->values();
    }

    public function scopeForModel(Builder $query, Model $model): Builder
    {
        return $query
            ->where('auditable_type', $model->getMorphClass())
            ->where('auditable_id', (string) $model->getKey());
    }

    public function scopeByActor(Builder $query, string $kind, string|int|null $id = null): Builder
    {
        $query->where('actor_kind', $kind);

        return $id === null ? $query : $query->where('actor_id', (string) $id);
    }

    public function scopeOfEvent(Builder $query, string ...$events): Builder
    {
        return $query->whereIn('event', $events);
    }

    public function scopeBetween(Builder $query, \DateTimeInterface $from, ?\DateTimeInterface $to = null): Builder
    {
        $query->where('created_at', '>=', CarbonImmutable::instance($from)->utc()->format('Y-m-d H:i:s.u'));

        return $to === null
            ? $query
            : $query->where('created_at', '<=', CarbonImmutable::instance($to)->utc()->format('Y-m-d H:i:s.u'));
    }
}
