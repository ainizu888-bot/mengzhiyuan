<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investment_page_versions', function (Blueprint $table) {
            $table->id();
            $table->string('page_key', 50)->index();
            $table->string('action', 20)->index();
            $table->unsignedBigInteger('editor_user_id')->nullable()->index();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->text('hero_image')->nullable();
            $table->json('blocks_json')->nullable();
            $table->timestamps();

            $table->foreign('editor_user_id')->references('id')->on('users')->nullOnDelete();
            $table->index(['page_key', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_page_versions');
    }
};

