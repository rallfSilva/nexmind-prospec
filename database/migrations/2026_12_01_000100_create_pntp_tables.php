<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base de inteligência do PNTP: municípios, órgãos avaliados, a nota de cada
 * órgão em cada ciclo e o registro de cada importação.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('municipalities', function (Blueprint $table) {
            $table->unsignedInteger('ibge')->primary();
            $table->string('name');
            $table->string('name_key')->index();
            $table->char('uf', 2)->index();
            $table->unsignedInteger('population')->nullable();
            $table->timestamps();
            $table->index(['uf', 'name_key']);
        });

        Schema::create('agencies', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('pntp_entity_id')->nullable()->unique();
            $table->string('name');
            $table->char('uf', 2)->index();
            $table->string('power', 40);
            $table->string('sphere', 20);
            $table->string('kind', 20)->index();
            $table->unsignedInteger('municipality_ibge')->nullable()->index();
            $table->string('municipality_key')->nullable();
            $table->string('site', 500)->nullable();
            $table->unsignedSmallInteger('latest_cycle')->nullable();
            $table->string('latest_level', 20)->nullable()->index();
            $table->decimal('latest_index', 5, 2)->nullable();
            $table->string('previous_level', 20)->nullable();
            $table->timestamps();
            $table->index(['uf', 'municipality_key', 'power']);
            $table->foreign('municipality_ibge')->references('ibge')->on('municipalities')->nullOnDelete();
        });

        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('cycle');
            $table->string('level', 20);
            $table->string('level_raw', 30);
            $table->decimal('transparency_index', 5, 2)->nullable();
            $table->decimal('essentials', 5, 2)->nullable();
            $table->boolean('evaluated')->default(true);
            $table->boolean('validated')->nullable();
            $table->boolean('reviewed')->nullable();
            $table->string('site', 500)->nullable();
            $table->string('source_ref', 40)->nullable();
            $table->timestamps();
            $table->unique(['agency_id', 'cycle']);
            $table->index(['cycle', 'level']);
        });

        Schema::create('import_runs', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('cycle');
            $table->string('file_name');
            $table->string('status', 20)->default('concluida');
            $table->unsignedInteger('rows_read')->default(0);
            $table->unsignedInteger('evaluations_saved')->default(0);
            $table->unsignedInteger('agencies_created')->default(0);
            $table->unsignedInteger('rows_skipped')->default(0);
            $table->json('level_counts')->nullable();
            $table->text('message')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_runs');
        Schema::dropIfExists('evaluations');
        Schema::dropIfExists('agencies');
        Schema::dropIfExists('municipalities');
    }
};
