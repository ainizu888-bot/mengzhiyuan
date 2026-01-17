<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investment_pages', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50)->unique();
            $table->string('title', 200)->default('投资中心');
            $table->text('description')->nullable();
            $table->text('hero_image')->nullable();
            $table->json('blocks_json')->nullable();
            $table->unsignedBigInteger('published_version_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_pages');
    }
};

