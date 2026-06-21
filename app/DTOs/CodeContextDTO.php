<?php

namespace App\DTOs;

readonly class CodeContextDTO
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public string $targetFile,
        public int $targetLine,
        public string $snippet,
        public array $metadata = [],
    ) {}

    public function toStorageString(): string
    {
        return json_encode([
            'target_file' => $this->targetFile,
            'target_line' => $this->targetLine,
            'snippet' => $this->snippet,
            'metadata' => $this->metadata,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
