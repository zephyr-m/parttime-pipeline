<?php

namespace App\Support\Ai\Triage;

class AiTriageSuggestion
{
    public function __construct(
        public readonly string $suggestedStatus,
        public readonly int $confidence,
        public readonly string $reason,
        public readonly ?string $title = null,
        public readonly ?string $clientName = null,
        public readonly ?string $format = null,
        public readonly ?string $rateType = null,
        public readonly ?int $rateAmount = null,
        public readonly ?string $currency = null,
        public readonly ?string $urgency = null,
        public readonly ?string $nextAction = null,
        public readonly ?string $notes = null,
        public readonly array $extracted = [],
    ) {}

    public function toArray(): array
    {
        return [
            'suggested_status' => $this->suggestedStatus,
            'confidence' => $this->confidence,
            'reason' => $this->reason,
            'title' => $this->title,
            'client_name' => $this->clientName,
            'format' => $this->format,
            'rate_type' => $this->rateType,
            'rate_amount' => $this->rateAmount,
            'currency' => $this->currency,
            'urgency' => $this->urgency,
            'next_action' => $this->nextAction,
            'notes' => $this->notes,
            'extracted' => $this->extracted,
        ];
    }
}
