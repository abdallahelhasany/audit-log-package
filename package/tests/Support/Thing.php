<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Tests\Support;

use Abdallah\AuditLog\Concerns\Auditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Thing extends Model
{
    use Auditable;
    use HasUuids;

    protected $table = 'things';

    protected $guarded = [];
}
