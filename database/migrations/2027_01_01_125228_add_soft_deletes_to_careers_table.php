<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('careers', function (Blueprint $table): void {
            $table->softDeletes()->index();
        });

        DB::table('careers')->where('is_active', false)->update(['deleted_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('careers', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};
