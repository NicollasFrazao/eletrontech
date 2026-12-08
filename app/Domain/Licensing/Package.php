<?php

declare(strict_types=1);

namespace App\Domain\Licensing;

/**
 * A set of tools a licence gives access to (the 2015 `tb_pacote` and `pacote_ferramenta`).
 */
final readonly class Package
{
    /**
     * The everyday tools every package carries, so buying a package never takes them away: a purchase
     * replaces the licence, and with it the package before.
     */
    public const array ESSENTIALS = ['basic-calculator', 'unit-converter', 'rule-of-three'];

    /**
     * The tools, keyed by identifier.
     *
     * @var non-empty-array<string, ToolId>
     */
    private array $tools;

    /**
     * Builds a package from its tools, keeping each one once.
     *
     * @param  non-empty-list<ToolId>  $tools  The tools of the package, at least one.
     */
    public function __construct(
        public PackageId $id,
        public string $name,
        public PackageKind $kind,
        array $tools,
    ) {
        $byId = [];

        foreach ($tools as $tool) {
            $byId[$tool->value] = $tool;
        }

        $this->tools = $byId;
    }

    /**
     * Tells whether the package gives access to the tool.
     */
    public function includes(ToolId $tool): bool
    {
        return isset($this->tools[$tool->value]);
    }

    /**
     * Returns the tools, in the order they were given, without repeats.
     *
     * @return non-empty-list<ToolId>
     */
    public function tools(): array
    {
        return array_values($this->tools);
    }

    /**
     * Tells whether a licence for the other package is a licence for this one: the same package with the same
     * tools (a custom package changes its tools when it is bought again).
     */
    public function isSameAs(self $other): bool
    {
        return $this->id->value === $other->id->value
            && array_keys($this->tools) === array_keys($other->tools);
    }
}
