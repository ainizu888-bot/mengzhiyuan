<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('email', 100)->unique();
            $table->string('password', 255);
            $table->unsignedBigInteger('inviter_id')->nullable()->index();
            $table->string('invite_code', 20)->unique()->index();
            $table->string('invite_path', 500)->nullable();
            $table->unsignedTinyInteger('direct_count')->default(0);
            $table->string('trc20_wallet_address', 100)->nullable();
            $table->boolean('is_activated')->default(false);
            $table->timestamps();

            $table->foreign('inviter_id')->references('id')->on('users')->onDelete('set null');
            $table->index(['is_activated', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
