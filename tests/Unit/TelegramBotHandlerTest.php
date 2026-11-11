<?php

namespace Tests\Unit;

use App\Services\TelegramBotHandler;
use App\Services\TelegramService;
use PHPUnit\Framework\TestCase;

class TelegramBotHandlerTest extends TestCase
{
    protected TelegramBotHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = new TelegramBotHandler(new TelegramService('dummy-token'));
    }

    public function test_it_parses_plain_numbers(): void
    {
        $this->assertSame(50000.0, $this->handler->parseAmount('50000'));
        $this->assertSame(1000000.0, $this->handler->parseAmount('1000000'));
    }

    public function test_it_parses_amounts_with_k_and_rb(): void
    {
        $this->assertSame(50000.0, $this->handler->parseAmount('50k'));
        $this->assertSame(150000.0, $this->handler->parseAmount('150rb'));
        $this->assertSame(25000.0, $this->handler->parseAmount('25ribu'));
    }

    public function test_it_parses_amounts_with_jt_and_m(): void
    {
        $this->assertSame(1000000.0, $this->handler->parseAmount('1jt'));
        $this->assertSame(1500000.0, $this->handler->parseAmount('1.5jt'));
        $this->assertSame(2500000.0, $this->handler->parseAmount('2,5jt'));
        $this->assertSame(3000000.0, $this->handler->parseAmount('3m'));
        $this->assertSame(5000000.0, $this->handler->parseAmount('5juta'));
    }

    public function test_it_parses_amounts_with_rp_prefix_and_separators(): void
    {
        $this->assertSame(50000.0, $this->handler->parseAmount('Rp 50.000'));
        $this->assertSame(1250000.0, $this->handler->parseAmount('Rp. 1.250.000'));
        $this->assertSame(75000.0, $this->handler->parseAmount('rp75k'));
    }

    public function test_it_returns_null_for_invalid_numbers(): void
    {
        $this->assertNull($this->handler->parseAmount('bukan_angka'));
        $this->assertNull($this->handler->parseAmount(''));
    }

    public function test_it_formats_rupiah_correctly(): void
    {
        $this->assertSame('Rp 50.000', $this->handler->formatRupiah(50000));
        $this->assertSame('Rp 1.500.000', $this->handler->formatRupiah(1500000));
    }
}
