<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('charity_flows', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['income', 'donation'])->index();
            $table->decimal('amount', 10, 2);
            $table->enum('source', ['deposit_split', 'project_profit', 'quarterly_donation'])->index();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->index(['type', 'source', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('charity_flows');
    }
};
