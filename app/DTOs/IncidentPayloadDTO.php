<?php

namespace App\DTOs;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentType;
use Carbon\Carbon;

readonly class IncidentPayloadDTO
{
    /**
     * @param  array<string, mixed>|null  $context
     */
    public function __construct(
        public string $environment,
        public IncidentType $type,
        public ?string $category,
        public IncidentSeverity $severity,
        public ?string $module,
        public ?string $operation,
        public string $message,
        public ?string $exceptionClass,
        public ?string $file,
        public ?int $line,
        public ?string $stackTrace,
        public ?array $context,
        public ?string $requestId,
        public ?string $correlationId,
        public ?string $commitHash,
        public Carbon $occurredAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            environment: $data['environment'],
            type: IncidentType::from($data['type']),
            category: $data['category'] ?? null,
            severity: IncidentSeverity::from($data['severity']),
            module: $data['module'] ?? null,
            operation: $data['operation'] ?? null,
            message: $data['message'],
            exceptionClass: $data['exception_class'] ?? null,
            file: $data['file'] ?? null,
            line: isset($data['line']) ? (int) $data['line'] : null,
            stackTrace: $data['stack_trace'] ?? null,
            context: $data['context'] ?? null,
            requestId: $data['request_id'] ?? null,
            correlationId: $data['correlation_id'] ?? null,
            commitHash: $data['commit_hash'] ?? null,
            occurredAt: Carbon::parse($data['occurred_at']),
        );
    }
}
