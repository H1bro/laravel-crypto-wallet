<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('from_wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->foreignId('to_wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('asset', 16);
            $table->string('status', 16)->default('completed');
            $table->string('idempotency_key', 255)->unique();
            $table->timestamps();

            $table->index(['from_wallet_id', 'created_at']);
            $table->index(['to_wallet_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfers');
    }
};
