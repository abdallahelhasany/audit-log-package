<?php

namespace App\Models;

use Abdallah\AuditLog\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use Auditable;

    public const STATUSES = ['draft', 'active', 'archived'];

    protected $fillable = ['name', 'sku', 'price', 'stock', 'status', 'notes'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'stock' => 'integer'];
    }
}
