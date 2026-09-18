<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intake_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->text('problem_statement');
            $table->text('proposed_solution');
            $table->text('benefits_value');
            $table->text('stakeholders');
            $table->date('desired_delivery_date');
            $table->boolean('regulatory_requirement')->default(false);
            $table->decimal('estimated_budget', 15, 2)->nullable();
            $table->enum('status', ['submitted', 'enriched', 'scored', 'approved', 'pending', 'rework', 'rejected'])->default('submitted');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intake_requests');
    }
};
