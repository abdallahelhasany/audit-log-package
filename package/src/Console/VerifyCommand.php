<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Console;

use Abdallah\AuditLog\AuditManager;
use Illuminate\Console\Command;

final class VerifyCommand extends Command
{
    protected $signature = 'audit:verify
        {--expect-head= : A head hash kept outside the database, to detect a rewritten or truncated log}
        {--json : Print the result as JSON}';

    protected $description = 'Walk the audit hash chain and report the first entry that does not hold';

    public function handle(AuditManager $audit): int
    {
        $expected = $this->option('expect-head');
        $result = $audit->verify(is_string($expected) && $expected !== '' ? $expected : null);

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'valid' => $result->valid,
                'checked' => $result->checked,
                'head' => $result->head,
                'broken_entry_id' => $result->brokenEntryId,
                'break_type' => $result->breakType,
                'message' => $result->message,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return $result->valid ? self::SUCCESS : self::FAILURE;
        }

        $this->line('Audit chain verification');
        $this->line(sprintf('  entries checked  %d', $result->checked));
        $this->line(sprintf('  chain head       %s', $result->head ?? '(empty)'));

        if ($result->valid) {
            $this->info('  result           OK, every entry matches its hash and its predecessor');

            return self::SUCCESS;
        }

        $this->error(sprintf('  result           BROKEN at entry #%s (%s)', $result->brokenEntryId ?? '?', $result->breakType));
        $this->line('  '.$result->message);

        return self::FAILURE;
    }
}
