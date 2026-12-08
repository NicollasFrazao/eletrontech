<?php

declare(strict_types=1);

namespace App\Application\Licensing;

use App\Domain\Licensing\Tool;

/**
 * A package of the shop with the names of its tools.
 */
final readonly class PackageView
{
    /**
     * Shows a package on sale with its price, its days of use and its tools.
     *
     * @param  list<Tool>  $tools  The tools the package opens.
     */
    public function __construct(
        public int $id,
        public string $name,
        public array $tools,
    ) {}
}
