<?php

namespace App\Parsers;

use App\DTOs\ParsedTransaction;
use DateTimeImmutable;
use InvalidArgumentException;

class AcmeParser implements BankWebhookParser
{
    public function parse(string $line): ParsedTransaction
    {
        if (! preg_match('#^(\d{1,15},\d{2})//([^/]{1,64})//(\d{8})$#', trim($line), $matches)) {
            throw new InvalidArgumentException("Invalid Acme line: {$line}");
        }

        $date = new DateTimeImmutable($matches[3]);

        if ($date->format('Ymd') !== $matches[3]) {
            throw new InvalidArgumentException("Invalid Acme date: {$line}");
        }

        return new ParsedTransaction(
            reference: $matches[2],
            amount: (int) str_replace(',', '', $matches[1]),
            date: $date,
        );
    }
}
