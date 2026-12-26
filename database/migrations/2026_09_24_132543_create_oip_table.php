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
        Schema::create('oip', function (Blueprint $table) {
            $table->id();
            $table->foreignId('career_id')
                ->constrained('careers')
                ->cascadeOnDelete();

            $table->decimal('realistic', 5, 2);
            $table->decimal('investigative', 5, 2);
            $table->decimal('artistic', 5, 2);
            $table->decimal('social', 5, 2);
            $table->decimal('enterprising', 5, 2);
            $table->decimal('conventional', 5, 2);
            $table->string('onet_version')->nullable();
            $table->string('source_reference')->nullable();
            $table->timestamps();
            $table->unique('career_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('oip');
    }
};
