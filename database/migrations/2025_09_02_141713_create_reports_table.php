<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('reporter_id');        // User who reports
            $table->unsignedBigInteger('reported_user_id')->nullable();  // Reported user
            $table->unsignedBigInteger('reported_message_id')->nullable(); // Optional for messages
            $table->string('reason');                         // Short reason
            $table->text('details')->nullable();             // Optional details
            $table->timestamps();

            // Foreign keys (optional but recommended)
            $table->foreign('reporter_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('reported_user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('reported_message_id')->references('id')->on('messages')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
