<?php

namespace App\DTOs;

use DateTimeImmutable;

final readonly class ParsedTransaction
{
    public function __construct(
        public string $reference,
        public int $amount,
        public DateTimeImmutable $date,
        public array $metadata = [],
    ) {}
}
