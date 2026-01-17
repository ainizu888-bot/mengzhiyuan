<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commissions', function (Blueprint $table) {
            $table->unsignedBigInteger('deposit_id')->nullable()->after('source_user_id')->index();
            $table->unsignedTinyInteger('scheme_version')->default(2)->after('deposit_id')->index();

            $table->foreign('deposit_id')->references('id')->on('deposits')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('commissions', function (Blueprint $table) {
            $table->dropForeign(['deposit_id']);
            $table->dropColumn(['deposit_id', 'scheme_version']);
        });
    }
};
