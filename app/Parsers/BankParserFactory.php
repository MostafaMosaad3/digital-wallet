<?php

namespace App\Parsers;

use App\Enums\Bank;

class BankParserFactory
{
    public function make(Bank $bank): BankWebhookParser
    {
        return match ($bank) {
            Bank::PayTech => new PayTechParser,
            Bank::Acme => new AcmeParser,
        };
    }
}
