<?php

declare(strict_types=1);

namespace App\Http\Requests\Project;

use App\Application\Project\FrameInput;
use App\Application\Project\FramePlacement;
use App\Domain\Project\FrameKind;
use App\Domain\Project\Wall;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A door or window the floor-plan editor adds (its kind, wall, offset and width) or moves (its new wall and
 * offset), every measure in centimetres. The domain checks the values; this request checks only their shape.
 */
final class FrameRequest extends FormRequest
{
    /**
     * The longest text a measure accepts; the domain reads at most 40 digits.
     */
    private const int MAX_LENGTH = 255;

    /**
     * Returns the rules the input is validated against; the kind and the width are sent only when the frame is added.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $measure = ['required', 'string', 'max:'.self::MAX_LENGTH];
        $rules = ['wall' => ['required', Rule::enum(Wall::class)], 'frame_offset' => $measure];

        if (! $this->isMethod('POST')) {
            return $rules;
        }

        return ['kind' => ['required', Rule::enum(FrameKind::class)], ...$rules, 'frame_width' => $measure];
    }

    /**
     * Returns the door or window being added.
     */
    public function toInput(): FrameInput
    {
        return new FrameInput(
            FrameKind::from($this->string('kind')->toString()),
            $this->wall(),
            $this->string('frame_offset')->toString(),
            $this->string('frame_width')->toString(),
        );
    }

    /**
     * Tells where the door or window is moved to.
     */
    public function placement(): FramePlacement
    {
        return new FramePlacement($this->wall(), $this->string('frame_offset')->toString());
    }

    /**
     * The wall the frame goes on.
     */
    private function wall(): Wall
    {
        return Wall::from($this->string('wall')->toString());
    }
}
