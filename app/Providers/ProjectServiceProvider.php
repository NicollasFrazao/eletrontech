<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Project\EditFrames;
use App\Application\Project\EditPoints;
use App\Application\Project\EditRooms;
use App\Application\Project\ManageProjects;
use App\Application\Project\MeasureRooms;
use App\Application\Project\ShowProjects;
use App\Domain\Project\ProjectRepository;
use App\Infrastructure\Persistence\EloquentProjectRepository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\ServiceProvider;

/**
 * Composition root of the electrical projects: binds the port of `App\Domain\Project` and builds its use cases.
 */
final class ProjectServiceProvider extends ServiceProvider
{
    /**
     * Binds where the projects are kept, and the use cases that create, show and change them.
     */
    public function register(): void
    {
        $this->app->bind(
            ProjectRepository::class,
            static fn (Application $app): ProjectRepository => new EloquentProjectRepository($app->make(ConnectionInterface::class)),
        );
        $this->app->bind(
            ManageProjects::class,
            static fn (Application $app): ManageProjects => new ManageProjects($app->make(ProjectRepository::class)),
        );
        $this->app->bind(
            ShowProjects::class,
            static fn (Application $app): ShowProjects => new ShowProjects(
                $app->make(ProjectRepository::class),
                $app->make(MeasureRooms::class),
            ),
        );
        $this->app->bind(
            EditRooms::class,
            static fn (Application $app): EditRooms => new EditRooms($app->make(ProjectRepository::class)),
        );
        $this->app->bind(
            EditFrames::class,
            static fn (Application $app): EditFrames => new EditFrames($app->make(ProjectRepository::class)),
        );
        $this->app->bind(
            EditPoints::class,
            static fn (Application $app): EditPoints => new EditPoints($app->make(ProjectRepository::class)),
        );
    }
}
