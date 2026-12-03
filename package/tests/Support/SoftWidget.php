<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Tests\Support;

use Abdallah\AuditLog\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SoftWidget extends Model
{
    use Auditable;
    use SoftDeletes;

    protected $table = 'widgets';

    protected $guarded = [];
}
