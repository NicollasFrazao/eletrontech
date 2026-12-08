<?php

declare(strict_types=1);

namespace App\Http\Requests\Project;

use App\Application\Project\ProjectInput;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The new-project form: a name and the plan's width and depth in centimetres. The domain checks the values; this
 * request checks only their shape.
 */
final class ProjectRequest extends FormRequest
{
    /**
     * The longest text a field accepts; the domain allows less.
     */
    private const int MAX_LENGTH = 255;

    /**
     * Returns the rules the input is validated against.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $text = ['required', 'string', 'max:'.self::MAX_LENGTH];

        return ['name' => $text, 'plan_width' => $text, 'plan_depth' => $text];
    }

    /**
     * Builds the input of the use case that creates the project.
     */
    public function toInput(): ProjectInput
    {
        return new ProjectInput(
            $this->string('name')->toString(),
            $this->string('plan_width')->toString(),
            $this->string('plan_depth')->toString(),
        );
    }
}
