<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('blockchain_deposits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('user_id');
            $table->string('tx_hash', 128);
            $table->string('address', 128);
            $table->unsignedBigInteger('amount');
            $table->unsignedInteger('confirmations')->default(0);
            $table->unsignedInteger('min_confirmations')->default(6);
            $table->string('status', 16)->default('pending'); // pending|confirmed|rejected
            $table->timestamp('credited_at')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique(['tx_hash', 'address']);
            $table->index(['wallet_id', 'status']);
            $table->index(['user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blockchain_deposits');
    }
};
