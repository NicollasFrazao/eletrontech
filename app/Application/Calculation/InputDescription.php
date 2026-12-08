<?php

declare(strict_types=1);

namespace App\Application\Calculation;

/**
 * One input of a calculator as a form needs it.
 */
final readonly class InputDescription
{
    /**
     * Describes one field of a calculator's form and the values it accepts.
     *
     * @param  string  $kind  "quantity", "number", "choice" or "text".
     */
    public function __construct(
        public string $name,
        public string $kind,
        public bool $isRequired,
        public AcceptedValues $accepts,
    ) {}
}
