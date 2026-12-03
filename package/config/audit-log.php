<?php

declare(strict_types=1);

return [

    /*
    | Database connection used for the audit tables. Null uses the default one.
    */
    'connection' => env('AUDIT_LOG_CONNECTION'),

    /*
    | Table names. The head table holds a single row with the hash of the newest
    | entry. It serialises writers and lets the verifier notice a truncated tail.
    */
    'table' => 'audit_logs',
    'head_table' => 'audit_log_heads',

    /*
    | Let the package load its own migrations. Set to false if you publish them
    | with `php artisan vendor:publish --tag=audit-log-migrations`.
    */
    'load_migrations' => true,

    /*
    | Events that are recorded. Models can narrow this with an $auditEvents property.
    | Possible values: created, updated, deleted, force_deleted, restored.
    */
    'events' => ['created', 'updated', 'deleted', 'force_deleted', 'restored'],

    /*
    | Attributes that are never recorded, on every audited model.
    | Models add their own with an $auditExclude property.
    */
    'exclude' => ['updated_at', 'created_at'],

    /*
    | Attributes that are recorded as a change but whose values are replaced by
    | the redaction marker. Models add their own with an $auditRedact property.
    */
    'redact' => ['password', 'remember_token', 'api_token', 'secret'],
    'redaction_marker' => '[redacted]',

    /*
    | Key used to sign each entry hash (HMAC-SHA256). Without a secret key anyone
    | with write access to the database could recompute the whole chain.
    | Defaults to the application key. Keep it stable: changing it makes old
    | entries fail verification.
    */
    'hash_key' => env('AUDIT_LOG_HASH_KEY'),

    /*
    | Resolves who performed an action. Must implement
    | Abdallah\AuditLog\Contracts\ActorResolver.
    */
    'actor_resolver' => Abdallah\AuditLog\Actor\DefaultActorResolver::class,

    /*
    | Attributes tried in order to take a name snapshot from the authenticated user.
    */
    'user_name_attributes' => ['name', 'full_name', 'username', 'email'],

    /*
    | Record the IP address and user agent of the HTTP request.
    */
    'capture_request' => true,

    /*
    | Master switch. Useful to turn auditing off in a seeder or a test run.
    */
    'enabled' => env('AUDIT_LOG_ENABLED', true),
];
