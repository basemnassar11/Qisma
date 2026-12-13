<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Family-wide settings: exactly one row. Existing ledgers keep meaning EGP. */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('currency', 3); // App\Enums\Currency
            $table->timestamps();
        });

        DB::table('settings')->insert(['currency' => 'EGP', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
