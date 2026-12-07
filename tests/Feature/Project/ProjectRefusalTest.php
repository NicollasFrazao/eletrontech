<?php

declare(strict_types=1);

use App\Domain\Project\ProjectError;
use App\Http\Controllers\Project\ProjectRefusal;

it('fails loudly on a refusal it does not know, rather than answering 404', function (): void {
    $unknown = new class('A rule added later.') extends ProjectError {};

    expect(fn (): mixed => ProjectRefusal::of($unknown))
        ->toThrow(LogicException::class, 'No answer for the project refusal');
});
