<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('wallet_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->unsignedBigInteger('balance');
            $table->unsignedBigInteger('last_ledger_id')->nullable();
            $table->timestamp('created_at');

            $table->index(['wallet_id', 'created_at']);
            $table->index(['wallet_id', 'last_ledger_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_snapshots');
    }
};
