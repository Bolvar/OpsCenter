<?php

namespace Tests\Support;

use App\Models\Project;
use App\Services\GitService;

class FakeGitService extends GitService
{
    public function cloneOrUpdate(Project $project): array
    {
        $path = $this->workspacePath($project);
        if (! is_dir($path)) {
            mkdir($path, 0755, true);
            mkdir($path.'/app', 0755, true);
        }

        return ['path' => $path, 'cloned' => true];
    }

    public function checkout(Project $project, string $workspace, ?string $commitHash): string
    {
        $file = $workspace.'/app/Example.php';
        if (! is_file($file)) {
            file_put_contents($file, "<?php\n// line 10\nnull->value;\n");
        }

        return $commitHash ?: ($project->gitlab_default_branch ?: 'main');
    }

    public function prepareAutofixBranch(Project $project, string $workspace): string
    {
        return $project->autofix_branch ?: 'autofix';
    }

    public function applyPatch(string $workspace, string $patch): void
    {
        // Simulate patch by touching a marker file
        file_put_contents($workspace.'/.patch-applied', $patch);
    }

    public function commit(string $workspace, string $message): string
    {
        return 'abc123def456';
    }

    public function pushAutofixBranch(Project $project, string $workspace): string
    {
        return 'Pushed to origin/'.($project->autofix_branch ?: 'autofix').' with --force-with-lease';
    }

    public function getModifiedPhpFiles(string $workspace): array
    {
        return ['app/Example.php'];
    }
}
