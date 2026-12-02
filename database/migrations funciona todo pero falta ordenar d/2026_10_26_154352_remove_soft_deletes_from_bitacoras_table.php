<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bitacoras') || ! Schema::hasColumn('bitacoras', 'deleted_at')) {
            return;
        }

        Schema::table('bitacoras', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('bitacoras') || Schema::hasColumn('bitacoras', 'deleted_at')) {
            return;
        }

        Schema::table('bitacoras', function (Blueprint $table): void {
            $table->softDeletes();
        });
    }
};
