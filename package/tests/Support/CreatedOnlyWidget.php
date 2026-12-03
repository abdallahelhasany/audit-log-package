<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Tests\Support;

use Abdallah\AuditLog\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class CreatedOnlyWidget extends Model
{
    use Auditable;

    protected $table = 'widgets';

    protected $guarded = [];

    protected array $auditEvents = ['created'];
}
