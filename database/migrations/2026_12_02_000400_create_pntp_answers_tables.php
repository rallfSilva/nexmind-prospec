<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Respostas por critério do PNTP (respostas_<UF>_<ano>.xlsx), base do diagnóstico.
 *
 * São quase 3 milhões de respostas por ciclo. Para caber numa VPS pequena,
 * guardamos o resumo por dimensão de cada órgão e só os itens NÃO atendidos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pntp_dimensions', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->string('name', 120);
        });
        Schema::create('pntp_criteria', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('dimension_id')->index();
            $table->string('code', 12);
            $table->string('text', 600);
        });
        Schema::create('pntp_items', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('criterion_id')->index();
            $table->string('name', 60);
        });
        Schema::create('agency_dimension_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('cycle');
            $table->unsignedInteger('dimension_id');
            $table->unsignedSmallInteger('items_ok');
            $table->unsignedSmallInteger('items_total');
            $table->unique(['agency_id', 'cycle', 'dimension_id']);
        });
        Schema::create('agency_failed_items', function (Blueprint $table) {
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('cycle');
            $table->unsignedInteger('item_id');
            $table->primary(['agency_id', 'cycle', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agency_failed_items');
        Schema::dropIfExists('agency_dimension_results');
        Schema::dropIfExists('pntp_items');
        Schema::dropIfExists('pntp_criteria');
        Schema::dropIfExists('pntp_dimensions');
    }
};
