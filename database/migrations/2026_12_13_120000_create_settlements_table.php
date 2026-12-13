<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_member_id')->constrained('members');
            $table->foreignId('to_member_id')->constrained('members');
            // Piasters. Blueprint has no CHECK helper and SQLite can't add one later, so the
            // constraint rides on a raw column (SQLite lets a column CHECK reference its siblings).
            $table->rawColumn('amount', 'integer not null check (amount > 0 and from_member_id <> to_member_id)');
            $table->date('settled_at')->index();
            $table->text('note')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlements');
    }
};
