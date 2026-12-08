<?php

declare(strict_types=1);

namespace App\Http\Requests\Project;

use App\Application\Project\FootprintInput;
use App\Application\Project\RoomInput;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A room the floor-plan editor adds (its name, NBR 5410 room type and footprint) or changes (its new footprint, or
 * its new room type), every measure in centimetres. The domain checks the values; this request checks only their
 * shape.
 */
final class RoomRequest extends FormRequest
{
    /**
     * The longest text a field accepts; the domain allows less.
     */
    private const int MAX_LENGTH = 255;

    /**
     * The fields of the footprint.
     */
    private const array FOOTPRINT = ['room_left', 'room_top', 'room_width', 'room_depth'];

    /**
     * Returns the rules the input is validated against. Adding a room takes its name, type and footprint; changing
     * one takes either its type or its footprint, so a change is never half made.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $text = ['required', 'string', 'max:'.self::MAX_LENGTH];

        if ($this->isMethod('POST')) {
            return ['room_name' => $text, 'room_type' => $text, ...array_fill_keys(self::FOOTPRINT, $text)];
        }

        $measure = ['required_without:room_type', 'string', 'max:'.self::MAX_LENGTH];

        return [
            'room_type' => ['sometimes', 'string', 'max:'.self::MAX_LENGTH, 'prohibits:'.implode(',', self::FOOTPRINT)],
            ...array_fill_keys(self::FOOTPRINT, $measure),
        ];
    }

    /**
     * Returns the room being added.
     */
    public function room(): RoomInput
    {
        return new RoomInput($this->string('room_name')->toString(), $this->type(), $this->footprint());
    }

    /**
     * Tells whether the change gives the room another type rather than another footprint.
     */
    public function isRetype(): bool
    {
        return $this->has('room_type');
    }

    /**
     * Returns the room type sent, as a value of the room-type list.
     */
    public function type(): string
    {
        return $this->string('room_type')->toString();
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
