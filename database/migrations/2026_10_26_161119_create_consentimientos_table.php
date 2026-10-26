<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consentimientos', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('admision_id');
            $table->unsignedBigInteger('paciente_id');
            $table->string('tipo', 50);
            $table->boolean('aceptado')->default(false);
            $table->text('observacion')->nullable();
            $table->date('fecha')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['admision_id'], 'consentimientos_admision_id_foreign');
            $table->index(['paciente_id'], 'consentimientos_paciente_id_foreign');
            $table->foreign(['admision_id'], 'consentimientos_admision_id_foreign')->references(['id'])->on('admisiones')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['paciente_id'], 'consentimientos_paciente_id_foreign')->references(['id'])->on('pacientes')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('consentimientos', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('consentimientos');
    }
};
