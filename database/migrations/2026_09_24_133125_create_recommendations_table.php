<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('career_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->decimal('correlation_score', 6, 5);
            $table->unsignedTinyInteger('rank');
            $table->string('fit_category')->nullable();
            $table->timestamps();
            $table->unique([
                'attempt_id',
                'career_id'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recommendations');
    }
};
