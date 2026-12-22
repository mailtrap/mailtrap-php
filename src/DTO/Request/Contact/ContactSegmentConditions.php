<?php

declare(strict_types=1);

namespace Mailtrap\DTO\Request\Contact;

/**
 * @internal
 */
final class ContactSegmentConditions
{
    /**
     * Re-indexes every list in the conditions, at any depth. A list with a gap in its keys, as
     * array_filter(), array_unique() or unset() leave it, would go out as a JSON object, and the API
     * only accepts lists. Arrays with string keys, such as a condition, are kept as they are.
     */
    public static function toLists(?array $conditions): ?array
    {
        if ($conditions === null) {
            return null;
        }

        $conditions = array_map(
            static fn (mixed $value): mixed => is_array($value) ? self::toLists($value) : $value,
            $conditions
        );
        $hasStringKeys = array_filter(array_keys($conditions), 'is_string') !== [];

        return $hasStringKeys ? $conditions : array_values($conditions);
    }
}
