# Audit Log for Laravel

A small, tamper-evident audit log for Eloquent models. It records **who changed what and when**, keeps the **old and new value of every field**, and seals each entry in a **hash chain** so that editing or deleting a row can be detected with one command.

- Add one trait to a model. Created, updated, deleted, soft-deleted, restored and force-deleted events are recorded automatically.
- Per-field old and new values. Include, exclude and redact lists per model or globally.
- The actor is a snapshot: user id, name, IP address and user agent. Console commands, queued jobs and imports are attributed too.
- Every entry stores an HMAC of its own content plus the hash of the previous entry. `php artisan audit:verify` walks the chain and reports the first break.
- Morph-safe table: string ids (integers, UUIDs, ULIDs) and morph maps work.
- Laravel 11 and 12, PHP 8.2+.

## Installation

```bash
composer require abdallah/audit-log
php artisan migrate
```

The service provider is discovered automatically. The migrations load from the package. To own them instead, publish them and set `load_migrations` to `false`:

```bash
php artisan vendor:publish --tag=audit-log-migrations
php artisan vendor:publish --tag=audit-log-config
```

Set a signing key in `.env` (see [Tamper evidence](#tamper-evidence)). If you leave it out, the application key is used.

```dotenv
AUDIT_LOG_HASH_KEY=put-a-long-random-string-here
```

## Auditing a model

```php
use Abdallah\AuditLog\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use Auditable;

    protected $fillable = ['number', 'total', 'status', 'password'];

    // Optional. All three are protected arrays on the model.
    protected array $auditInclude = [];            // only these attributes. Empty means all.
    protected array $auditExclude = ['internal_note'];
    protected array $auditRedact  = ['total'];     // the change is recorded, the values are hidden
    protected array $auditEvents  = [];            // narrow the configured events. Empty means all.

    // Optional. Extra context stored with each entry.
    public function auditMeta(string $event): array
    {
        return ['tenant' => $this->tenant_id];
    }
}
```

```php
$invoice = Invoice::create(['number' => 'INV-1', 'total' => 100]);
$invoice->update(['total' => 120, 'status' => 'paid']);
$invoice->delete();
```

An update that changes nothing, or only excluded attributes such as `updated_at`, writes no entry. `password`, `remember_token`, `api_token` and `secret` are redacted everywhere by default (see `config/audit-log.php`).

Events: `created`, `updated`, `deleted`, `restored`, `force_deleted`. With `SoftDeletes`, a soft delete records `deleted` and a restore records `restored`.

## Reading the history

```php
$invoice->auditHistory();        // oldest first
$invoice->auditHistory(true);    // newest first
$invoice->audits;                // the morphMany relation
```

```php
use Abdallah\AuditLog\Facades\AuditLog;

AuditLog::historyFor($invoice);                       // also works after the record was deleted
AuditLog::query()->byActor('user', 42)->get();
AuditLog::query()->ofEvent('deleted', 'force_deleted')->get();
AuditLog::query()->between(now()->subDay())->get();
AuditLog::query()->forModel($invoice)->latest('id')->get();
```

Every entry compares its fields for you:

```php
foreach ($entry->changes() as $change) {
    // $change->field, $change->old, $change->new, $change->hadOld, $change->hasNew
}

$entry->event;               // updated
$entry->actor_name;          // Mariam Hassan
$entry->actor_id;            // "42"
$entry->ip_address;          // 203.0.113.10
$entry->occurredAt();        // CarbonImmutable (UTC)
$entry->auditable;           // the record, or null if it was deleted
```

## Who did it

The default resolver picks, in this order:

1. An explicit actor set with `AuditLog::as()`.
2. The authenticated user (id, a name snapshot, IP address and user agent).
3. The console command that is running, for example `artisan db:seed`.
4. A guest request, with its IP address.

Queued jobs are picked up automatically: changes made inside a job are attributed to the job class.

```php
use Abdallah\AuditLog\Actor\Actor;

AuditLog::as('nightly-import', function () {
    Product::query()->each(fn ($p) => $p->update(['stock' => 0]));
});

AuditLog::as(Actor::fromUser($user, ip: '203.0.113.10', userAgent: 'Import/1.0'), fn () => /* ... */);
```

The name is copied when the entry is written. Renaming or deleting the user later does not rewrite history.

To change the rules, implement `Abdallah\AuditLog\Contracts\ActorResolver` and set it in `config/audit-log.php`:

```php
'actor_resolver' => App\Audit\TenantActorResolver::class,
```

## Pausing and turning off

```php
AuditLog::withoutAuditing(fn () => Invoice::factory()->count(500)->create());
```

Or set `AUDIT_LOG_ENABLED=false`. Mass updates and deletes made through the query builder (`Invoice::where(...)->update(...)`) never fire model events, so they are not recorded. Use model instances where the history matters.

## Tamper evidence

Each entry stores `hash` and `prev_hash`. The hash is an HMAC-SHA256 over the entry content (event, record, old and new values, actor, IP, user agent, meta, timestamp) and the previous hash.

```bash
php artisan audit:verify
```

```
Audit chain verification
  entries checked  6
  chain head       3f1c...e9a0
  result           OK, every entry matches its hash and its predecessor
```

If a row was edited, deleted or inserted, the command stops at the first break and exits with code 1:

```
  result           BROKEN at entry #3 (content_altered)
  Entry #3 was modified after it was written: its stored hash no longer matches its content.
```

What is detected:

| Attack | Reported as |
| --- | --- |
| A value, actor or timestamp edited in place | `content_altered` at that entry |
| A row removed from the middle or the start | `link_broken` at the entry after the gap |
| A forged row inserted | `content_altered` (the attacker has no key) |
| The newest entries removed | `head_mismatch` (see the head row below) |

How it works, and where it stops:

- Writes are serialised through a single row in `audit_log_heads` that stores the newest hash, so two concurrent requests cannot extend the chain from the same entry. The audit entry is written in the same transaction as the model change and rolls back with it.
- The hash is keyed. Someone with only database access cannot recompute the chain after editing a row. Someone who also has `AUDIT_LOG_HASH_KEY` (or `APP_KEY`) can. Keep the key out of the database server's reach. Changing the key makes old entries fail verification.
- The head row lives in the same database. An attacker who can edit the entries and the head row, and has the key, can rewrite the log. To close that gap, store the head somewhere they cannot reach and check against it:

```php
$head = AuditLog::head();   // store this off-site: a ticket, an email, a write-once bucket
```

```bash
php artisan audit:verify --expect-head=3f1c...e9a0
```

- `AuditEntry` refuses `update()` and `delete()` through Eloquent. A raw SQL statement can still change the table. That is exactly what `audit:verify` is for. For stronger guarantees, give the application's database user INSERT and SELECT only on the audit table.

Run `audit:verify` on a schedule:

```php
Schedule::command('audit:verify')->daily()->onFailure(fn () => /* notify */);
```

## Configuration

`config/audit-log.php` documents every option: connection, table names, recorded events, global exclude and redact lists, signing key, actor resolver, name attributes, request capture and the master switch.

## Testing

```bash
composer install
vendor/bin/phpunit
```

The suite uses Orchestra Testbench with an in-memory SQLite database. It covers capture, include/exclude/redact, soft deletes, UUID keys and morph maps, actors for HTTP, console and jobs, chain linking, each kind of tampering, the verify command and the query API.

## License

MIT. Built by Abdallah Elhasany | عبدالله الحسني.
