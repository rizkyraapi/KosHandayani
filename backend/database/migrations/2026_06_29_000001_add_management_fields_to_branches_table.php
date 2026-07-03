<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('branches')) {
            return;
        }

        Schema::table('branches', function (Blueprint $table): void {
            if (! Schema::hasColumn('branches', 'cover_image')) {
                $table->string('cover_image')->nullable()->after('description');
            }

            if (! Schema::hasColumn('branches', 'maps_url')) {
                $table->string('maps_url', 2048)->nullable()->after('cover_image');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('branches')) {
            return;
        }

        Schema::table('branches', function (Blueprint $table): void {
            foreach (['maps_url', 'cover_image'] as $column) {
                if (Schema::hasColumn('branches', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
