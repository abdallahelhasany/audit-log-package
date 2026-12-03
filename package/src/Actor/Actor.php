<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Actor;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * An immutable snapshot of who did something. The name is copied at the time
 * of the change, so renaming or deleting the user later does not rewrite history.
 */
final class Actor
{
    public const USER = 'user';
    public const GUEST = 'guest';
    public const CONSOLE = 'console';
    public const JOB = 'job';
    public const SYSTEM = 'system';

    public function __construct(
        public readonly string $kind,
        public readonly ?string $name = null,
        public readonly ?string $type = null,
        public readonly ?string $id = null,
        public readonly ?string $ip = null,
        public readonly ?string $userAgent = null,
    ) {
    }

    /**
     * @param list<string> $nameAttributes attributes tried in order for the name snapshot
     */
    public static function fromUser(
        Authenticatable $user,
        ?string $ip = null,
        ?string $userAgent = null,
        array $nameAttributes = ['name', 'email'],
    ): self {
        $name = null;
        foreach ($nameAttributes as $attribute) {
            $value = $user->{$attribute} ?? null;
            if (is_scalar($value) && (string) $value !== '') {
                $name = (string) $value;
                break;
            }
        }

        $type = $user instanceof Model ? $user->getMorphClass() : $user::class;

        return new self(self::USER, $name, $type, (string) $user->getAuthIdentifier(), $ip, $userAgent);
    }

    public static function guest(?string $ip = null, ?string $userAgent = null): self
    {
        return new self(self::GUEST, 'Guest', null, null, $ip, $userAgent);
    }

    public static function console(string $command): self
    {
        return new self(self::CONSOLE, $command);
    }

    public static function job(string $jobName): self
    {
        return new self(self::JOB, $jobName);
    }

    /** A named non-human actor, for imports, sync tasks, webhooks and so on. */
    public static function system(string $label): self
    {
        return new self(self::SYSTEM, $label);
    }

    public function withRequest(?string $ip, ?string $userAgent): self
    {
        return new self($this->kind, $this->name, $this->type, $this->id, $ip, $userAgent);
    }

    /** A short human line such as "Mariam Hassan (user #2)". */
    public function label(): string
    {
        $name = $this->name ?? 'unknown';

        return match ($this->kind) {
            self::USER => $this->id !== null ? sprintf('%s (user #%s)', $name, $this->id) : $name,
            self::CONSOLE => sprintf('Console: %s', $name),
            self::JOB => sprintf('Job: %s', $name),
            self::SYSTEM => sprintf('System: %s', $name),
            default => $name,
        };
    }
}
