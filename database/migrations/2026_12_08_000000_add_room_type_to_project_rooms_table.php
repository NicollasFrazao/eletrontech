<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The NBR 5410 room type of each room of a project (#133), a value of App\Domain\Calculator\Electrical\RoomType,
 * which the outlet count of a room needs. The repository always writes it; the default only gives the rooms drawn
 * before it a type.
 */
return new class extends Migration
{
    /**
     * Adds the room type; the default fills it in on every existing row, so the rooms drawn before it read back as
     * living rooms.
     */
    public function up(): void
    {
        Schema::table('project_rooms', static function (Blueprint $table): void {
            $table->string('room_type', 20)->default('living_room')->after('name');
        });
    }

    /**
     * Drops the room type.
     */
    public function down(): void
    {
        Schema::table('project_rooms', static function (Blueprint $table): void {
            $table->dropColumn('room_type');
        });
    }
};
