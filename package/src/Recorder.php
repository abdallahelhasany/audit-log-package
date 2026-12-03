<?php

declare(strict_types=1);

namespace Abdallah\AuditLog;

use Abdallah\AuditLog\Actor\Actor;
use Abdallah\AuditLog\Chain\ChainHasher;
use Abdallah\AuditLog\Contracts\ActorResolver;
use Abdallah\AuditLog\Models\AuditEntry;
use Abdallah\AuditLog\Models\AuditHead;
use Abdallah\AuditLog\Support\AttributeSelector;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Turns Eloquent model events into sealed, chained audit entries. */
final class Recorder
{
    public function __construct(
        private readonly AuditManager $manager,
        private readonly ActorResolver $actors,
        private readonly AttributeSelector $selector,
        private readonly ChainHasher $hasher,
    ) {
    }

    public function created(Model $model): void
    {
        $this->record('created', $model, null, $this->selector->select($model, $model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $changed = $model->getChanges();
        $original = [];
        foreach (array_keys($changed) as $field) {
            $original[$field] = $model->getRawOriginal($field);
        }

        $new = $this->selector->select($model, $changed);
        if ($new === []) {
            return;
        }
        $old = $this->selector->select($model, $original);

        $restored = $this->usesSoftDeletes($model)
            && array_key_exists('deleted_at', $new)
            && $new['deleted_at'] === null;

        $this->record($restored ? 'restored' : 'updated', $model, $old, $new);
    }

    public function deleted(Model $model): void
    {
        $forced = method_exists($model, 'isForceDeleting') && $model->isForceDeleting();
        $attributes = $model->getAttributes();

        if ($this->usesSoftDeletes($model) && ! $forced) {
            $deletedAt = $attributes['deleted_at'] ?? null;
            unset($attributes['deleted_at']);
            $this->record(
                'deleted',
                $model,
                $this->selector->select($model, $attributes),
                $this->selector->select($model, ['deleted_at' => $deletedAt]),
            );

            return;
        }

        $this->record($forced ? 'force_deleted' : 'deleted', $model, $this->selector->select($model, $attributes), null);
    }

    /**
     * @param array<string, mixed>|null $old
     * @param array<string, mixed>|null $new
     */
    private function record(string $event, Model $model, ?array $old, ?array $new): void
    {
        if (! $this->manager->isEnabled() || ! $this->isRecordedEvent($model, $event)) {
            return;
        }

        $actor = $this->actors->resolve();
        $meta = method_exists($model, 'auditMeta') ? $model->auditMeta($event) : [];

        $this->write($event, $model, $old, $new, $actor, is_array($meta) && $meta !== [] ? $meta : null);
    }

    /**
     * @param array<string, mixed>|null $old
     * @param array<string, mixed>|null $new
     * @param array<string, mixed>|null $meta
     */
    private function write(string $event, Model $model, ?array $old, ?array $new, Actor $actor, ?array $meta): void
    {
        $connection = (new AuditEntry())->getConnection();

        $connection->transaction(function () use ($event, $model, $old, $new, $actor, $meta): void {
            // One row serialises every writer, so two requests can never both
            // extend the chain from the same predecessor.
            AuditHead::query()->insertOrIgnore(['id' => AuditHead::ROW_ID, 'hash' => null, 'entries' => 0]);
            $head = AuditHead::query()->lockForUpdate()->findOrFail(AuditHead::ROW_ID);

            $entry = new AuditEntry();
            $entry->forceFill([
                'event' => $event,
                'auditable_type' => $model->getMorphClass(),
                'auditable_id' => (string) $model->getKey(),
                'old_values' => $this->normalise($old),
                'new_values' => $this->normalise($new),
                'actor_kind' => $actor->kind,
                'actor_type' => $actor->type,
                'actor_id' => $actor->id,
                'actor_name' => $actor->name,
                'ip_address' => $actor->ip,
                'user_agent' => $actor->userAgent,
                'meta' => $this->normalise($meta),
                'prev_hash' => $head->hash,
                'created_at' => CarbonImmutable::now('UTC')->format('Y-m-d H:i:s.u'),
            ]);
            $entry->hash = $this->hasher->hashEntry($entry);
            $entry->save();

            $head->forceFill(['hash' => $entry->hash, 'entries' => $head->entries + 1])->save();
        });
    }

    /**
     * Round trip through JSON so the hashed value is exactly what the
     * database hands back later.
     *
     * @param array<string, mixed>|null $values
     * @return array<string, mixed>|null
     */
    private function normalise(?array $values): ?array
    {
        if ($values === null || $values === []) {
            return null;
        }

        return json_decode(json_encode($values, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }

    private function isRecordedEvent(Model $model, string $event): bool
    {
        $allowed = (array) config('audit-log.events', []);
        if (property_exists($model, 'auditEvents')) {
            $modelEvents = (fn (): mixed => $this->auditEvents)->call($model);
            $allowed = array_intersect($allowed, (array) $modelEvents);
        }

        return in_array($event, $allowed, true);
    }

    private function usesSoftDeletes(Model $model): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($model), true);
    }
}
