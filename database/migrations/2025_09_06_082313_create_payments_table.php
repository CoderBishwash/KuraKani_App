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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('gateway');           // 'mock' or 'esewa'
            $table->unsignedBigInteger('amount'); // store in smallest unit (e.g., paisa)
            $table->string('currency')->default('NPR');
            $table->string('status')->default('pending'); // pending, success, failed
            $table->string('transaction_id')->nullable();
            $table->json('meta')->nullable(); // store plan info, days etc
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};