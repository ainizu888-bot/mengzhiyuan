<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fund_flows', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['startup', 'charity', 'commission', 'reserve', 'platform'])->index();
            $table->enum('direction', ['income', 'expense'])->index();
            $table->decimal('amount', 10, 2);
            $table->enum('source', ['deposit_split', 'project_profit', 'manual_adjustment'])->index();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->index(['type', 'direction', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_flows');
    }
};
