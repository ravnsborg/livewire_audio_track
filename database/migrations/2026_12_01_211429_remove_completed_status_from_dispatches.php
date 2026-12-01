<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('dispatches')
            ->where('status', 'completed')
            ->update(['status' => 'delivered']);

        Schema::table('dispatches', function (Blueprint $table) {
            $table->enum('status', ['staged', 'in_transit', 'delivered'])->default('staged')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dispatches', function (Blueprint $table) {
            $table->enum('status', ['staged', 'in_transit', 'delivered', 'completed'])->default('staged')->change();
        });
    }
};
