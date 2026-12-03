<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Tests\Support;

use Illuminate\Console\Command;

class MakeWidgetCommand extends Command
{
    protected $signature = 'widgets:make';

    protected $description = 'Creates a widget from the console';

    public function handle(): int
    {
        Widget::create(['name' => 'From console']);

        return self::SUCCESS;
    }
}
