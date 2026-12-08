<?php

declare(strict_types=1);

namespace App\Http\Requests\Project;

use App\Application\Project\FootprintInput;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A room the floor-plan editor adds (its name and footprint) or moves (its new footprint), every measure in
 * centimetres. The domain checks the values; this request checks only their shape.
 */
final class RoomRequest extends FormRequest
{
    /**
     * The longest text a field accepts; the domain allows less.
     */
    private const int MAX_LENGTH = 255;

    /**
     * Returns the rules the input is validated against; the name is sent only when the room is added.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $measure = ['required', 'string', 'max:'.self::MAX_LENGTH];
        $rules = ['room_left' => $measure, 'room_top' => $measure, 'room_width' => $measure, 'room_depth' => $measure];

        return $this->isMethod('POST') ? ['room_name' => $measure, ...$rules] : $rules;
    }

    /**
     * Returns the name of the room being added.
     */
    public function name(): string
    {
        return $this->string('room_name')->toString();
    }

    /**
     * Tells where the room lies in the plan.
     */
    public function footprint(): FootprintInput
    {
        return new FootprintInput(
            $this->string('room_left')->toString(),
            $this->string('room_top')->toString(),
            $this->string('room_width')->toString(),
            $this->string('room_depth')->toString(),
        );
    }
}
