<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Actor;

use Closure;

/**
 * A stack of explicit actors. The newest entry wins over the authenticated
 * user, which is how console commands, jobs and imports attribute their work.
 */
final class ActorContext
{
    /** @var list<Actor> */
    private array $stack = [];

    public function push(Actor $actor): void
    {
        $this->stack[] = $actor;
    }

    public function pop(): void
    {
        array_pop($this->stack);
    }

    public function current(): ?Actor
    {
        return $this->stack === [] ? null : $this->stack[array_key_last($this->stack)];
    }

    /**
     * @template T
     * @param Closure():T $callback
     * @return T
     */
    public function run(Actor $actor, Closure $callback): mixed
    {
        $this->push($actor);

        try {
            return $callback();
        } finally {
            $this->pop();
        }
    }
}
