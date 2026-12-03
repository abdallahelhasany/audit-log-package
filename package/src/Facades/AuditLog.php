<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Facades;

use Abdallah\AuditLog\AuditManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static bool isEnabled()
 * @method static mixed withoutAuditing(\Closure $callback)
 * @method static mixed as(\Abdallah\AuditLog\Actor\Actor|string $actor, \Closure $callback)
 * @method static \Illuminate\Support\Collection historyFor(\Illuminate\Database\Eloquent\Model $model, bool $newestFirst = false)
 * @method static \Illuminate\Database\Eloquent\Builder query()
 * @method static string|null head()
 * @method static \Abdallah\AuditLog\Chain\VerificationResult verify(?string $expectedHead = null)
 *
 * @see AuditManager
 */
final class AuditLog extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AuditManager::class;
    }
}
