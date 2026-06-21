<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('gitlab_url')->nullable()->after('is_active');
            $table->string('gitlab_project_id')->nullable()->after('gitlab_url');
            $table->string('gitlab_repository_url')->nullable()->after('gitlab_project_id');
            $table->string('gitlab_default_branch')->default('main')->after('gitlab_repository_url');
            $table->text('gitlab_token_encrypted')->nullable()->after('gitlab_default_branch');
            $table->string('autofix_branch')->default('autofix')->after('gitlab_token_encrypted');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn([
                'gitlab_url',
                'gitlab_project_id',
                'gitlab_repository_url',
                'gitlab_default_branch',
                'gitlab_token_encrypted',
                'autofix_branch',
            ]);
        });
    }
};
