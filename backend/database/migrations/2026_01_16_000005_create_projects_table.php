<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('owner_user_id');
            $table->string('name', 100);
            $table->text('description');
            $table->string('plan_file', 255)->nullable();
            $table->enum('status', ['draft', 'pending', 'approved', 'rejected', 'in_progress', 'completed'])->default('pending');
            $table->decimal('approved_amount', 12, 2)->default(0);
            $table->decimal('pre_invested_amount', 12, 2)->default(0);
            $table->tinyInteger('progress_percent')->default(0);
            $table->json('milestones_json')->nullable();
            $table->boolean('public_visible')->default(false);
            $table->timestamps();

            $table->foreign('owner_user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['status', 'public_visible', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
