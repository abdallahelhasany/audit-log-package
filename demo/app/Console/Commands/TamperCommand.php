<?php

namespace App\Console\Commands;

use Abdallah\AuditLog\Models\AuditEntry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TamperCommand extends Command
{
    protected $signature = 'demo:tamper {entry? : id of the entry to alter, defaults to the middle one}';

    protected $description = 'Demo only: alter one audit row with raw SQL, the way an attacker with database access would';

    public function handle(): int
    {
        $count = AuditEntry::query()->count();
        if ($count === 0) {
            $this->error('The audit log is empty. Run php artisan migrate:fresh --seed first.');

            return self::FAILURE;
        }

        $id = $this->argument('entry')
            ?? AuditEntry::query()->where('event', 'updated')->orderBy('id')->skip(2)->value('id')
            ?? AuditEntry::query()->orderBy('id')->value('id');

        $entry = AuditEntry::query()->find($id);
        if ($entry === null) {
            $this->error("No entry #{$id}.");

            return self::FAILURE;
        }

        $new = $entry->new_values ?? [];
        $field = array_key_first($new) ?? 'name';
        $before = $new[$field] ?? null;
        $new[$field] = is_numeric($before) ? 1 : 'edited by someone with database access';

        DB::table(config('audit-log.table'))->where('id', $entry->id)->update(['new_values' => json_encode($new)]);

        $this->warn(sprintf('Entry #%d: raw SQL changed new_values.%s from %s to %s', $entry->id, $field, json_encode($before), json_encode($new[$field])));

        return self::SUCCESS;
    }
}
