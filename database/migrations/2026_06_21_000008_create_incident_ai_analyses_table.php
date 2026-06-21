<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_ai_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained()->cascadeOnDelete();
            $table->text('probable_cause')->nullable();
            $table->text('technical_explanation')->nullable();
            $table->text('proposed_solution')->nullable();
            $table->longText('patch')->nullable();
            $table->string('risk')->nullable();
            $table->text('recommended_tests')->nullable();
            $table->longText('code_context')->nullable();
            $table->string('commit_hash_used')->nullable();
            $table->string('branch_used')->nullable();
            $table->string('model_used')->nullable();
            $table->boolean('success')->default(true);
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['incident_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_ai_analyses');
    }
};
