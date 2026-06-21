<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;

class PreCommitValidationService
{
    /**
     * @return array{passed: bool, messages: array<int, string>}
     */
    public function validate(string $workspace, array $modifiedPhpFiles = []): array
    {
        $messages = [];

        foreach ($modifiedPhpFiles as $file) {
            $path = $workspace.'/'.$file;
            if (! is_file($path)) {
                continue;
            }

            $result = Process::path($workspace)->run(['php', '-l', $path]);
            if (! $result->successful()) {
                $messages[] = "PHP syntax check failed for {$file}: ".trim($result->errorOutput());
            }
        }

        if (is_file($workspace.'/composer.json')) {
            $result = Process::path($workspace)->run(['composer', 'validate', '--no-check-publish']);
            if (! $result->successful()) {
                $messages[] = 'composer validate failed: '.trim($result->errorOutput() ?: $result->output());
            }
        }

        if (is_dir($workspace.'/vendor')) {
            if (is_file($workspace.'/vendor/bin/pint')) {
                $result = Process::path($workspace)->run([$workspace.'/vendor/bin/pint', '--test']);
                if (! $result->successful()) {
                    $messages[] = 'Pint style check failed.';
                }
            }

            if (is_file($workspace.'/vendor/bin/phpunit')) {
                $result = Process::path($workspace)->run([$workspace.'/vendor/bin/phpunit', '--stop-on-failure']);
                if (! $result->successful()) {
                    $messages[] = 'PHPUnit tests failed.';
                }
            }
        } else {
            $messages[] = 'Warning: vendor directory not found; skipped composer/pint/phpunit validations.';
        }

        $failed = collect($messages)->contains(fn (string $msg) => ! str_starts_with($msg, 'Warning:'));

        return [
            'passed' => ! $failed,
            'messages' => $messages,
        ];
    }
}
