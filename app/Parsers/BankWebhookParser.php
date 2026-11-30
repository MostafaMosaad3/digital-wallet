<?php

namespace App\Parsers;

use App\DTOs\ParsedTransaction;

interface BankWebhookParser
{
    public function parse(string $line): ParsedTransaction;
}
