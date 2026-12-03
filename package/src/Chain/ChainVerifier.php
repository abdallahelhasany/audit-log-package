<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Chain;

use Abdallah\AuditLog\Models\AuditEntry;
use Abdallah\AuditLog\Models\AuditHead;

/** Walks the whole chain in order and stops at the first entry that does not hold. */
final class ChainVerifier
{
    public function __construct(private readonly ChainHasher $hasher)
    {
    }

    /**
     * @param string|null $expectedHead a head hash recorded somewhere the database owner cannot edit
     */
    public function verify(?string $expectedHead = null): VerificationResult
    {
        $previousHash = null;
        $previousId = null;
        $checked = 0;

        foreach (AuditEntry::query()->lazyById(500) as $entry) {
            $checked++;

            if (($entry->prev_hash ?? null) !== $previousHash) {
                return VerificationResult::broken(
                    $checked,
                    $previousHash,
                    $entry->id,
                    VerificationResult::LINK_BROKEN,
                    $previousId === null
                        ? sprintf('Entry #%d should be the first one but points to an earlier entry. Rows before it were removed.', $entry->id)
                        : sprintf('Entry #%d does not follow entry #%d. Rows between them were removed, inserted or reordered.', $entry->id, $previousId),
                );
            }

            if (! hash_equals($this->hasher->hashEntry($entry), (string) $entry->hash)) {
                return VerificationResult::broken(
                    $checked,
                    $previousHash,
                    $entry->id,
                    VerificationResult::CONTENT_ALTERED,
                    sprintf('Entry #%d was modified after it was written: its stored hash no longer matches its content.', $entry->id),
                );
            }

            $previousHash = $entry->hash;
            $previousId = $entry->id;
        }

        $head = AuditHead::query()->find(AuditHead::ROW_ID);
        $recordedHead = $head?->hash;

        if ($recordedHead !== $previousHash) {
            return VerificationResult::broken(
                $checked,
                $previousHash,
                $previousId,
                VerificationResult::HEAD_MISMATCH,
                $previousId === null
                    ? 'The log is empty but the chain head says entries were written. Every entry was deleted.'
                    : sprintf('The newest entry is #%d but the chain head points elsewhere. Entries at the end were removed.', $previousId),
            );
        }

        if ($expectedHead !== null && $expectedHead !== '' && ! hash_equals($expectedHead, (string) $previousHash)) {
            return VerificationResult::broken(
                $checked,
                $previousHash,
                $previousId,
                VerificationResult::EXPECTED_HEAD_MISMATCH,
                'The chain is internally consistent but its head differs from the expected head you supplied. The log was rewritten or cut back.',
            );
        }

        return VerificationResult::ok($checked, $previousHash);
    }
}
