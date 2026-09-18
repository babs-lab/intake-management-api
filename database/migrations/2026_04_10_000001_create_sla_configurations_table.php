<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sla_configurations', function ($table) {
            $table->id();
            $table->string('status_from');
            $table->string('status_to');
            $table->integer('max_hours');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['status_from', 'status_to']);
        });

        DB::table('sla_configurations')->insert([
            ['status_from' => 'submitted', 'status_to' => 'enriched', 'max_hours' => 96, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['status_from' => 'enriched', 'status_to' => 'scored', 'max_hours' => 48, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['status_from' => 'scored', 'status_to' => 'pending', 'max_hours' => 48, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['status_from' => 'pending', 'status_to' => 'approved', 'max_hours' => 72, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['status_from' => 'pending', 'status_to' => 'rejected', 'max_hours' => 72, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['status_from' => 'rework', 'status_to' => 'rework_resubmitted', 'max_hours' => 48, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('sla_configurations');
    }
};