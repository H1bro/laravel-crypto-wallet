<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('wallet_ledger_entries', function (Blueprint $table): void {
            $table->string('direction', 16)->nullable()->after('wallet_id');
            $table->index(['type', 'direction'], 'wallet_ledger_type_direction_idx');
        });
    }

    public function down(): void
    {
        Schema::table('wallet_ledger_entries', function (Blueprint $table): void {
            $table->dropIndex('wallet_ledger_type_direction_idx');
            $table->dropColumn('direction');
        });
    }
};
