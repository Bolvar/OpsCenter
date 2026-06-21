<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_automation_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('ai_enabled')->default(false);
            $table->boolean('autofix_enabled')->default(false);
            $table->boolean('allow_critical_autofix')->default(false);
            $table->unsignedInteger('max_daily_autofixes')->default(10);
            $table->json('allowed_incident_types_json')->nullable();
            $table->json('blocked_paths_json')->nullable();
            $table->json('allowed_paths_json')->nullable();
            $table->unsignedInteger('reanalysis_interval_hours')->default(24);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_automation_settings');
    }
};
