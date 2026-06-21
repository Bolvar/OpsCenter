<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('fingerprint', 64);
            $table->string('environment');
            $table->string('type');
            $table->string('category')->nullable();
            $table->string('severity');
            $table->string('module')->nullable();
            $table->string('operation')->nullable();
            $table->text('message');
            $table->text('normalized_message');
            $table->string('exception_class')->nullable();
            $table->string('file')->nullable();
            $table->unsignedInteger('line')->nullable();
            $table->string('status')->default('new');
            $table->unsignedInteger('occurrences_count')->default(1);
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at');
            $table->timestamps();

            $table->unique(['project_id', 'fingerprint']);
            $table->index(['status', 'severity']);
            $table->index('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};
