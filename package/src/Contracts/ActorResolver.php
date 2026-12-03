<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Contracts;

use Abdallah\AuditLog\Actor\Actor;

interface ActorResolver
{
    /** Describe who is performing the change that is about to be recorded. */
    public function resolve(): Actor;
}
