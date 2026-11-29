<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coffee_id')->constrained('coffees')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('reference_code', 50)->unique();
            $table->string('type', 10);
            $table->unsignedInteger('quantity');
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['coffee_id', 'type', 'created_at'], 'idx_stock_movements_daily_out');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
