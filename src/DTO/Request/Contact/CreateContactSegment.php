<?php

declare(strict_types=1);

namespace Mailtrap\DTO\Request\Contact;

use Mailtrap\DTO\Request\RequestInterface;

/**
 * Class CreateContactSegment
 *
 * Attributes for creating a contact segment. The request body is flat (no wrapper key).
 */
final class CreateContactSegment implements RequestInterface
{
    /**
     * @param string $name Segment name, unique among the account's segments
     * @param array<int, array<int, array<string, mixed>>>|null $conditions Groups of conditions; each condition
     *        is an array with `name`, `operator` and `value`. A contact matches when it matches every condition
     *        of at least one group. The Contact Segments section of the API docs lists the names, operators and
     *        values. Null leaves them out: the segment has no conditions until an update adds them. Gaps in
     *        the keys of a list, as array_filter() or unset() leave them, are closed before sending
     */
    public function __construct(
        private string $name,
        private ?array $conditions = null
    ) {
    }

    /**
     * @param array<int, array<int, array<string, mixed>>>|null $conditions
     */
    public static function init(string $name, ?array $conditions = null): self
    {
        return new self($name, $conditions);
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return array<int, array<int, array<string, mixed>>>|null
     */
    public function getConditions(): ?array
    {
        return $this->conditions;
    }

    public function toArray(): array
    {
        return array_filter(
            [
                'name' => $this->getName(),
                'conditions' => ContactSegmentConditions::toLists($this->getConditions()),
            ],
            fn($value) => $value !== null
        );
    }
}
