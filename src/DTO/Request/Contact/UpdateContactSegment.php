<?php

declare(strict_types=1);

namespace Mailtrap\DTO\Request\Contact;

use Mailtrap\DTO\Request\RequestInterface;
use Mailtrap\Exception\RuntimeException;

/**
 * Class UpdateContactSegment
 *
 * Attributes for updating a contact segment. The request body is flat (no wrapper key).
 * The update is a PATCH: a field left null is not sent, and the segment keeps its value.
 */
final class UpdateContactSegment implements RequestInterface
{
    /**
     * @param string|null $name New segment name, unique among the account's segments
     * @param array<int, array<int, array<string, mixed>>>|null $conditions Replaces all conditions, in the same
     *        shape as for CreateContactSegment. `[]` removes them
     */
    public function __construct(
        private ?string $name = null,
        private ?array $conditions = null
    ) {
    }

    /**
     * @param array<int, array<int, array<string, mixed>>>|null $conditions
     */
    public static function init(?string $name = null, ?array $conditions = null): self
    {
        return new self($name, $conditions);
    }

    public function getName(): ?string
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
        $payload = array_filter(
            [
                'name' => $this->getName(),
                'conditions' => ContactSegmentConditions::toLists($this->getConditions()),
            ],
            fn($value) => $value !== null
        );

        if ($payload === []) {
            throw new RuntimeException('At least one attribute must be provided to update a contact segment.');
        }

        return $payload;
    }
}
