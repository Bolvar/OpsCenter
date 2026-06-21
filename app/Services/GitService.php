<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class GitService
{
    /**
     * @return array{path: string, cloned: bool}
     */
    public function cloneOrUpdate(Project $project): array
    {
        $workspace = $this->workspacePath($project);
        File::ensureDirectoryExists(dirname($workspace));

        if (! is_dir($workspace.'/.git')) {
            $this->runGit(['clone', $this->authenticatedUrl($project), $workspace], null);

            return ['path' => $workspace, 'cloned' => true];
        }

        $this->runGit(['fetch', 'origin'], $workspace);
        $this->runGit(['remote', 'set-url', 'origin', $this->authenticatedUrl($project)], $workspace);

        return ['path' => $workspace, 'cloned' => false];
    }

    public function checkout(Project $project, string $workspace, ?string $commitHash): string
    {
        $branch = $project->gitlab_default_branch ?: 'main';

        if ($commitHash) {
            $this->runGit(['checkout', '--detach', $commitHash], $workspace);

            return $commitHash;
        }

        $this->runGit(['checkout', $branch], $workspace);
        $this->runGit(['pull', 'origin', $branch], $workspace);

        return $branch;
    }

    public function prepareAutofixBranch(Project $project, string $workspace): string
    {
        $autofixBranch = $project->autofix_branch ?: 'autofix';
        $baseBranch = $project->gitlab_default_branch ?: 'main';

        $this->assertBranchAllowed($autofixBranch);

        $exists = $this->branchExistsRemotely($workspace, $autofixBranch);

        if ($exists) {
            $this->runGit(['checkout', $autofixBranch], $workspace);
            $this->runGit(['pull', '--rebase', 'origin', $autofixBranch], $workspace);
        } else {
            $this->runGit(['checkout', $baseBranch], $workspace);
            $this->runGit(['pull', 'origin', $baseBranch], $workspace);
            $this->runGit(['checkout', '-B', $autofixBranch], $workspace);
        }

        return $autofixBranch;
    }

    public function applyPatch(string $workspace, string $patch): void
    {
        $patchFile = $workspace.'/.opscenter-patch.diff';
        file_put_contents($patchFile, $patch);

        try {
            $this->runGit(['apply', '--whitespace=nowarn', $patchFile], $workspace);
        } finally {
            @unlink($patchFile);
        }
    }

    public function commit(string $workspace, string $message): string
    {
        $this->runGit(['add', '-A'], $workspace);
        $this->runGit(['commit', '-m', $message], $workspace);

        $result = $this->runGit(['rev-parse', 'HEAD'], $workspace);

        return trim($result);
    }

    public function pushAutofixBranch(Project $project, string $workspace): string
    {
        $branch = $project->autofix_branch ?: 'autofix';
        $this->assertBranchAllowed($branch);

        $this->runGit(['push', 'origin', $branch, '--force-with-lease'], $workspace);

        return "Pushed to origin/{$branch} with --force-with-lease";
    }

    public function getModifiedPhpFiles(string $workspace): array
    {
        $output = $this->runGit(['diff', '--name-only', 'HEAD'], $workspace);
        if (trim($output) === '') {
            $output = $this->runGit(['diff', '--cached', '--name-only'], $workspace);
        }

        return array_values(array_filter(
            array_map('trim', explode("\n", trim($output))),
            fn (string $file) => str_ends_with($file, '.php'),
        ));
    }

    public function workspacePath(Project $project): string
    {
        return rtrim(config('opscenter.git.workspace_path'), '/').'/'.$project->id;
    }

    private function authenticatedUrl(Project $project): string
    {
        $url = $project->gitlab_repository_url;
        if ($url === null) {
            throw new RuntimeException('GitLab repository URL is not configured.');
        }

        $token = $project->getGitlabToken();
        if ($token === null) {
            return $url;
        }

        $parsed = parse_url($url);
        if ($parsed === false || ! isset($parsed['host'])) {
            return $url;
        }

        $scheme = $parsed['scheme'] ?? 'https';
        $host = $parsed['host'];
        $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';
        $path = $parsed['path'] ?? '';
        $user = urlencode('oauth2');
        $pass = urlencode($token);

        return "{$scheme}://{$user}:{$pass}@{$host}{$port}{$path}";
    }

    private function branchExistsRemotely(string $workspace, string $branch): bool
    {
        try {
            $this->runGit(['rev-parse', '--verify', "origin/{$branch}"], $workspace);

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    private function assertBranchAllowed(string $branch): void
    {
        $protected = config('opscenter.git.protected_branches', []);
        if (in_array(strtolower($branch), array_map('strtolower', $protected), true)) {
            throw new RuntimeException("Branch '{$branch}' is protected and cannot be used for autofix.");
        }
    }

    private function runGit(array $command, ?string $workspace): string
    {
        $process = Process::path($workspace ?? base_path())
            ->run(array_merge(['git'], $command));

        if (! $process->successful()) {
            throw new RuntimeException(trim($process->errorOutput() ?: $process->output()));
        }

        return $process->output();
    }
}
