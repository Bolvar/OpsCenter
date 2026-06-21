<?php

namespace App\Services;

use App\DTOs\CodeContextDTO;
use App\Models\Incident;

class CodeContextExtractorService
{
    private const CONTEXT_LINES = 15;

    public function extract(string $workspacePath, Incident $incident): CodeContextDTO
    {
        $relativeFile = ltrim($incident->file ?? '', '/');
        $absolutePath = $workspacePath.'/'.$relativeFile;
        $targetLine = (int) ($incident->line ?? 1);

        if (! is_file($absolutePath)) {
            return new CodeContextDTO(
                targetFile: $relativeFile,
                targetLine: $targetLine,
                snippet: "File not found in repository: {$relativeFile}",
                metadata: ['found' => false],
            );
        }

        $lines = file($absolutePath, FILE_IGNORE_NEW_LINES);
        $start = max(0, $targetLine - self::CONTEXT_LINES - 1);
        $end = min(count($lines), $targetLine + self::CONTEXT_LINES);
        $snippetLines = [];

        for ($i = $start; $i < $end; $i++) {
            $lineNumber = $i + 1;
            $marker = $lineNumber === $targetLine ? '>>>' : '   ';
            $snippetLines[] = sprintf('%s %4d | %s', $marker, $lineNumber, $lines[$i] ?? '');
        }

        return new CodeContextDTO(
            targetFile: $relativeFile,
            targetLine: $targetLine,
            snippet: implode("\n", $snippetLines),
            metadata: [
                'found' => true,
                'start_line' => $start + 1,
                'end_line' => $end,
            ],
        );
    }
}
