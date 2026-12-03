<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Chain;

final class VerificationResult
{
    public const CONTENT_ALTERED = 'content_altered';
    public const LINK_BROKEN = 'link_broken';
    public const HEAD_MISMATCH = 'head_mismatch';
    public const EXPECTED_HEAD_MISMATCH = 'expected_head_mismatch';

    public function __construct(
        public readonly bool $valid,
        public readonly int $checked,
        public readonly ?string $head,
        public readonly ?int $brokenEntryId = null,
        public readonly ?string $breakType = null,
        public readonly ?string $message = null,
    ) {
    }

    public static function ok(int $checked, ?string $head): self
    {
        return new self(true, $checked, $head);
    }

    public static function broken(int $checked, ?string $head, ?int $entryId, string $type, string $message): self
    {
        return new self(false, $checked, $head, $entryId, $type, $message);
    }
}
