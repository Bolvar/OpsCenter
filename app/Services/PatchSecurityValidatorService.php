<?php

namespace App\Services;

use App\Models\ProjectAutomationSetting;

class PatchSecurityValidatorService
{
    /**
     * @return array{valid: bool, reason: string|null}
     */
    public function validate(string $patch, ?ProjectAutomationSetting $settings = null): array
    {
        if (blank($patch)) {
            return ['valid' => false, 'reason' => 'Patch is empty.'];
        }

        $blockedPaths = $settings?->blockedPaths() ?? config('opscenter.patch.blocked_paths', []);
        $allowedPaths = $settings?->allowedPaths();

        $files = $this->extractModifiedFiles($patch);
        if ($files === []) {
            return ['valid' => false, 'reason' => 'Patch does not modify any files.'];
        }

        foreach ($files as $file) {
            if ($this->matchesAnyPattern($file, $blockedPaths)) {
                return ['valid' => false, 'reason' => "Patch modifies blocked file: {$file}"];
            }

            if ($allowedPaths !== null && ! $this->matchesAnyPattern($file, $allowedPaths)) {
                return ['valid' => false, 'reason' => "Patch modifies file outside allowed paths: {$file}"];
            }
        }

        if ($this->hasMassDeletion($patch)) {
            return ['valid' => false, 'reason' => 'Patch contains excessive deletions.'];
        }

        if ($this->hasSuspiciousShellCommands($patch)) {
            return ['valid' => false, 'reason' => 'Patch contains suspicious shell commands.'];
        }

        if ($this->hasCriticalConfigChanges($patch, $files)) {
            return ['valid' => false, 'reason' => 'Patch modifies critical configuration.'];
        }

        return ['valid' => true, 'reason' => null];
    }

    /**
     * @return array<int, string>
     */
    private function extractModifiedFiles(string $patch): array
    {
        preg_match_all('/^\+\+\+ b\/(.+)$/m', $patch, $matches);

        return array_values(array_unique(array_map('trim', $matches[1] ?? [])));
    }

    /**
     * @param  array<int, string>  $patterns
     */
    private function matchesAnyPattern(string $path, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            $regex = '/^'.str_replace('\*', '.*', preg_quote($pattern, '/')).'$/i';
            if (preg_match($regex, $path)) {
                return true;
            }
        }

        return false;
    }

    private function hasMassDeletion(string $patch): bool
    {
        $deletions = preg_match_all('/^-(?!-)(.*)$/m', $patch);

        return $deletions > config('opscenter.patch.max_deletion_lines', 200);
    }

    private function hasSuspiciousShellCommands(string $patch): bool
    {
        foreach (config('opscenter.patch.suspicious_shell_patterns', []) as $pattern) {
            if (preg_match($pattern, $patch)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $files
     */
    private function hasCriticalConfigChanges(string $patch, array $files): bool
    {
        $critical = ['composer.json', 'package.json', 'artisan', 'bootstrap/app.php'];
        foreach ($files as $file) {
            foreach ($critical as $name) {
                if (str_ends_with($file, $name) && str_contains($patch, '-')) {
                    return true;
                }
            }
        }

        return false;
    }
}
