<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category');
            // Integer piasters; the CHECK keeps zero and negative amounts out whatever the write path.
            $table->rawColumn('amount', 'integer not null check (amount > 0)');
            $table->date('bill_date')->index();
            $table->text('notes')->nullable();
            $table->foreignId('paid_by_member_id')->constrained('members')->restrictOnDelete();
            $table->string('split_mode')->default('default');
            // Null once the creating account is deleted: the Bill outlives its User.
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bill_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('bps');
            $table->unsignedBigInteger('amount');
            $table->unique(['bill_id', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bill_shares');
        Schema::dropIfExists('bills');
    }
};
