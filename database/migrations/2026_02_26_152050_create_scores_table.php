<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intake_request_id')->constrained()->onDelete('cascade');
            $table->foreignId('scored_by')->constrained('users')->onDelete('cascade');
            $table->tinyInteger('strategic_alignment')->unsigned(); // 1-5
            $table->tinyInteger('resource_availability')->unsigned(); // 1-5
            $table->tinyInteger('duration')->unsigned(); // 1-5
            $table->tinyInteger('complexity')->unsigned(); // 1-5
            $table->tinyInteger('stakeholder_support')->unsigned(); // 1-5
            $table->decimal('final_score', 3, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scores');
    }
};
