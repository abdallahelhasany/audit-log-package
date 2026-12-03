<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Support;

use LogicException;

final class ImmutableAuditEntry extends LogicException
{
    public static function forAction(string $action): self
    {
        return new self(sprintf('Audit entries are append-only: cannot %s an entry.', $action));
    }
}
