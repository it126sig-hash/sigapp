<?php

use App\Services\SiteplanVisualStatusService;
use CodeIgniter\Test\CIUnitTestCase;

final class SiteplanVisualStatusServiceTest extends CIUnitTestCase
{
    private SiteplanVisualStatusService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SiteplanVisualStatusService();
    }

    public function testMkdtUsesLatestMilestoneAndBatalOnlyChangesMkdtRow(): void
    {
        $rows = $this->service->buildRows($this->activeFinance([
            'status_mkdt' => 'Batal',
            'is_batal' => 1,
            'akad' => 1,
            'progres_bangunan' => 50,
            'is_lunas' => 1,
        ]));

        $this->assertSame('Batal', $rows[0]['segments'][0]['config_name']);
        $this->assertSame('Pembangunan', $rows[1]['segments'][0]['config_name']);
        $this->assertSame('Lunas', $rows[2]['segments'][0]['config_name']);
    }

    /**
     * @dataProvider mkdtMilestoneProvider
     */
    public function testMkdtMilestoneResolution(array $data, string $expected): void
    {
        $rows = $this->service->buildRows((object) $data);

        $this->assertSame($expected, $rows[0]['segments'][0]['config_name']);
    }

    public static function mkdtMilestoneProvider(): array
    {
        return [
            'default' => [[], 'Def'],
            'invalid date' => [['booking_tgl' => '2026-02-30'], 'Def'],
            'booking' => [['booking_tgl' => '2026-01-01'], 'Booking'],
            'wawancara' => [['booking_tgl' => '2026-01-01', 'wawancara' => 1], 'Wawancara'],
            'sp3k' => [['wawancara' => 1, 'sp3k_tgl' => '2026-02-01'], 'SP3K'],
            'akad indent promotes to akad milestone' => [['sp3k' => 1, 'akad_indent' => 1], 'Akad'],
            'akad' => [['akad_indent' => 1, 'status_mkdt' => 'Akad'], 'Akad'],
        ];
    }

    /**
     * @dataProvider mkdtAkadIndentMarkerProvider
     */
    public function testMkdtAkadIndentUsesAkadMilestoneAndMarker(array $data, string $expected): void
    {
        $rows = $this->service->buildRows((object) array_merge($data, ['akad_indent' => 1]));

        $this->assertSame($expected, $rows[0]['segments'][0]['config_name']);
        $this->assertSame(
            [['config_name' => 'Akad Indent', 'position' => 0.5]],
            $rows[0]['markers']
        );
    }

    public static function mkdtAkadIndentMarkerProvider(): array
    {
        return [
            'default' => [[], 'Akad'],
            'booking' => [['booking_tgl' => '2026-01-01'], 'Akad'],
            'wawancara' => [['wawancara' => 1], 'Akad'],
            'sp3k subsidi' => [['sp3k' => 1, 'is_subsidi' => 1], 'Akad Subsidi'],
            'sp3k komersil' => [['sp3k' => 1, 'is_subsidi' => 0], 'Akad Komersil'],
            'akad' => [['status_mkdt' => 'Akad'], 'Akad'],
        ];
    }

    public function testAkadAjbWithAkadIndentProducesAkadMilestoneWithoutMarker(): void
    {
        $rows = $this->service->buildRows((object) [
            'akad' => 1,
            'akad_indent' => 1,
            'is_subsidi' => 1,
        ]);

        $this->assertSame('Akad Subsidi', $rows[0]['segments'][0]['config_name']);
        $this->assertSame([], $rows[0]['markers']);
    }

    public function testAkadAjbWithoutAkadIndentProducesAkadMilestoneWithoutMarker(): void
    {
        $rows = $this->service->buildRows((object) [
            'akad' => 1,
            'akad_indent' => 0,
            'is_subsidi' => 0,
        ]);

        $this->assertSame('Akad Komersil', $rows[0]['segments'][0]['config_name']);
        $this->assertSame([], $rows[0]['markers']);
    }

    public function testAkadAjbByDateWithAkadIndentProducesAkadMilestoneWithoutMarker(): void
    {
        $rows = $this->service->buildRows((object) [
            'akad_tgl' => '2026-03-01',
            'akad_indent' => 1,
            'is_subsidi' => 1,
        ]);

        $this->assertSame('Akad Subsidi', $rows[0]['segments'][0]['config_name']);
        $this->assertSame([], $rows[0]['markers']);
    }

    public function testMkdtAkadIndentMarkerIsHiddenForCancelledStatus(): void
    {
        $rows = $this->service->buildRows((object) [
            'status_mkdt' => 'Batal',
            'is_batal' => 1,
            'akad_indent' => 1,
        ]);

        $this->assertSame('Batal', $rows[0]['segments'][0]['config_name']);
        $this->assertSame([], $rows[0]['markers']);
    }

    public function testMkdtWithoutAkadIndentHasNoMarker(): void
    {
        $rows = $this->service->buildRows((object) ['sp3k' => 1]);

        $this->assertSame([], $rows[0]['markers']);
    }

    /**
     * @dataProvider mkdtMarketVariantProvider
     */
    public function testMkdtMilestonesUsePricelistMarketVariant(array $data, string $expected): void
    {
        $rows = $this->service->buildRows((object) $data);

        $this->assertSame($expected, $rows[0]['segments'][0]['config_name']);
    }

    public static function mkdtMarketVariantProvider(): array
    {
        return [
            'booking subsidi' => [['booking_tgl' => '2026-01-01', 'is_subsidi' => 1], 'Booking Subsidi'],
            'booking komersil' => [['booking_tgl' => '2026-01-01', 'is_subsidi' => 0], 'Booking Komersil'],
            'wawancara subsidi' => [['wawancara' => 1, 'is_subsidi' => 1], 'Wawancara Subsidi'],
            'wawancara komersil' => [['wawancara' => 1, 'is_subsidi' => 0], 'Wawancara Komersil'],
            'sp3k subsidi' => [['sp3k' => 1, 'is_subsidi' => 1], 'SP3K Subsidi'],
            'sp3k komersil' => [['sp3k' => 1, 'is_subsidi' => 0], 'SP3K Komersil'],
            'akad subsidi' => [['akad' => 1, 'is_subsidi' => 1], 'Akad Subsidi'],
            'akad komersil' => [['akad' => 1, 'is_subsidi' => 0], 'Akad Komersil'],
        ];
    }

    public function testDefBatalAndUnknownMarketTypeRemainUnsuffixed(): void
    {
        $defaultRows = $this->service->buildRows((object) ['is_subsidi' => 1]);
        $cancelledRows = $this->service->buildRows((object) ['status_mkdt' => 'Batal', 'is_subsidi' => 0]);
        $unknownRows = $this->service->buildRows((object) ['booking_tgl' => '2026-01-01', 'is_subsidi' => null]);

        $this->assertSame('Def', $defaultRows[0]['segments'][0]['config_name']);
        $this->assertSame('Batal', $cancelledRows[0]['segments'][0]['config_name']);
        $this->assertSame('Booking', $unknownRows[0]['segments'][0]['config_name']);
    }

    /**
     * @dataProvider productionProvider
     */
    public function testProductionResolution(float $progress, string $expected): void
    {
        $rows = $this->service->buildRows((object) ['progres_bangunan' => $progress]);

        $this->assertSame($expected, $rows[1]['segments'][0]['config_name']);
    }

    public static function productionProvider(): array
    {
        return [
            [0, 'Def'],
            [1, 'Pembangunan'],
            [99, 'Pembangunan'],
            [100, 'Bangunan 100%'],
        ];
    }

    public function testAppendVisualRowsSupportsArrayRepositoryRows(): void
    {
        $rows = $this->service->appendVisualRows([[
            'booking_tgl' => '2026-01-01',
            'progres_bangunan' => 1,
            'is_lunas' => 0,
        ]]);

        $this->assertCount(3, $rows[0]['visual_rows']);
        $this->assertSame('Booking', $rows[0]['visual_rows'][0]['segments'][0]['config_name']);
        $this->assertNull($rows[0]['visual_fill']);
    }

    public function testAkadIndentMarkerPreventsUnifiedFill(): void
    {
        $row = $this->activeFinance([
            'status_mkdt' => 'Akad',
            'akad_indent' => 1,
            'is_subsidi' => 1,
            'progres_bangunan' => 100,
            'is_lunas' => 1,
            'pa_pengajuan_count' => 1,
            'pa_total_hasil_akad' => 100,
            'pa_total_cair_sum' => 100,
        ]);
        $rows = $this->service->buildRows($row);

        $this->assertSame(
            [['config_name' => 'Akad Indent', 'position' => 0.5]],
            $rows[0]['markers']
        );
        $this->assertNull($this->service->buildFill($row, $rows));
    }

    /**
     * @dataProvider finalStageColorProvider
     */
    public function testFinalStageSeparatesCanvasAndLegendColorsWithoutChangingStatus(
        array $data,
        array $expectedSegments,
        array $expectedCanvasColors,
        ?string $expectedFill
    ): void
    {
        $row = (object) $data;
        $rows = $this->service->buildRows($row);

        $this->assertSame(
            $expectedSegments,
            array_map(static fn (array $visualRow): array => array_column($visualRow['segments'], 'config_name'), $rows)
        );
        $this->assertSame(
            $expectedCanvasColors,
            array_map(
                static fn (array $visualRow): array => array_map(
                    static fn (array $segment) => $segment['color_config_name']
                        ?? $segment['config_name'],
                    $visualRow['segments']
                ),
                $rows
            )
        );
        foreach ($rows as $visualRow) {
            foreach ($visualRow['segments'] as $segment) {
                $hasFinalLegend = in_array(
                    $segment['config_name'],
                    ['Bangunan 100%', 'Pencairan Hasil Akad 100%'],
                    true
                );
                $this->assertSame(
                    $hasFinalLegend ? ['Akad Subsidi', 'Akad Komersil'] : [],
                    $segment['legend_color_config_names'] ?? []
                );
            }
        }
        $this->assertSame($expectedFill, $this->service->buildFill($row, $rows)['config_name'] ?? null);
    }

    public static function finalStageColorProvider(): array
    {
        return [
            'komersil belum final tetap tiga status' => [[
                'is_subsidi' => 0,
                'status_mkdt' => 'Booking',
                'progres_bangunan' => 50,
                'visual_id_konsumen' => 1,
                'tagihan_aktif_count' => 1,
                'is_lunas' => 0,
            ], [
                ['Booking Komersil'],
                ['Pembangunan'],
                ['Belum Lunas'],
            ], [
                ['Booking Komersil'],
                ['Pembangunan'],
                ['Belum Lunas'],
            ], null],
            'akad hanya menyelesaikan mkdt' => [[
                'is_subsidi' => 1,
                'status_mkdt' => 'Akad',
                'progres_bangunan' => 50,
                'visual_id_konsumen' => 1,
                'tagihan_aktif_count' => 1,
                'is_lunas' => 0,
            ], [
                ['Akad Subsidi'],
                ['Pembangunan'],
                ['Belum Lunas'],
            ], [
                ['Akad Subsidi'],
                ['Pembangunan'],
                ['Belum Lunas'],
            ], null],
            'bangunan selesai hanya menyelesaikan produksi' => [[
                'is_subsidi' => 1,
                'status_mkdt' => 'Booking',
                'progres_bangunan' => 100,
                'visual_id_konsumen' => 1,
                'tagihan_aktif_count' => 1,
                'is_lunas' => 0,
            ], [
                ['Booking Subsidi'],
                ['Bangunan 100%'],
                ['Belum Lunas'],
            ], [
                ['Booking Subsidi'],
                ['Akad Subsidi'],
                ['Belum Lunas'],
            ], null],
            'lunas dan hasil akad penuh hanya menyelesaikan keuangan' => [[
                'is_subsidi' => 0,
                'status_mkdt' => 'Booking',
                'progres_bangunan' => 50,
                'visual_id_konsumen' => 1,
                'tagihan_aktif_count' => 1,
                'is_lunas' => 1,
                'is_kpr' => 1,
                'pa_pengajuan_count' => 1,
                'pa_total_hasil_akad' => 100,
                'pa_total_cair_sum' => 100,
            ], [
                ['Booking Komersil'],
                ['Pembangunan'],
                ['Pencairan Hasil Akad 100%'],
            ], [
                ['Booking Komersil'],
                ['Pembangunan'],
                ['Akad Komersil'],
            ], null],
            'hasil akad penuh tanpa lunas belum menyelesaikan keuangan' => [[
                'is_subsidi' => 1,
                'status_mkdt' => 'Booking',
                'progres_bangunan' => 50,
                'visual_id_konsumen' => 1,
                'tagihan_aktif_count' => 1,
                'is_lunas' => 0,
                'is_kpr' => 1,
                'pa_pengajuan_count' => 1,
                'pa_total_hasil_akad' => 100,
                'pa_total_cair_sum' => 100,
            ], [
                ['Booking Subsidi'],
                ['Pembangunan'],
                ['Belum Lunas'],
            ], [
                ['Booking Subsidi'],
                ['Pembangunan'],
                ['Belum Lunas'],
            ], null],
            'hasil akad parsial tetap memakai dua warna keuangan' => [[
                'is_subsidi' => 1,
                'status_mkdt' => 'Booking',
                'progres_bangunan' => 50,
                'visual_id_konsumen' => 1,
                'tagihan_aktif_count' => 1,
                'is_lunas' => 1,
                'is_kpr' => 1,
                'pa_pengajuan_count' => 1,
                'pa_pengajuan_outstanding_count' => 1,
                'pa_total_hasil_akad' => 100,
                'pa_total_cair_sum' => 30,
            ], [
                ['Booking Subsidi'],
                ['Pembangunan'],
                ['Pencairan Hasil Akad', 'Lunas'],
            ], [
                ['Booking Subsidi'],
                ['Pembangunan'],
                ['Pencairan Hasil Akad', 'Lunas'],
            ], null],
            'semua fase final subsidi menyatu satu segmen' => [[
                'is_subsidi' => 1,
                'status_mkdt' => 'Akad',
                'progres_bangunan' => 100,
                'visual_id_konsumen' => 1,
                'tagihan_aktif_count' => 1,
                'is_lunas' => 1,
                'is_kpr' => 1,
                'pa_pengajuan_count' => 1,
                'pa_total_hasil_akad' => 100,
                'pa_total_cair_sum' => 100,
            ], [
                ['Akad Subsidi'],
                ['Bangunan 100%'],
                ['Pencairan Hasil Akad 100%'],
            ], [
                ['Akad Subsidi'],
                ['Akad Subsidi'],
                ['Akad Subsidi'],
            ], 'Akad Subsidi'],
            'semua fase final komersil menyatu satu segmen' => [[
                'is_subsidi' => 0,
                'status_mkdt' => 'Akad',
                'progres_bangunan' => 100,
                'visual_id_konsumen' => 1,
                'tagihan_aktif_count' => 1,
                'is_lunas' => 1,
                'is_kpr' => 1,
                'pa_pengajuan_count' => 1,
                'pa_total_hasil_akad' => 100,
                'pa_total_cair_sum' => 100,
            ], [
                ['Akad Komersil'],
                ['Bangunan 100%'],
                ['Pencairan Hasil Akad 100%'],
            ], [
                ['Akad Komersil'],
                ['Akad Komersil'],
                ['Akad Komersil'],
            ], 'Akad Komersil'],
            'pembatalan mencegah penyatuan walau fase lain final' => [[
                'is_subsidi' => 1,
                'status_mkdt' => 'Batal',
                'is_batal' => 1,
                'progres_bangunan' => 100,
                'visual_id_konsumen' => 1,
                'tagihan_aktif_count' => 1,
                'is_lunas' => 1,
                'is_kpr' => 1,
                'pa_pengajuan_count' => 1,
                'pa_total_hasil_akad' => 100,
                'pa_total_cair_sum' => 100,
            ], [
                ['Batal'],
                ['Bangunan 100%'],
                ['Pencairan Hasil Akad 100%'],
            ], [
                ['Batal'],
                ['Akad Subsidi'],
                ['Akad Subsidi'],
            ], null],
            'jenis pasar tidak diketahui mempertahankan status asli' => [[
                'is_subsidi' => null,
                'status_mkdt' => 'Akad',
                'progres_bangunan' => 100,
                'visual_id_konsumen' => 1,
                'tagihan_aktif_count' => 1,
                'is_lunas' => 1,
                'is_kpr' => 1,
                'pa_pengajuan_count' => 1,
                'pa_total_hasil_akad' => 100,
                'pa_total_cair_sum' => 100,
            ], [
                ['Akad'],
                ['Bangunan 100%'],
                ['Pencairan Hasil Akad 100%'],
            ], [
                ['Akad'],
                ['Bangunan 100%'],
                ['Pencairan Hasil Akad 100%'],
            ], null],
        ];
    }

    public function testProductionAndDueDateMarkersUseMiddlePosition(): void
    {
        $rows = $this->service->buildRows($this->activeFinance([
            'is_turun_pembangunan' => 1,
            'is_lunas' => 0,
            'jatuh_tempo_tgl' => '2026-09-17',
        ]), new DateTimeImmutable('2026-09-17'));

        $this->assertSame([['config_name' => 'Perintah Bangun', 'position' => 0.5]], $rows[1]['markers']);
        $this->assertSame([['config_name' => 'Jatuh Tempo', 'position' => 0.5]], $rows[2]['markers']);
    }

    public function testLegacyMkdtPerintahBangunDoesNotTriggerProductionMarker(): void
    {
        $rows = $this->service->buildRows((object) [
            'mkdt_perintah_bangun' => 1,
            'is_turun_pembangunan' => 0,
        ]);

        $this->assertSame([], $rows[1]['markers']);
    }

    /**
     * @dataProvider productionMarkerProvider
     */
    public function testProductionMarkerStopsWhenBuildingIsComplete(float $progress, bool $expectsMarker): void
    {
        $rows = $this->service->buildRows((object) [
            'progres_bangunan' => $progress,
            'is_turun_pembangunan' => 1,
        ]);

        $expected = $expectsMarker
            ? [['config_name' => 'Perintah Bangun', 'position' => 0.5]]
            : [];

        $this->assertSame($expected, $rows[1]['markers']);
    }

    public static function productionMarkerProvider(): array
    {
        return [
            'belum mulai' => [0, true],
            'baru mulai' => [1, true],
            'hampir selesai' => [99, true],
            'selesai' => [100, false],
            'lebih dari seratus' => [120, false],
        ];
    }

    /**
     * @dataProvider inactiveFinanceProvider
     */
    public function testFinanceStaysDefaultUntilConsumerAndActiveBillExist(array $data): void
    {
        $rows = $this->service->buildRows((object) array_merge([
            'is_lunas' => 0,
            'jatuh_tempo_tgl' => '2026-09-17',
        ], $data), new DateTimeImmutable('2026-09-17'));

        $this->assertSame([
            ['config_name' => 'Def', 'ratio' => 1.0],
        ], $rows[2]['segments']);
        $this->assertSame([], $rows[2]['markers']);
    }

    public static function inactiveFinanceProvider(): array
    {
        return [
            'belum booking' => [['visual_id_konsumen' => null, 'tagihan_aktif_count' => null]],
            'tagihan tanpa konsumen' => [['visual_id_konsumen' => null, 'tagihan_aktif_count' => 1]],
            'konsumen tanpa tagihan' => [['visual_id_konsumen' => 1, 'tagihan_aktif_count' => 0]],
        ];
    }

    public function testFinanceUsesBelumLunasWhenConsumerAndActiveBillExist(): void
    {
        $rows = $this->service->buildRows($this->activeFinance([
            'is_lunas' => 0,
        ]));

        $this->assertSame([
            ['config_name' => 'Belum Lunas', 'ratio' => 1.0],
        ], $rows[2]['segments']);
    }

    public function testFinanceWithoutSubmissionUsesLunasWithoutMarker(): void
    {
        $rows = $this->service->buildRows($this->activeFinance([
            'is_lunas' => 1,
            'pa_pengajuan_count' => 0,
        ]));

        $this->assertSame([
            ['config_name' => 'Lunas', 'ratio' => 1.0],
        ], $rows[2]['segments']);
        $this->assertSame([], $rows[2]['markers']);
        $this->assertSame([
            'disbursement_ratio' => null,
            'outstanding_submission_count' => 0,
        ], $rows[2]['meta']);
    }

    public function testFinancePartialDisbursementCreatesLeftToRightRatios(): void
    {
        $rows = $this->service->buildRows($this->activeFinance([
            'is_lunas' => 1,
            'pa_pengajuan_count' => 1,
            'pa_pengajuan_outstanding_count' => 1,
            'pa_total_hasil_akad' => 100,
            'pa_total_cair_sum' => 30,
        ]));

        $this->assertSame([
            ['config_name' => 'Pencairan Hasil Akad', 'ratio' => 0.3],
            ['config_name' => 'Lunas', 'ratio' => 0.7],
        ], $rows[2]['segments']);
        $this->assertSame([
            ['config_name' => 'Pengajuan Pencairan Hasil Akad', 'position' => 0.5],
        ], $rows[2]['markers']);
        $this->assertSame([
            'disbursement_ratio' => 0.3,
            'outstanding_submission_count' => 1,
        ], $rows[2]['meta']);
    }

    public function testFinanceSubmissionWithoutDisbursementUsesLunasBaseAndSubmissionMarker(): void
    {
        $rows = $this->service->buildRows($this->activeFinance([
            'is_lunas' => 1,
            'pa_pengajuan_count' => 1,
            'pa_pengajuan_outstanding_count' => 1,
            'pa_total_hasil_akad' => 100,
            'pa_total_cair_sum' => 0,
        ]));

        $this->assertSame([
            ['config_name' => 'Lunas', 'ratio' => 1.0],
        ], $rows[2]['segments']);
        $this->assertSame([
            ['config_name' => 'Pengajuan Pencairan Hasil Akad', 'position' => 0.5],
        ], $rows[2]['markers']);
        $this->assertSame([
            'disbursement_ratio' => 0.0,
            'outstanding_submission_count' => 1,
        ], $rows[2]['meta']);
    }

    public function testFinanceRatiosClampAtOneHundredPercent(): void
    {
        $rows = $this->service->buildRows($this->activeFinance([
            'is_lunas' => 1,
            'pa_pengajuan_count' => 1,
            'pa_pengajuan_outstanding_count' => 0,
            'pa_total_hasil_akad' => 100,
            'pa_total_cair_sum' => 120,
        ]));

        $this->assertSame([
            [
                'config_name' => 'Pencairan Hasil Akad 100%',
                'ratio' => 1.0,
                'legend_color_config_names' => ['Akad Subsidi', 'Akad Komersil'],
            ],
        ], $rows[2]['segments']);
        $this->assertSame([], $rows[2]['markers']);
        $this->assertSame(1.0, $rows[2]['meta']['disbursement_ratio']);
    }

    /**
     * @dataProvider invalidHasilAkadProvider
     */
    public function testFinanceInvalidHasilAkadKeepsLunasBaseAndSubmissionMarker($totalResult): void
    {
        $rows = $this->service->buildRows($this->activeFinance([
            'is_lunas' => 1,
            'pa_pengajuan_count' => 1,
            'pa_pengajuan_outstanding_count' => 1,
            'pa_total_hasil_akad' => $totalResult,
            'pa_total_cair_sum' => 30,
        ]));

        $this->assertSame([
            ['config_name' => 'Lunas', 'ratio' => 1.0],
        ], $rows[2]['segments']);
        $this->assertSame([
            ['config_name' => 'Pengajuan Pencairan Hasil Akad', 'position' => 0.5],
        ], $rows[2]['markers']);
        $this->assertNull($rows[2]['meta']['disbursement_ratio']);
    }

    public static function invalidHasilAkadProvider(): array
    {
        return [
            'null' => [null],
            'nol' => [0],
            'negatif' => [-100],
            'bukan angka' => ['invalid'],
        ];
    }

    public function testFinancePaidSubmissionDoesNotCreateOutstandingMarker(): void
    {
        $rows = $this->service->buildRows($this->activeFinance([
            'is_lunas' => 1,
            'pa_pengajuan_count' => 1,
            'pa_pengajuan_outstanding_count' => 0,
            'pa_total_hasil_akad' => 100,
            'pa_total_cair_sum' => 30,
        ]));

        $this->assertSame([], $rows[2]['markers']);
        $this->assertSame(0, $rows[2]['meta']['outstanding_submission_count']);
        $this->assertSame(0.3, $rows[2]['meta']['disbursement_ratio']);
    }

    /**
     * @dataProvider outstandingMarkerProvider
     */
    public function testFinanceOutstandingMarkersAreDistributedAndCapped(
        int $outstandingCount,
        array $expectedPositions
    ): void {
        $rows = $this->service->buildRows($this->activeFinance([
            'is_lunas' => 1,
            'pa_pengajuan_count' => $outstandingCount,
            'pa_pengajuan_outstanding_count' => $outstandingCount,
            'pa_total_hasil_akad' => 100,
            'pa_total_cair_sum' => 0,
        ]));

        $this->assertSame(
            $expectedPositions,
            array_column($rows[2]['markers'], 'position')
        );
        $this->assertSame($outstandingCount, $rows[2]['meta']['outstanding_submission_count']);
    }

    public static function outstandingMarkerProvider(): array
    {
        return [
            'tidak ada' => [0, []],
            'satu' => [1, [0.5]],
            'dua' => [2, [0.3333, 0.6667]],
            'tiga' => [3, [0.25, 0.5, 0.75]],
            'empat dibatasi tiga garis' => [4, [0.25, 0.5, 0.75]],
        ];
    }

    public function testKavlingWithoutProgressWithPriceReturnsTipeFill(): void
    {
        $row = (object) [
            'tipe_rumah' => '36/72',
            'harga_akhir' => 10,
            'hargajual' => 350000000,
        ];
        $rows = $this->service->buildRows($row);
        $fill = $this->service->buildFill($row, $rows);

        $this->assertSame([
            ['Def'],
            ['Def'],
            ['Def'],
        ], array_map(static fn (array $visualRow): array => array_column($visualRow['segments'], 'config_name'), $rows));

        $this->assertSame([
            'config_name' => '36/72',
            'tipe' => 'Tipe',
        ], $fill);
    }

    public function testKavlingWithoutProgressWithoutPriceRemainsMultiSegmentDef(): void
    {
        $row = (object) [
            'tipe_rumah' => '36/72',
            'harga_akhir' => null,
            'hargajual' => 0,
        ];
        $rows = $this->service->buildRows($row);
        $fill = $this->service->buildFill($row, $rows);

        $this->assertNull($fill);
    }

    public function testKavlingWithProgressAndPriceDoesNotReturnTipeFill(): void
    {
        $row = (object) [
            'tipe_rumah' => '36/72',
            'harga_akhir' => 10,
            'hargajual' => 350000000,
            'status_mkdt' => 'Booking',
        ];
        $rows = $this->service->buildRows($row);
        $fill = $this->service->buildFill($row, $rows);

        $this->assertNull($fill);
    }

    public function testBackfillSelesaiSubsidiReturnsAkadSubsidiRowsAndFill(): void
    {
        $row = (object) [
            'is_selesai_backfill' => 1,
            'backfill_jenis_akad' => 'subsidi',
            'status_mkdt' => null,
            'is_batal' => null,
        ];

        $rows = $this->service->buildRows($row);
        $fill = $this->service->buildFill($row, $rows);

        $this->assertSame([
            [
                'key' => 'mkdt',
                'label' => 'MKDT',
                'segments' => [['config_name' => 'Akad Subsidi', 'ratio' => 1.0]],
                'markers' => [],
            ],
            [
                'key' => 'produksi',
                'label' => 'Produksi',
                'segments' => [[
                    'config_name' => 'Bangunan 100%',
                    'ratio' => 1.0,
                    'color_config_name' => 'Akad Subsidi',
                    'legend_color_config_names' => ['Akad Subsidi', 'Akad Komersil'],
                ]],
                'markers' => [],
            ],
            [
                'key' => 'keuangan',
                'label' => 'Keuangan',
                'segments' => [[
                    'config_name' => 'Pencairan Hasil Akad 100%',
                    'ratio' => 1.0,
                    'color_config_name' => 'Akad Subsidi',
                    'legend_color_config_names' => ['Akad Subsidi', 'Akad Komersil'],
                ]],
                'markers' => [],
            ],
        ], $rows);

        $this->assertSame([
            'config_name' => 'Akad Subsidi',
            'tipe' => 'Status',
        ], $fill);
    }

    public function testBackfillSelesaiKomersilReturnsAkadKomersilRowsAndFill(): void
    {
        $row = (object) [
            'is_selesai_backfill' => '1',
            'backfill_jenis_akad' => 'komersil',
            'status_mkdt' => 'Batal',
            'is_batal' => 1,
        ];

        $rows = $this->service->buildRows($row);
        $fill = $this->service->buildFill($row, $rows);

        $this->assertSame([
            ['Akad Komersil'],
            ['Bangunan 100%'],
            ['Pencairan Hasil Akad 100%'],
        ], array_map(static fn (array $visualRow): array => array_column($visualRow['segments'], 'config_name'), $rows));
        $this->assertSame('Akad Komersil', $rows[1]['segments'][0]['color_config_name']);
        $this->assertSame('Akad Komersil', $rows[2]['segments'][0]['color_config_name']);
        $this->assertSame(['Akad Subsidi', 'Akad Komersil'], $rows[1]['segments'][0]['legend_color_config_names']);
        $this->assertSame(['Akad Subsidi', 'Akad Komersil'], $rows[2]['segments'][0]['legend_color_config_names']);
        $this->assertSame([[], [], []], array_column($rows, 'markers'));
        $this->assertSame([
            'config_name' => 'Akad Komersil',
            'tipe' => 'Status',
        ], $fill);
    }

    public function testBackfillSelesaiOverridesActiveMkdtTransaction(): void
    {
        $bookingRow = (object) [
            'is_selesai_backfill' => 1,
            'backfill_jenis_akad' => 'subsidi',
            'status_mkdt' => 'Booking',
            'is_batal' => 0,
            'is_subsidi' => 0,
        ];

        $bookingRows = $this->service->buildRows($bookingRow);
        $this->assertSame([
            ['Akad Subsidi'],
            ['Bangunan 100%'],
            ['Pencairan Hasil Akad 100%'],
        ], array_map(static fn (array $visualRow): array => array_column($visualRow['segments'], 'config_name'), $bookingRows));
        $this->assertSame('Akad Subsidi', $bookingRows[1]['segments'][0]['color_config_name']);
        $this->assertSame('Akad Subsidi', $bookingRows[2]['segments'][0]['color_config_name']);
        $this->assertSame([[], [], []], array_column($bookingRows, 'markers'));
        $this->assertSame([
            'config_name' => 'Akad Subsidi',
            'tipe' => 'Status',
        ], $this->service->buildFill($bookingRow, $bookingRows));

        $akadRow = $this->activeFinance([
            'is_selesai_backfill' => 1,
            'backfill_jenis_akad' => 'komersil',
            'status_mkdt' => 'Akad',
            'is_batal' => 0,
            'is_subsidi' => 1,
            'progres_bangunan' => 50,
            'is_lunas' => 0,
        ]);

        $akadRows = $this->service->buildRows($akadRow);
        $this->assertSame([
            ['Akad Komersil'],
            ['Bangunan 100%'],
            ['Pencairan Hasil Akad 100%'],
        ], array_map(static fn (array $visualRow): array => array_column($visualRow['segments'], 'config_name'), $akadRows));
        $this->assertSame('Akad Komersil', $akadRows[1]['segments'][0]['color_config_name']);
        $this->assertSame('Akad Komersil', $akadRows[2]['segments'][0]['color_config_name']);
        $this->assertSame([[], [], []], array_column($akadRows, 'markers'));
        $this->assertSame([
            'config_name' => 'Akad Komersil',
            'tipe' => 'Status',
        ], $this->service->buildFill($akadRow, $akadRows));

        $normalRow = (object) [
            'is_selesai_backfill' => 0,
            'backfill_jenis_akad' => null,
            'status_mkdt' => 'Booking',
            'is_batal' => 0,
            'is_subsidi' => 0,
        ];

        $normalRows = $this->service->buildRows($normalRow);
        $this->assertSame('Booking Komersil', $normalRows[0]['segments'][0]['config_name']);
        $this->assertSame('Def', $normalRows[1]['segments'][0]['config_name']);
        $this->assertSame('Def', $normalRows[2]['segments'][0]['config_name']);
        $this->assertNull($this->service->buildFill($normalRow, $normalRows));
    }

    private function activeFinance(array $data): object
    {
        return (object) array_merge([
            'visual_id_konsumen' => 1,
            'tagihan_aktif_count' => 1,
            'is_kpr' => 1,
        ], $data);
    }
}
