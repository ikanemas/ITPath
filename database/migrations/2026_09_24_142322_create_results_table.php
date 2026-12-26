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
        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedTinyInteger('r_score');
            $table->unsignedTinyInteger('i_score');
            $table->unsignedTinyInteger('a_score');
            $table->unsignedTinyInteger('s_score');
            $table->unsignedTinyInteger('e_score');
            $table->unsignedTinyInteger('c_score');
            $table->string('high_point_code', 6)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('results');
    }
};
