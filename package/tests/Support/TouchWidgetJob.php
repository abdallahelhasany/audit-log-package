<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Tests\Support;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class TouchWidgetJob implements ShouldQueue
{
    use Dispatchable;

    public function __construct(private readonly string $name)
    {
    }

    public function handle(): void
    {
        Widget::create(['name' => $this->name, 'price' => 1]);
    }
}
