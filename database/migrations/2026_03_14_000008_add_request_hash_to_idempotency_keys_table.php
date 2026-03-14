<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('idempotency_keys', function (Blueprint $table): void {
            $table->string('request_hash', 128)->nullable()->after('key');
            $table->index(['scope', 'key', 'request_hash'], 'idem_scope_key_hash_idx');
        });
    }

    public function down(): void
    {
        Schema::table('idempotency_keys', function (Blueprint $table): void {
            $table->dropIndex('idem_scope_key_hash_idx');
            $table->dropColumn('request_hash');
        });
    }
};
