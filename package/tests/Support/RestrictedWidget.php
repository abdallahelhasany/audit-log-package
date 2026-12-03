<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Tests\Support;

use Abdallah\AuditLog\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class RestrictedWidget extends Model
{
    use Auditable;

    protected $table = 'widgets';

    protected $guarded = [];

    protected array $auditInclude = ['name', 'price', 'password'];

    protected array $auditExclude = ['price'];

    protected array $auditRedact = ['name'];

    public function auditMeta(string $event): array
    {
        return ['source' => 'tests', 'event' => $event];
    }
}
