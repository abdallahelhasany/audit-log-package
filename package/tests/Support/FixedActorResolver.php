<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Tests\Support;

use Abdallah\AuditLog\Actor\Actor;
use Abdallah\AuditLog\Contracts\ActorResolver;

class FixedActorResolver implements ActorResolver
{
    public function resolve(): Actor
    {
        return Actor::system('fixed-resolver');
    }
}
