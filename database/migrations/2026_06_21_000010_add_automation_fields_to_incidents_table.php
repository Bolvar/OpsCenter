<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->timestamp('last_analyzed_at')->nullable()->after('last_seen_at');
            $table->string('last_analysis_commit_hash')->nullable()->after('last_analyzed_at');
            $table->string('autofix_branch')->nullable()->after('last_analysis_commit_hash');
            $table->string('autofix_commit_hash')->nullable()->after('autofix_branch');
            $table->text('autofix_push_result')->nullable()->after('autofix_commit_hash');
        });

        $statusMap = [
            'triaged' => 'new',
            'in_analysis' => 'analyzing',
            'fix_proposed' => 'analyzed',
            'approved' => 'autofix_queued',
            'testing' => 'autofix_applying',
        ];

        foreach ($statusMap as $old => $new) {
            DB::table('incidents')->where('status', $old)->update(['status' => $new]);
        }
    }

    public function down(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->dropColumn([
                'last_analyzed_at',
                'last_analysis_commit_hash',
                'autofix_branch',
                'autofix_commit_hash',
                'autofix_push_result',
            ]);
        });
    }
};
