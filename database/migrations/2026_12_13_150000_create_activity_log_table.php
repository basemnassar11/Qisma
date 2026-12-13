<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            // Null for system actions and once the acting account is deleted: the history outlives its User.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // "Bill", "Settlement", "Member", or "SplitRules" / "LedgerCurrency" (a whole-ledger change, no subject id).
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('action'); // created | updated | deleted
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['subject_type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_log');
    }
};
