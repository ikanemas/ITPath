<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('careers', function (Blueprint $table) {
            $table->string('catalogue_group')->nullable();
            $table->text('selection_basis')->nullable();
        });

        Schema::create('career_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('career_id')->constrained()->cascadeOnDelete();
            $table->string('source_key', 100);
            $table->string('kind', 20)->index();
            $table->string('element_id', 30);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('category')->nullable();
            $table->decimal('importance', 4, 2)->nullable();
            $table->decimal('level', 4, 2)->nullable();
            $table->boolean('importance_suppressed')->default(false);
            $table->boolean('level_suppressed')->default(false);
            $table->boolean('level_not_relevant')->default(false);
            $table->boolean('hot_technology')->default(false);
            $table->boolean('in_demand')->default(false);
            $table->string('date_updated', 7)->nullable();
            $table->string('domain_source')->nullable();
            $table->string('source_version', 20);
            $table->timestamps();
            $table->unique(['career_id', 'source_key']);
            $table->index(['career_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('career_skills');
        Schema::table('careers', function (Blueprint $table) {
            $table->dropColumn(['catalogue_group', 'selection_basis']);
        });
    }
};
