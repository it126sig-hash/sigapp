<?php

use App\Services\MkdtFinancialBreakdownService;
use CodeIgniter\Test\CIUnitTestCase;

final class MkdtFinancialBreakdownServiceTest extends CIUnitTestCase
{
    private MkdtFinancialBreakdownService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MkdtFinancialBreakdownService();
    }

    public function testTargetsSeparateUmAdmAndOtherCosts(): void
    {
        $targets = $this->service->targets([
            'harga_uang_muka' => 10_000_000,
            'harga_diskon_uang_muka' => 1_000_000,
            'harga_sbum' => 2_000_000,
            'harga_administrasi' => 500_000,
            'harga_bphtb' => 1_000_000,
            'harga_biaya_proses' => 2_000_000,
            'harga_ppn' => 3_000_000,
            'harga_penambahan' => 4_000_000,
            'harga_penambahan_tanah' => 5_000_000,
            'harga_kpr' => 100_000_000,
            'harga_kpr_acc' => 90_000_000,
        ]);

        $this->assertSame(7_000_000.0, $targets['um']);
        $this->assertSame(500_000.0, $targets['adm']);
        $this->assertSame(25_000_000.0, $targets['bb']);
        $this->assertArrayNotHasKey('Booking Fee', $targets['components']);
    }

    public function testUmNeverBecomesNegative(): void
    {
        $targets = $this->service->targets([
            'harga_uang_muka' => 1_000_000,
            'harga_diskon_uang_muka' => 750_000,
            'harga_sbum' => 500_000,
        ]);
        $this->assertSame(0.0, $targets['um']);
    }

    public function testTurunKprIsZeroWhenAccIsZero(): void
    {
        $this->assertSame(0.0, $this->service->validTurunKpr([
            'harga_kpr' => 159_500_000,
            'harga_kpr_acc' => 0,
        ]));
        $this->assertSame(9_500_000.0, $this->service->validTurunKpr([
            'harga_kpr' => 159_500_000,
            'harga_kpr_acc' => 150_000_000,
        ]));
    }

    public function testAllInUsesAllInAmountWhenComponentsDiffer(): void
    {
        $this->service->validateContractAndSchedule([
            'is_allin' => 1,
            'harga_allin' => 15_000_000,
            'harga_uang_muka' => 10_000_000,
        ], [
            'nominal' => ['5,000,000', '10,000,000'],
        ]);

        $this->addToAssertionCount(1);
    }

    public function testAllInRejectsScheduleThatDoesNotMatchAllInAmount(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('harga all in');

        $this->service->validateContractAndSchedule([
            'is_allin' => 1,
            'harga_allin' => 15_000_000,
            'harga_uang_muka' => 10_000_000,
        ], [
            'nominal' => [10_000_000],
        ]);
    }

    public function testNonAllInRejectsScheduleThatDoesNotMatchComponents(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('total komponen efektif MKDT');

        $this->service->validateContractAndSchedule([
            'is_allin' => 0,
            'harga_uang_muka' => 10_000_000,
        ], [
            'nominal' => [9_000_000],
        ]);
    }

    public function testBookingFeeIsExcludedFromScheduleTarget(): void
    {
        $this->service->validateContractAndSchedule([
            'is_allin' => 0,
            'harga_uang_muka' => 10_000_000,
            'booking_fee' => 2_000_000,
        ], [
            'nominal' => [10_000_000],
        ]);

        $this->addToAssertionCount(1);
    }

    public function testZeroTargetAndZeroPaymentIsZeroPercent(): void
    {
        $this->assertSame(
            ['label' => '0%', 'status' => 'normal', 'percentage' => 0],
            $this->service->progress(0, 0)
        );
    }

    public function testPaymentWithoutTargetNeedsReconciliation(): void
    {
        $this->assertSame('reconcile', $this->service->progress(0, 100_000)['status']);
    }

    public function testPercentageAboveOneHundredIsNotCapped(): void
    {
        $progress = $this->service->progress(1_000_000, 1_250_000);
        $this->assertSame('125%', $progress['label']);
        $this->assertSame('overpaid', $progress['status']);
    }

    public function testTargetsTrackNegativeUmRawAndNetPayableTotal(): void
    {
        $targets = $this->service->targets([
            'harga_uang_muka' => 1_000_000,
            'harga_diskon_uang_muka' => 0,
            'harga_sbum' => 2_000_000,
            'harga_administrasi' => 3_000_000,
            'harga_bphtb' => 3_000_000,
        ]);

        $this->assertSame(0.0, $targets['um']);
        $this->assertSame(-1_000_000.0, $targets['um_raw']);
        $this->assertSame(1_000_000.0, $targets['um_surplus']);
        $this->assertSame(3_000_000.0, $targets['adm']);
        $this->assertSame(3_000_000.0, $targets['bb']);
        $this->assertSame(5_000_000.0, $targets['total']);
    }

    public function testNonAllInScheduleAcceptsNetPayableTotalWhenUmIsNegative(): void
    {
        $this->service->validateContractAndSchedule([
            'is_allin' => 0,
            'harga_uang_muka' => 1_000_000,
            'harga_sbum' => 2_000_000,
            'harga_administrasi' => 3_000_000,
            'harga_bphtb' => 3_000_000,
        ], [
            'nominal' => [5_000_000],
        ]);

        $this->addToAssertionCount(1);
    }

    public function testUmProgressHandlesZeroAndNegativeUmAsHundredPercentWhenUnpaid(): void
    {
        $this->assertSame(
            ['label' => '100%', 'status' => 'normal', 'percentage' => 100],
            $this->service->umProgress(0.0, 0.0)
        );
        $this->assertSame(
            ['label' => '100%', 'status' => 'normal', 'percentage' => 100],
            $this->service->umProgress(-1_000_000.0, 0.0)
        );
        $this->assertSame(
            'reconcile',
            $this->service->umProgress(0.0, 100_000.0)['status']
        );
        $this->assertSame(
            'reconcile',
            $this->service->umProgress(-1_000_000.0, 100_000.0)['status']
        );
        $this->assertSame(
            ['label' => '50%', 'status' => 'normal', 'percentage' => 50],
            $this->service->umProgress(2_000_000.0, 1_000_000.0)
        );
    }

    public function testPosisiKonsumenProgressKprWithNegativeUmSurplusCompensation(): void
    {
        $base = [
            'is_kpr' => 1,
            'um_raw' => -1_000_000,
            'adm' => 3_000_000,
            'bb' => 3_000_000,
            'total_um' => 0,
        ];

        $case1 = $this->service->posisiKonsumenProgress($base + ['total_adm' => 2_000_000, 'total_bb' => 3_000_000]);
        $this->assertSame(100, $case1['um']['percentage']);
        $this->assertSame(100, $case1['adm']['percentage']);
        $this->assertSame(100, $case1['bb']['percentage']);

        $case2 = $this->service->posisiKonsumenProgress($base + ['total_adm' => 3_000_000, 'total_bb' => 2_000_000]);
        $this->assertSame(100, $case2['um']['percentage']);
        $this->assertSame(100, $case2['adm']['percentage']);
        $this->assertSame(100, $case2['bb']['percentage']);

        $case3 = $this->service->posisiKonsumenProgress($base + ['total_adm' => 2_500_000, 'total_bb' => 2_500_000]);
        $this->assertSame(100, $case3['um']['percentage']);
        $this->assertSame(100, $case3['adm']['percentage']);
        $this->assertSame(100, $case3['bb']['percentage']);

        $case4 = $this->service->posisiKonsumenProgress($base + ['total_adm' => 0, 'total_bb' => 0]);
        $this->assertSame(100, $case4['um']['percentage']);
        $this->assertSame(0, $case4['adm']['percentage']);
        $this->assertSame(0, $case4['bb']['percentage']);

        $case5 = $this->service->posisiKonsumenProgress($base + ['total_adm' => 2_000_000, 'total_bb' => 0]);
        $this->assertSame(100, $case5['um']['percentage']);
        $this->assertSame(100, $case5['adm']['percentage']);
        $this->assertSame(0, $case5['bb']['percentage']);

        $caseFullSurplus = $this->service->posisiKonsumenProgress([
            'is_kpr' => 1,
            'um_raw' => -6_000_000,
            'adm' => 3_000_000,
            'bb' => 3_000_000,
            'total_um' => 0,
            'total_adm' => 0,
            'total_bb' => 0,
        ]);
        $this->assertSame(100, $caseFullSurplus['um']['percentage']);
        $this->assertSame(100, $caseFullSurplus['adm']['percentage']);
        $this->assertSame(100, $caseFullSurplus['bb']['percentage']);
    }

    public function testPosisiKonsumenProgressTunaiWithNegativeUm(): void
    {
        $tunai = $this->service->posisiKonsumenProgress([
            'is_kpr' => 0,
            'um_raw' => -1_000_000,
            'adm' => 3_000_000,
            'bb' => 3_000_000,
            'total_um' => 0,
            'total_adm' => 2_000_000,
            'total_bb' => 3_000_000,
        ]);

        $this->assertSame(100, $tunai['tunai']['percentage']);
        $this->assertNull($tunai['um']);
        $this->assertNull($tunai['adm']);
        $this->assertNull($tunai['bb']);
    }
}
