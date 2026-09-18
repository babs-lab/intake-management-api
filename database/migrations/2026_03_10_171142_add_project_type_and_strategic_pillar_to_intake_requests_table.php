<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('intake_requests', function (Blueprint $table) {
            $table->enum('project_type', ['strategic', 'innovative', 'process_improvement', 'change_request'])->nullable()->after('estimated_budget');
            $table->text('strategic_pillar')->nullable()->after('project_type');
        });
    }

    public function down(): void
    {
        Schema::table('intake_requests', function (Blueprint $table) {
            $table->dropColumn(['project_type', 'strategic_pillar']);
        });
    }
};
