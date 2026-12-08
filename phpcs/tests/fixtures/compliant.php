<?php

declare(strict_types=1);

namespace Fixture;

/**
 * A class with every public member documented.
 */
#[\Attribute]
final readonly class Documented
{
    public function __construct(private int $value)
    {
    }

    /**
     * Returns the value given to the constructor, in a summary that wraps
     * over two lines and ends with a full stop.
     */
    public function value(): int
    {
        return $this->value;
    }

    /**
     * {@inheritDoc}
     */
    public function __toString(): string
    {
        return (string) $this->value;
    }

    /**
     * Returns the value in a list, to show a tag-only doc comment.
     *
     * @return list<int>
     */
    public function asList(): array
    {
        /** @var list<int> $values */
        $values = [$this->value];

        return $values;
    }
}
