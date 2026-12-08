<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->timestamp('approved_at')->nullable()->after('approval_status');
            $table->timestamp('cancelled_at')->nullable()->after('approved_at');
        });

        DB::table('projects')
            ->where('approval_status', 'accepted')
            ->whereNull('approved_at')
            ->whereNotNull('client_agreed_at')
            ->update(['approved_at' => DB::raw('client_agreed_at')]);
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->dropColumn(['approved_at', 'cancelled_at']);
        });
    }
};
