<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE status_history MODIFY COLUMN old_status ENUM('submitted', 'enriched', 'scored', 'approved', 'pending', 'rework', 'rework_resubmitted', 'rejected') NULL");
        DB::statement("ALTER TABLE status_history MODIFY COLUMN new_status ENUM('submitted', 'enriched', 'scored', 'approved', 'pending', 'rework', 'rework_resubmitted', 'rejected')");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE status_history MODIFY COLUMN old_status ENUM('submitted', 'enriched', 'scored', 'approved', 'pending', 'rework', 'rejected') NULL");
        DB::statement("ALTER TABLE status_history MODIFY COLUMN new_status ENUM('submitted', 'enriched', 'scored', 'approved', 'pending', 'rework', 'rejected')");
    }
};