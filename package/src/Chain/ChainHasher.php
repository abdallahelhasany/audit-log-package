<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Chain;

use Abdallah\AuditLog\Models\AuditEntry;
use Carbon\CarbonImmutable;

/**
 * Computes the hash that seals an entry. The hash covers every stored field of
 * the entry and the hash of the entry before it, so changing or removing any
 * row changes what the next row must say.
 */
final class ChainHasher
{
    private const ALGORITHM = 'sha256';

    public function __construct(private readonly string $key)
    {
    }

    /** @param array<string, mixed> $payload */
    public function hash(array $payload): string
    {
        return hash_hmac(self::ALGORITHM, $this->canonical($payload), $this->key);
    }

    public function hashEntry(AuditEntry $entry): string
    {
        return $this->hash($this->payloadFor($entry));
    }

    /** @return array<string, mixed> */
    public function payloadFor(AuditEntry $entry): array
    {
        return [
            'event' => (string) $entry->event,
            'auditable_type' => (string) $entry->auditable_type,
            'auditable_id' => (string) $entry->auditable_id,
            'old_values' => $entry->old_values,
            'new_values' => $entry->new_values,
            'actor_kind' => (string) $entry->actor_kind,
            'actor_type' => $this->nullableString($entry->actor_type),
            'actor_id' => $this->nullableString($entry->actor_id),
            'actor_name' => $this->nullableString($entry->actor_name),
            'ip_address' => $this->nullableString($entry->ip_address),
            'user_agent' => $this->nullableString($entry->user_agent),
            'meta' => $entry->meta,
            'created_at' => self::normaliseTimestamp((string) ($entry->getAttributes()['created_at'] ?? '')),
            'prev_hash' => $this->nullableString($entry->prev_hash),
        ];
    }

    /** Bring the stored timestamp of any database driver to one fixed format. */
    public static function normaliseTimestamp(string $raw): string
    {
        return CarbonImmutable::parse($raw, 'UTC')->format('Y-m-d H:i:s.u');
    }

    /** @param array<string, mixed> $payload */
    private function canonical(array $payload): string
    {
        return json_encode(
            $this->sortKeys($payload),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
    }

    private function sortKeys(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $value = array_map(fn (mixed $item) => $this->sortKeys($item), $value);

        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }

    private function nullableString(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
