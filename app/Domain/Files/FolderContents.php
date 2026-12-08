<?php

declare(strict_types=1);

namespace App\Domain\Files;

/**
 * What a folder holds, folders first, each list by name.
 */
final readonly class FolderContents
{
    /**
     * Holds what sits directly inside a folder.
     *
     * @param  list<Folder>  $folders  The folders directly inside.
     * @param  list<StoredFile>  $files  The files directly inside.
     */
    public function __construct(
        public array $folders,
        public array $files,
    ) {}
}
