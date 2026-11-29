<?php

namespace Tests\Unit\Pajak;

use App\Repositories\Pajak\PajakRepository;
use App\Services\FileAccessService;
use App\Services\Keuangan\FinanceLedgerService;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Pajak\PajakService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use InvalidArgumentException;

final class PajakServiceTest extends CIUnitTestCase
{
    private PajakService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new PajakService(
            $this->createMock(PajakRepository::class),
            $this->createMock(FileAccessService::class),
            $this->createMock(FinanceLedgerService::class),
            $this->createMock(NotifikasiService::class),
            $this->createMock(ActiveProyekService::class),
            $this->createMock(BaseConnection::class)
        );
    }

    public function testZeroDowntimeShimsExtendCanonicalPajakClasses(): void
    {
        $this->assertTrue(is_subclass_of(
            \App\Controllers\Web\Keuangan\PajakController::class,
            \App\Controllers\Web\Pajak\PajakController::class
        ));
        $this->assertTrue(is_subclass_of(
            \App\Controllers\Api\Keuangan\PajakController::class,
            \App\Controllers\Api\Pajak\PajakController::class
        ));
        $this->assertTrue(is_subclass_of(
            \App\Controllers\Pajak::class,
            \App\Controllers\Api\Pajak\PajakController::class
        ));
        $this->assertTrue(is_subclass_of(
            \App\Services\Keuangan\PajakService::class,
            \App\Services\Pajak\PajakService::class
        ));
        $this->assertTrue(is_subclass_of(
            \App\Services\PajakService::class,
            \App\Services\Pajak\PajakService::class
        ));
        $this->assertTrue(is_subclass_of(
            \App\Repositories\Keuangan\PajakRepository::class,
            \App\Repositories\Pajak\PajakRepository::class
        ));
        $this->assertTrue(is_subclass_of(
            \App\Repositories\PajakRepository::class,
            \App\Repositories\Pajak\PajakRepository::class
        ));

        $this->assertSame('pajak_pph42', PajakService::SOURCE_TYPE_PPH42);
        $this->assertSame('pajak_ppn', PajakService::SOURCE_TYPE_PPN);
        $this->assertSame(PajakService::SOURCE_TYPE_PPH42, PajakRepository::SOURCE_TYPE_PPH42);
        $this->assertSame(PajakService::SOURCE_TYPE_PPN, PajakRepository::SOURCE_TYPE_PPN);
    }

    public function testCleanNumericHandlesIndonesianThousandFormat(): void
    {
        $this->assertSame(1500000.0, $this->service->cleanNumeric('1.500.000'));
        $this->assertSame(1500.0, $this->service->cleanNumeric('1.500'));
        $this->assertSame(250000.0, $this->service->cleanNumeric('250.000'));
        $this->assertSame(1500000.0, $this->service->cleanNumeric('Rp 1.500.000'));
        $this->assertSame(1500000.5, $this->service->cleanNumeric('1.500.000,50'));
        $this->assertSame(1500000.75, $this->service->cleanNumeric('Rp 1.500.000,75'));
    }

    public function testCleanNumericHandlesDotDecimalWithoutMultiplyingBy100(): void
    {
        $this->assertSame(1500000.5, $this->service->cleanNumeric('1500000.50'));
        $this->assertSame(1500000.5, $this->service->cleanNumeric(1500000.50));
        $this->assertSame(1500000.0, $this->service->cleanNumeric('1500000.00'));
        $this->assertSame(12.5, $this->service->cleanNumeric('12.5'));
        $this->assertSame(1500000.5, $this->service->cleanNumeric('1,500,000.50'));
        $this->assertSame(1500000.0, $this->service->cleanNumeric('1,500,000'));
    }

    public function testCleanNumericHandlesCommaDecimal(): void
    {
        $this->assertSame(1500000.5, $this->service->cleanNumeric('1500000,50'));
        $this->assertSame(12.75, $this->service->cleanNumeric('12,75'));
    }

    public function testCleanNumericHandlesEmptyAndNull(): void
    {
        $this->assertSame(0.0, $this->service->cleanNumeric(''));
        $this->assertSame(0.0, $this->service->cleanNumeric('   '));
        $this->assertSame(0.0, $this->service->cleanNumeric(null));
        $this->assertSame(0.0, $this->service->cleanNumeric('-'));
    }

    public function testCleanNumericPreservesNegativeValuesForValidation(): void
    {
        $this->assertSame(-50000.0, $this->service->cleanNumeric(-50000));
        $this->assertSame(-50000.0, $this->service->cleanNumeric('-50000'));
        $this->assertSame(-1500000.0, $this->service->cleanNumeric('-1.500.000'));
        $this->assertSame(-1500000.5, $this->service->cleanNumeric('-1.500.000,50'));
        $this->assertSame(-1500000.5, $this->service->cleanNumeric('-1500000.50'));
    }

    public function testNormalizeDateConvertsEmptyAndZeroDateToNull(): void
    {
        $this->assertNull($this->service->normalizeDate(null));
        $this->assertNull($this->service->normalizeDate(''));
        $this->assertNull($this->service->normalizeDate('   '));
        $this->assertNull($this->service->normalizeDate('0000-00-00'));
        $this->assertSame('2026-11-28', $this->service->normalizeDate('2026-11-28'));
        $this->assertSame('2026-11-28', $this->service->normalizeDate(' 2026-11-28 '));
    }

    public function testNormalizeDateRejectsInvalidFormat(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->normalizeDate('28-11-2026');
    }

    public function testNormalizeDateRejectsImpossibleCalendarDate(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->normalizeDate('2026-02-30');
    }

    public function testNormalizeNullableInt(): void
    {
        $this->assertNull($this->service->normalizeNullableInt(null));
        $this->assertNull($this->service->normalizeNullableInt(''));
        $this->assertNull($this->service->normalizeNullableInt('   '));
        $this->assertNull($this->service->normalizeNullableInt(0));
        $this->assertNull($this->service->normalizeNullableInt('0'));
        $this->assertNull($this->service->normalizeNullableInt(-5));
        $this->assertNull($this->service->normalizeNullableInt('abc'));

        $this->assertSame(1, $this->service->normalizeNullableInt(1));
        $this->assertSame(2, $this->service->normalizeNullableInt('2'));
        $this->assertSame(15, $this->service->normalizeNullableInt(' 15 '));
    }

    public function testNormalizeNullableString(): void
    {
        $this->assertNull($this->service->normalizeNullableString(null));
        $this->assertNull($this->service->normalizeNullableString(''));
        $this->assertNull($this->service->normalizeNullableString('   '));
        $this->assertSame('NTPN-12345', $this->service->normalizeNullableString('  NTPN-12345  '));
    }
}
