<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('global_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('tax_rate', 5, 4)->default(0.1200);
            $table->timestamps();
        });

        DB::table('global_settings')->insert([
            'id' => 1,
            'tax_rate' => 0.1200,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('global_settings');
    }
};
