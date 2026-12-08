<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * A value typed for a project, a room or a frame is not valid on its own; the field says which.
 *
 * @api The editor's controllers (E6, #9) show the refusal on its field.
 */
final class InvalidProjectData extends ProjectError
{
    private function __construct(
        public readonly ProjectField $field,
        string $message,
    ) {
        parent::__construct($message);
    }

    /**
     * Creates the error for one field.
     */
    public static function of(ProjectField $field, string $reason): self
    {
        return new self($field, "Invalid {$field->value}: {$reason}.");
    }
}
