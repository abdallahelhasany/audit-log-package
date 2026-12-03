<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Support;

use Illuminate\Database\Eloquent\Model;

/** Applies the include, exclude and redact rules of a model to a set of attributes. */
final class AttributeSelector
{
    /**
     * @param array<string, mixed> $attributes
     * @return array<string, mixed>
     */
    public function select(Model $model, array $attributes): array
    {
        $include = $this->list($model, 'auditInclude');
        $exclude = array_merge((array) config('audit-log.exclude', []), $this->list($model, 'auditExclude'));
        $redact = array_merge((array) config('audit-log.redact', []), $this->list($model, 'auditRedact'));
        $marker = (string) config('audit-log.redaction_marker', '[redacted]');

        $selected = [];
        foreach ($attributes as $key => $value) {
            if ($include !== [] && ! in_array($key, $include, true)) {
                continue;
            }
            if (in_array($key, $exclude, true)) {
                continue;
            }
            $selected[$key] = in_array($key, $redact, true) ? $marker : $value;
        }

        ksort($selected);

        return $selected;
    }

    /** @return list<string> */
    private function list(Model $model, string $property): array
    {
        if (! property_exists($model, $property)) {
            return [];
        }

        // The lists are protected properties of the model, so read them in its scope.
        $value = (fn (): mixed => $this->{$property})->call($model);

        return array_values((array) $value);
    }
}
