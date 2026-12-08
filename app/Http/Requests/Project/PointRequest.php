<?php

declare(strict_types=1);

namespace App\Http\Requests\Project;

use App\Application\Project\PointPlacement;
use App\Domain\Project\ElectricalPointKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * An electrical point the floor-plan editor adds (its kind and place) or moves (its new place), measured from
 * its room's top-left corner in centimetres. The domain checks the values; this request checks only their shape.
 */
final class PointRequest extends FormRequest
{
    /**
     * The longest text a measure accepts; the domain reads at most 40 digits.
     */
    private const int MAX_LENGTH = 255;

    /**
     * Returns the rules the input is validated against; the kind is sent only when the point is added.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $measure = ['required', 'string', 'max:'.self::MAX_LENGTH];
        $rules = ['point_left' => $measure, 'point_top' => $measure];

        return $this->isMethod('POST')
            ? ['kind' => ['required', Rule::enum(ElectricalPointKind::class)], ...$rules]
            : $rules;
    }

    /**
     * Returns the kind of the point being added.
     */
    public function kind(): ElectricalPointKind
    {
        return ElectricalPointKind::from($this->string('kind')->toString());
    }

    /**
     * Tells where the point lies in its room.
     */
    public function placement(): PointPlacement
    {
        return new PointPlacement($this->string('point_left')->toString(), $this->string('point_top')->toString());
    }
}
