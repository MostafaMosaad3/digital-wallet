<?php

namespace App\Parsers;

use App\DTOs\ParsedTransaction;
use DateTimeImmutable;
use InvalidArgumentException;

class PayTechParser implements BankWebhookParser
{
    public function parse(string $line): ParsedTransaction
    {
        if (! preg_match('/^(\d{8})(\d{1,15},\d{2})#([^#]{1,64})(?:#(.*))?$/', trim($line), $matches)) {
            throw new InvalidArgumentException("Invalid PayTech line: {$line}");
        }

        $date = new DateTimeImmutable($matches[1]);

        if ($date->format('Ymd') !== $matches[1]) {
            throw new InvalidArgumentException("Invalid PayTech date: {$line}");
        }

        return new ParsedTransaction(
            reference: $matches[3],
            amount: (int) str_replace(',', '', $matches[2]),
            date: $date,
            metadata: $this->metadata($matches[4] ?? ''),
        );
    }

    private function metadata(string $pairs): array
    {
        $metadata = [];

        foreach (array_chunk(explode('/', $pairs), 2) as $pair) {
            if (count($pair) === 2) {
                $metadata[$pair[0]] = $pair[1];
            }
        }

        return $metadata;
    }
}
