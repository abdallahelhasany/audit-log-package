<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Support;

/** One attribute and what it was before and after. */
final class FieldChange
{
    public function __construct(
        public readonly string $field,
        public readonly mixed $old,
        public readonly mixed $new,
        public readonly bool $hadOld,
        public readonly bool $hasNew,
    ) {
    }
}
