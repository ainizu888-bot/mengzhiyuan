<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE `fund_flows` MODIFY `source` ENUM('deposit_split','project_profit','project_pre_invest','manual_adjustment') NOT NULL");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE `fund_flows` MODIFY `source` ENUM('deposit_split','project_profit','manual_adjustment') NOT NULL");
    }
};
