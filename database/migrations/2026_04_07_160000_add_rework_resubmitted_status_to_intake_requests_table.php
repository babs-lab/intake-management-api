<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE intake_requests MODIFY COLUMN status ENUM('submitted', 'enriched', 'scored', 'approved', 'pending', 'rework', 'rework_resubmitted', 'rejected') DEFAULT 'submitted'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE intake_requests MODIFY COLUMN status ENUM('submitted', 'enriched', 'scored', 'approved', 'pending', 'rework', 'rejected') DEFAULT 'submitted'");
    }
};