<?php

namespace App\DTOs;

use App\Models\Incident;
use App\Models\IncidentOccurrence;

readonly class IncidentIngestionResultDTO
{
    public function __construct(
        public Incident $incident,
        public IncidentOccurrence $occurrence,
        public bool $grouped,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'success' => true,
            'incident_id' => $this->incident->id,
            'occurrence_id' => $this->occurrence->id,
            'status' => $this->incident->status->value,
            'grouped' => $this->grouped,
        ];
    }
}
