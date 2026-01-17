<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('charity_donations', function (Blueprint $table) {
            $table->id();
            $table->decimal('amount', 10, 2);
            $table->string('organization', 200);
            $table->date('donate_date');
            $table->string('proof_file', 255)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['donate_date', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('charity_donations');
    }
};
