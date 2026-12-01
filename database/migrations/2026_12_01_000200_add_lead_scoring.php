<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pontuação do lead, população dos municípios e configurações do sistema. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agencies', function (Blueprint $table) {
            $table->unsignedTinyInteger('lead_score')->nullable()->index();
            $table->json('score_reasons')->nullable();
        });
        Schema::table('municipalities', function (Blueprint $table) {
            $table->unsignedSmallInteger('population_year')->nullable();
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->json('value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::table('municipalities', fn (Blueprint $table) => $table->dropColumn('population_year'));
        Schema::table('agencies', function (Blueprint $table) {
            $table->dropIndex(['lead_score']);
            $table->dropColumn(['lead_score', 'score_reasons']);
        });
    }
};
