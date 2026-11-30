<?php

namespace Tests\Unit;

use App\Enums\Bank;
use App\Parsers\BankParserFactory;
use PHPUnit\Framework\TestCase;

class BankParserTest extends TestCase
{
    public function test_it_parses_a_paytech_line(): void
    {
        $transaction = (new BankParserFactory)->make(Bank::PayTech)
            ->parse('20250615156,50#202506159000001#note/debt payment march/internal_reference/A462JE81');

        $this->assertSame('202506159000001', $transaction->reference);
        $this->assertSame(15650, $transaction->amount);
        $this->assertSame('2025-06-15', $transaction->date->format('Y-m-d'));
        $this->assertSame(['note' => 'debt payment march', 'internal_reference' => 'A462JE81'], $transaction->metadata);
    }

    public function test_it_parses_an_acme_line(): void
    {
        $transaction = (new BankParserFactory)->make(Bank::Acme)
            ->parse('156,50//202506159000001//20250615');

        $this->assertSame('202506159000001', $transaction->reference);
        $this->assertSame(15650, $transaction->amount);
        $this->assertSame('2025-06-15', $transaction->date->format('Y-m-d'));
        $this->assertSame([], $transaction->metadata);
    }
}
