<?php

declare(strict_types=1);

namespace App\Application\Project;

use App\Domain\Project\InvalidProjectData;
use App\Domain\Project\ProjectField;
use App\Domain\Quantity\InvalidNumber;
use App\Domain\Quantity\Length;
use App\Domain\Quantity\NumberParser;

/**
 * Reads a measure of the floor plan as a person types it, in centimetres, the unit the plan is drawn in.
 */
final class Centimetres
{
    private const int PER_METRE = 100;

    /**
     * Returns the exact length of the text, in centimetres; a text that is not a number is refused on its field.
     *
     * @throws InvalidProjectData When the text is not a number.
     */
    public static function read(string $text, ProjectField $field): Length
    {
        try {
            return Length::fromMetres(NumberParser::parse($text)->dividedBy(self::PER_METRE));
        } catch (InvalidNumber) {
            throw InvalidProjectData::of($field, 'a number of centimetres');
        }
    }
}
