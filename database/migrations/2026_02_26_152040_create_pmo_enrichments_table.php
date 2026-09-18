<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pmo_enrichments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intake_request_id')->constrained()->onDelete('cascade');
            $table->foreignId('pmo_user_id')->constrained('users')->onDelete('cascade');
            $table->text('feature_requirements')->nullable();
            $table->text('objectives_goals')->nullable();
            $table->text('resource_forecast')->nullable();
            $table->text('concept_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pmo_enrichments');
    }
};
