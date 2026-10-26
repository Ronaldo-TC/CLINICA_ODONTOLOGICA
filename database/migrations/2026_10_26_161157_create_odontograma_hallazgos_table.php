<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('odontograma_hallazgos', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('odontograma_id');
            $table->string('pieza_dental', 10);
            $table->string('caras', 20)->default('')->comment('M,O,D,V,L, MOD, etc.');
            $table->enum('condicion', ['caries', 'obturacion', 'ausente', 'corona', 'endodoncia', 'implante', 'sellante', 'fractura', 'movilidad', 'bolsa_periodontal', 'mancha', 'desgaste', 'giroversión', 'diastema', 'supernumerario'])->default('caries');
            $table->enum('severidad', ['leve', 'moderada', 'severa'])->default('leve');
            $table->string('color', 7)->nullable()->comment('#FF0000 para Three.js');
            $table->tinyInteger('movilidad')->nullable()->comment('0-3');
            $table->decimal('sondaje_mm', 4, 1)->nullable();
            $table->text('notas')->nullable();
            $table->unsignedBigInteger('tratamiento_realizado_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tratamiento_realizado_id'], 'odontograma_hallazgos_tratamiento_realizado_id_foreign');
            $table->index(['created_by'], 'odontograma_hallazgos_created_by_foreign');
            $table->index(['updated_by'], 'odontograma_hallazgos_updated_by_foreign');
            $table->index(['odontograma_id', 'pieza_dental'], 'odontograma_hallazgos_odontograma_id_pieza_dental_index');
            $table->index(['pieza_dental', 'condicion'], 'odontograma_hallazgos_pieza_dental_condicion_index');
            $table->foreign(['created_by'], 'odontograma_hallazgos_created_by_foreign')->references(['id'])->on('usuarios')->nullOnDelete();
            $table->foreign(['odontograma_id'], 'odontograma_hallazgos_odontograma_id_foreign')->references(['id'])->on('odontogramas')->cascadeOnDelete();
            $table->foreign(['tratamiento_realizado_id'], 'odontograma_hallazgos_tratamiento_realizado_id_foreign')->references(['id'])->on('tratamientos_realizados')->nullOnDelete();
            $table->foreign(['updated_by'], 'odontograma_hallazgos_updated_by_foreign')->references(['id'])->on('usuarios')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('odontograma_hallazgos', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('odontograma_hallazgos');
    }
};
