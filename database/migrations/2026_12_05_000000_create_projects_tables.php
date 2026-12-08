<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the tables of each person's electrical projects (the 2015 `tb_projeto`, `tb_comodo`, `tb_esquadria` and
     * `tb_ponto_eletrico`). Every length is the exact number of metres as a fraction ("5/2"), so a project
     * reads back with the same values it was saved with; `position` keeps the order of rooms, frames and points.
     */
    public function up(): void
    {
        Schema::create('projects', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('plan_width', 100);
            $table->string('plan_depth', 100);
            $table->timestamps();
            $table->index(['user_id', 'name']);
        });

        Schema::create('project_rooms', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('name', 50);
            $table->string('from_left', 100);
            $table->string('from_top', 100);
            $table->string('width', 100);
            $table->string('depth', 100);
            $table->unique(['project_id', 'position']);
        });

        Schema::create('project_frames', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('project_rooms')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('kind', 20);
            $table->string('wall', 10);
            $table->string('offset', 100);
            $table->string('width', 100);
            $table->unique(['room_id', 'position']);
        });

        Schema::create('project_points', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('project_rooms')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('kind', 30);
            $table->string('from_left', 100);
            $table->string('from_top', 100);
            $table->unique(['room_id', 'position']);
        });
    }

    /**
     * Drops the tables.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_points');
        Schema::dropIfExists('project_frames');
        Schema::dropIfExists('project_rooms');
        Schema::dropIfExists('projects');
    }
};
