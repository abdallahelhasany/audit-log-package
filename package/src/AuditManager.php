<?php

declare(strict_types=1);

namespace Abdallah\AuditLog;

use Abdallah\AuditLog\Actor\Actor;
use Abdallah\AuditLog\Actor\ActorContext;
use Abdallah\AuditLog\Chain\ChainVerifier;
use Abdallah\AuditLog\Chain\VerificationResult;
use Abdallah\AuditLog\Models\AuditEntry;
use Abdallah\AuditLog\Models\AuditHead;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** The public API of the package. Reach it through the AuditLog facade. */
final class AuditManager
{
    private int $suspended = 0;

    public function __construct(
        private readonly ActorContext $context,
        private readonly ChainVerifier $verifier,
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->suspended === 0 && (bool) config('audit-log.enabled', true);
    }

    /**
     * Run a callback without recording anything.
     *
     * @template T
     * @param Closure():T $callback
     * @return T
     */
    public function withoutAuditing(Closure $callback): mixed
    {
        $this->suspended++;

        try {
            return $callback();
        } finally {
            $this->suspended--;
        }
    }

    /**
     * Attribute every change made inside the callback to an explicit actor.
     * Pass a string to use a named system actor.
     *
     * @template T
     * @param Closure():T $callback
     * @return T
     */
    public function as(Actor|string $actor, Closure $callback): mixed
    {
        return $this->context->run(is_string($actor) ? Actor::system($actor) : $actor, $callback);
    }

    /** @return Collection<int, AuditEntry> */
    public function historyFor(Model $model, bool $newestFirst = false): Collection
    {
        $query = AuditEntry::query()->forModel($model);

        return ($newestFirst ? $query->orderByDesc('id') : $query->orderBy('id'))->get();
    }

    /** @return Builder<AuditEntry> */
    public function query(): Builder
    {
        return AuditEntry::query();
    }

    /** The hash of the newest entry, to be stored somewhere outside the database. */
    public function head(): ?string
    {
        return AuditHead::query()->find(AuditHead::ROW_ID)?->hash;
    }

    public function verify(?string $expectedHead = null): VerificationResult
    {
        return $this->verifier->verify($expectedHead);
    }
}
