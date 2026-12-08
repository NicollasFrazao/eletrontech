<?php

declare(strict_types=1);

namespace App\Application\Files;

use App\Application\Account\ActivityRecorder;
use App\Domain\Account\AccountId;
use App\Domain\Account\ActivityType;
use App\Domain\Files\FileId;
use App\Domain\Files\FileIndex;
use App\Domain\Files\FileNotFound;
use App\Domain\Files\FileStore;
use App\Domain\Files\StoredFile;

/**
 * One of the owner's files: its properties, or its content to download, which the activity log records
 * so the admin dashboard counts the downloads.
 */
final readonly class DownloadFile
{
    public function __construct(
        private FileIndex $index,
        private FileStore $store,
        private ActivityRecorder $recorder,
    ) {}

    /**
     * Returns the file's properties: name, type, size, folder and date.
     *
     * @throws FileNotFound When it is not the owner's.
     */
    public function properties(AccountId $owner, int $id): StoredFile
    {
        return $this->index->file($owner, new FileId($id));
    }

    /**
     * Returns the file's content, with the media type of its kind, recorded as a download of the owner.
     *
     * @throws FileNotFound When it is not the owner's, or its content is gone.
     */
    public function handle(AccountId $owner, int $id): Download
    {
        $file = $this->properties($owner, $id);
        $content = $this->store->read($file->entry->contentKey);
        $this->recorder->record($owner, ActivityType::FileDownloaded);

        return new Download($file->entry->name->value, $file->entry->type->mediaType(), $content);
    }
}
