<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * What is installed at an electrical point.
 *
 * @api The floor-plan editor (E6, #9) chooses the kind of each point.
 */
enum ElectricalPointKind: string
{
    /** A general-purpose outlet (TUG), for any appliance. */
    case GeneralPurposeOutlet = 'general_purpose_outlet';

    /** A specific-purpose outlet (TUE), for one known appliance. */
    case SpecificPurposeOutlet = 'specific_purpose_outlet';

    case Switch = 'switch';

    /** A lighting point (ponto de luz). */
    case LightPoint = 'light_point';
}
