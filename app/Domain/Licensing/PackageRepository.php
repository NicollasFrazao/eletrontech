<?php

declare(strict_types=1);

namespace App\Domain\Licensing;

use App\Domain\Account\AccountId;

/**
 * The packages and the tools they are made of.
 */
interface PackageRepository
{
    /**
     * Returns one package with its tools.
     *
     * @throws UnknownPackage When no package has the id, or it is someone else's custom package.
     */
    public function get(PackageId $id): Package;

    /**
     * Returns the package a new account starts with.
     */
    public function free(): Package;

    /**
     * Returns the ready-made packages the shop sells, by name.
     *
     * @return list<Package>
     */
    public function readyMade(): array;

    /**
     * Returns the person's custom package with exactly these tools; it replaces the tools of their custom
     * package, or creates it the first time (a person has at most one, as in 2015).
     *
     * @param  non-empty-list<ToolId>  $tools
     *
     * @throws UnknownTool When a tool does not exist.
     */
    public function customFor(AccountId $owner, array $tools): Package;

    /**
     * Adds a ready-made package, sold on the terms given.
     *
     * @throws UnknownTool When a tool does not exist.
     */
    public function add(PackageDefinition $definition, PackageTerms $terms): PackageId;

    /**
     * Replaces the name, the tools and the terms of a package that is not someone's custom one; the free
     * package has no terms.
     *
     * @throws UnknownPackage When no free or ready-made package has the id.
     * @throws UnknownTool When a tool does not exist.
     */
    public function change(PackageId $id, PackageDefinition $definition, ?PackageTerms $terms): void;
}
