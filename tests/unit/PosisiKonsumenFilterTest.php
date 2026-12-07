<?php

use App\Controllers\Api\Mkdt\PosisiKonsumenController;
use App\Enums\NotificationEvent;
use App\Repositories\Mkdt\NupRepository;
use App\Repositories\Mkdt\PosisiKonsumenRepository;
use App\Services\FileAccessService;
use App\Services\Mkdt\MkdtHistoryService;
use App\Services\Mkdt\NupService;
use App\Services\Mkdt\PosisiKonsumenService;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\PrintService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\Config\Services;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Database;
use Hermawan\DataTables\DataTable;

final class PosisiKonsumenFilterTest extends CIUnitTestCase
{
    private PosisiKonsumenRepository $repository;
    /** @var array<int, string> */
    private array $createdProgressFiles = [];
    /** @var array<int, string> */
    private array $createdExportFiles = [];
    /** @var array<int, string> */
    private array $createdSqliteTables = [];
    private ?string $originalDbPrefix = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new PosisiKonsumenRepository(Database::connect('tests', true));
    }

    protected function tearDown(): void
    {
        foreach ($this->createdProgressFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->createdProgressFiles = [];

        foreach ($this->createdExportFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->createdExportFiles = [];

        if ($this->createdSqliteTables !== []) {
            $db = Database::connect('tests', true);
            foreach (array_reverse($this->createdSqliteTables) as $table) {
                $db->query('DROP TABLE IF EXISTS ' . $db->prefixTable($table));
            }
            $this->createdSqliteTables = [];
        }

        if ($this->originalDbPrefix !== null) {
            Database::connect('tests', true)->setPrefix($this->originalDbPrefix);
            $this->originalDbPrefix = null;
        }

        $_GET = [];
        $_POST = [];
        $_REQUEST = [];
        Services::resetSingle('request');
        parent::tearDown();
    }

    public function testNormalizeStatusKavlingSupportsFiveStatusesBookingAliasAndDefaultFallback(): void
    {
        $this->assertSame('semua', $this->repository->normalizeStatusKavling('semua'));
        $this->assertSame('aktif', $this->repository->normalizeStatusKavling('aktif'));
        $this->assertSame('indent', $this->repository->normalizeStatusKavling('indent'));
        $this->assertSame('akad', $this->repository->normalizeStatusKavling('akad'));
        $this->assertSame('ajb_indent', $this->repository->normalizeStatusKavling('ajb_indent'));

        // Case & whitespace normalization + backward compatibility alias
        $this->assertSame('aktif', $this->repository->normalizeStatusKavling('booking'));
        $this->assertSame('aktif', $this->repository->normalizeStatusKavling(' BOOKING '));
        $this->assertSame('ajb_indent', $this->repository->normalizeStatusKavling(' AJB_INDENT '));

        // Null, empty, and unknown values fall back to 'aktif'
        $this->assertSame('aktif', $this->repository->normalizeStatusKavling(null));
        $this->assertSame('aktif', $this->repository->normalizeStatusKavling(''));
        $this->assertSame('aktif', $this->repository->normalizeStatusKavling('tidak_valid'));
    }

    public function testApplyStatusKavlingFilterGeneratesExpectedSqlForAllFiveStatuses(): void
    {
        $prefix = Database::connect('tests', true)->DBPrefix;

        // 1. semua: Booking + Akad
        $semuaSql = $this->compileStatusKavlingSql('semua');
        $this->assertStringContainsString("`{$prefix}mkdt`.`status_mkdt` IN ('Booking','Akad')", $semuaSql);
        $this->assertStringNotContainsString('COALESCE(mkdt.akad, 0)', $semuaSql);
        $this->assertStringNotContainsString('COALESCE(mkdt.akad_indent, 0)', $semuaSql);

        // 2. aktif: akad = 0 AND akad_indent = 0
        $aktifSql = $this->compileStatusKavlingSql('aktif');
        $this->assertStringContainsString("`{$prefix}mkdt`.`status_mkdt` IN ('Booking','Akad')", $aktifSql);
        $this->assertStringContainsString('COALESCE(mkdt.akad, 0) = 0', $aktifSql);
        $this->assertStringContainsString('COALESCE(mkdt.akad_indent, 0) = 0', $aktifSql);

        // 3. indent: akad = 0 AND akad_indent = 1
        $indentSql = $this->compileStatusKavlingSql('indent');
        $this->assertStringContainsString("`{$prefix}mkdt`.`status_mkdt` IN ('Booking','Akad')", $indentSql);
        $this->assertStringContainsString('COALESCE(mkdt.akad, 0) = 0', $indentSql);
        $this->assertStringContainsString('COALESCE(mkdt.akad_indent, 0) = 1', $indentSql);

        // 4. akad: akad = 1
        $akadSql = $this->compileStatusKavlingSql('akad');
        $this->assertStringContainsString("`{$prefix}mkdt`.`status_mkdt` IN ('Booking','Akad')", $akadSql);
        $this->assertStringContainsString('COALESCE(mkdt.akad, 0) = 1', $akadSql);
        $this->assertStringNotContainsString('COALESCE(mkdt.akad_indent, 0)', $akadSql);

        // 5. ajb_indent: akad_indent = 1 (covers akad = 1 & akad_indent = 1 as well as akad = 0 & akad_indent = 1)
        $ajbIndentSql = $this->compileStatusKavlingSql('ajb_indent');
        $this->assertStringContainsString("`{$prefix}mkdt`.`status_mkdt` IN ('Booking','Akad')", $ajbIndentSql);
        $this->assertStringContainsString('COALESCE(mkdt.akad_indent, 0) = 1', $ajbIndentSql);
        $this->assertStringNotContainsString('COALESCE(mkdt.akad, 0) = 0', $ajbIndentSql);
    }

    public function testApplyBaseFiltersAndSearchArePublicAndReuseStatusKavlingRules(): void
    {
        $prefix  = Database::connect('tests', true)->DBPrefix;
        $builder = $this->repository->getBaseQuery(null);
        $this->repository->applyBaseFilters($builder, [
            'id_proyek'      => 7,
            'status_kavling' => 'booking',
        ]);
        $this->repository->applyBaseSearch($builder, 'Budi');

        $sql = $builder->getCompiledSelect();
        $this->assertStringContainsString("`{$prefix}proyek`.`id_proyek` = 7", $sql);
        $this->assertStringContainsString('COALESCE(mkdt.akad, 0) = 0', $sql);
        $this->assertStringContainsString('COALESCE(mkdt.akad_indent, 0) = 0', $sql);
        $this->assertStringContainsString("`{$prefix}konsumen`.`nama_konsumen` LIKE '%Budi%'", $sql);
    }

    public function testGetIndexDataMetaContainsFiveUpdatedStatusKavlingOptions(): void
    {
        $repo = $this->createMock(PosisiKonsumenRepository::class);
        $repo->method('getPphList')->willReturn([]);
        $repo->method('getPpnList')->willReturn([]);
        $repo->method('getLiKeu')->willReturn([]);
        $repo->method('getConfigShapeMap')->willReturn([]);

        $activeProyekService = $this->createMock(ActiveProyekService::class);
        $activeProyekService->method('resolveAndGet')->willReturn((object) [
            'id_proyek' => 1,
            'id_users'  => '1',
        ]);

        $service   = new PosisiKonsumenService($repo, $activeProyekService);
        $indexData = $service->getIndexData(null, 1, []);

        $this->assertSame([
            ['value' => 'semua', 'label' => 'Semua Status'],
            ['value' => 'aktif', 'label' => 'Kavling Aktif'],
            ['value' => 'indent', 'label' => 'Akad Indent'],
            ['value' => 'akad', 'label' => 'Akad AJB'],
            ['value' => 'ajb_indent', 'label' => 'Akad AJB & Indent'],
        ], $indexData['meta']['status_kavling_options']);
    }

    public function testSanitizeExportTokenAndGetExportProgressDefaultsWithoutFile(): void
    {
        $repo                = $this->createMock(PosisiKonsumenRepository::class);
        $activeProyekService = $this->createMock(ActiveProyekService::class);
        $service             = new PosisiKonsumenService($repo, $activeProyekService);

        $this->assertSame('abc_123-XYZ', $service->sanitizeExportToken('../../abc_123-XYZ/..'));

        $progress = $service->getExportProgress('../token_belum_ada_99');
        $this->assertSame([
            'token'   => 'token_belum_ada_99',
            'percent' => 5,
            'stage'   => 'init',
            'message' => 'Menyiapkan data export...',
            'done'    => false,
        ], $progress);
    }

    public function testWriteAndReadExportProgressCacheFile(): void
    {
        $repo                = $this->createMock(PosisiKonsumenRepository::class);
        $activeProyekService = $this->createMock(ActiveProyekService::class);
        $service             = new PosisiKonsumenService($repo, $activeProyekService);

        $token     = 'unit_test_progress_' . bin2hex(random_bytes(4));
        $cacheFile = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'export_progress_' . $token . '.json';
        $this->createdProgressFiles[] = $cacheFile;

        PosisiKonsumenService::writeExportProgress($token, 45, 'processing', 'Memproses 9 / 20 data...', false);
        $mid = $service->getExportProgress($token);
        $this->assertSame(45, $mid['percent']);
        $this->assertSame('processing', $mid['stage']);
        $this->assertSame('Memproses 9 / 20 data...', $mid['message']);
        $this->assertFalse($mid['done']);

        PosisiKonsumenService::writeExportProgress($token, 100, 'done', 'Export selesai.', true);
        $done = $service->getExportProgress($token);
        $this->assertSame(100, $done['percent']);
        $this->assertSame('done', $done['stage']);
        $this->assertTrue($done['done']);
    }

    public function testExportPoskonForwardsFiltersAndProgressTokenAndMarksDone(): void
    {
        $repo = $this->createMock(PosisiKonsumenRepository::class);
        $repo->expects($this->once())
            ->method('insertRiwayatExport')
            ->willReturn(true);

        $activeProyekService = $this->createMock(ActiveProyekService::class);
        $token               = 'unit_export_' . bin2hex(random_bytes(4));
        $cacheFile           = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'export_progress_' . $token . '.json';
        $this->createdProgressFiles[] = $cacheFile;

        $printService = $this->createMock(PrintService::class);
        $printService->expects($this->once())
            ->method('exportPoskonXlsx')
            ->with(
                7,
                2,
                null,
                'aktif',
                $this->callback(function (array $filters): bool {
                    return ($filters['status_kavling'] ?? null) === 'indent'
                        && ($filters['bulan_field'] ?? null) === 'indent'
                        && ($filters['bulan'] ?? null) === '11'
                        && ($filters['tahun'] ?? null) === '2026'
                        && ($filters['sp3k'] ?? null) === '1'
                        && ($filters['wawancara'] ?? null) === '1'
                        && ($filters['search'] ?? null) === 'Budi'
                        && !array_key_exists('export_token', $filters);
                }),
                $token
            )
            ->willReturn([
                'status'     => true,
                'message'    => 'File berhasil disimpan di server',
                'tipe'       => 'xlsx',
                'randomName' => 'abc.xlsx',
                'filename'   => 'Poskon.xlsx',
                'path'       => 'upload/poskon/202611/',
                'file'       => 'data:application/octet-stream;base64,AA==',
            ]);

        $service = new PosisiKonsumenService($repo, $activeProyekService, $printService);
        $result  = $service->exportPoskon('xlsx', 'aktif', [
            'id_proyek'      => 7,
            'id_cluster'     => 2,
            'id_jalan'       => '',
            'status_kavling' => 'indent',
            'bulan_field'    => 'indent',
            'bulan'          => '11',
            'tahun'          => '2026',
            'sp3k'           => '1',
            'wawancara'      => '1',
            'search'         => 'Budi',
            'export_token'   => '../' . $token,
        ], 99);

        $this->assertTrue($result['status']);
        $progress = $service->getExportProgress($token);
        $this->assertSame(100, $progress['percent']);
        $this->assertSame('done', $progress['stage']);
        $this->assertTrue($progress['done']);
    }

    public function testPdfPoskonViewHandlesEmptyRowsSafely(): void
    {
        $html = view('pdf/poskon', [
            'poskon'      => [],
            'status'      => 'aktif',
            'nama_proyek' => 'Grand Harmoni',
        ]);

        $this->assertStringContainsString('Grand Harmoni', $html);
        $this->assertStringContainsString('Tidak ada data sesuai filter', $html);
    }

    public function testGetBaseQueryPlacesUmRawAfterTotalBbAndDataTableExcludesUmRaw(): void
    {
        $builder = $this->repository->getBaseQuery(null);
        $sql     = $builder->getCompiledSelect(false);

        $umPos               = strpos($sql, 'as um,');
        $admPos              = strpos($sql, 'as adm,');
        $totalBbPos          = strpos($sql, 'as total_bb,');
        $keteranganStatusPos = strpos($sql, 'keterangan_status');
        $umRawPos            = strpos($sql, 'as um_raw,');

        $this->assertNotFalse($umPos);
        $this->assertNotFalse($admPos);
        $this->assertNotFalse($totalBbPos);
        $this->assertNotFalse($keteranganStatusPos);
        $this->assertNotFalse($umRawPos);
        $this->assertGreaterThan($umPos, $admPos);
        $this->assertGreaterThan($keteranganStatusPos, $umRawPos);
        $this->assertGreaterThan($totalBbPos, $umRawPos);

        $dataTable = DataTable::of($builder)
            ->hide('kode_referal')
            ->hide('um_raw');

        $columnDefsProp = new ReflectionProperty(DataTable::class, 'columnDefs');
        $columnDefsProp->setAccessible(true);
        $columnDefs = $columnDefsProp->getValue($dataTable);
        $aliases    = array_map(static fn ($col) => $col->alias, $columnDefs->getColumns());

        $this->assertNotContains('um_raw', $aliases);
        $this->assertNotContains('kode_referal', $aliases);
        $this->assertSame('action', $aliases[0]);
        $this->assertSame('id_kavling', $aliases[1]);
        $this->assertSame('tunai', $aliases[16]);
        $this->assertSame('um', $aliases[17]);
        $this->assertSame('adm', $aliases[18]);
        $this->assertSame('bb', $aliases[19]);
        $this->assertSame('progres_bangunan', $aliases[20]);
        $this->assertSame('keterangan_status', $aliases[29]);
        $this->assertCount(30, array_slice($aliases, 0, 30));
    }

    public function testServiceGetDataTableAndBatalDoNotLeakUmRawOrIdTipeIntoPositionalColumns(): void
    {
        $db = Database::connect('tests', true);
        $this->seedPoskonSqliteSchema($db);

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'draw'           => 1,
            'start'          => 0,
            'length'         => 10,
            'status_kavling' => 'aktif',
            'search'         => ['value' => ''],
            'columns'        => [],
        ];
        Services::resetSingle('request');
        $request = Services::request();

        $service = new PosisiKonsumenService(
            new PosisiKonsumenRepository($db),
            $this->createMock(ActiveProyekService::class)
        );

        $response = $service->getDataTable($request, null);
        $payload  = json_decode((string) $response->getBody(), true);

        $this->assertIsArray($payload);
        $this->assertSame(1, $payload['recordsTotal']);
        $this->assertCount(1, $payload['data']);

        $row = $payload['data'][0];
        $this->assertSame('-', $row[16]); // tunai (KPR)
        $this->assertStringContainsString('>100%<', (string) $row[17]); // um (surplus UM minus -> 100%)
        $this->assertStringContainsString('>75%<', (string) $row[18]); // adm ((1,000,000 + 500,000 kompensasi) / 2,000,000 = 75%), NOT um_raw!
        $this->assertSame('0%', (string) $row[19]); // bb, NOT adm!
        $this->assertSame('STATUS_AKHIR_29', $row[29]); // keterangan_status

        // Ensure Batal DataTable columns 0..12 stay aligned when hargajual.id_tipe and um_raw are selected
        $_POST = [
            'draw'    => 1,
            'start'   => 0,
            'length'  => 10,
            'search'  => ['value' => ''],
            'columns' => [],
        ];
        Services::resetSingle('request');
        $batalRequest = Services::request();

        $batalResponse = $service->getDataTablesBatal($batalRequest);
        $batalPayload  = json_decode((string) $batalResponse->getBody(), true);

        $this->assertIsArray($batalPayload);
        $this->assertSame(1, $batalPayload['recordsTotal']);
        $batalRow = $batalPayload['data'][0];
        $this->assertSame(1, $batalRow[0]);
        $this->assertSame('Jl. Mawar', $batalRow[1]);
        $this->assertSame('B2', $batalRow[2]);
        $this->assertSame('45/90', $batalRow[3]);
        $this->assertSame('Mundur', $batalRow[4]);
        $this->assertSame('Konsumen Batal', $batalRow[7]);
        $this->assertSame('1,500,000', $batalRow[10]); // total_tagihan: max(0, um_raw(-500k) + adm(2m) + bb(0)) = 1,500,000
        $this->assertSame('500,000', $batalRow[11]); // sudah_bayar
        $this->assertSame('1,000,000', $batalRow[12]); // sisa_tagihan
    }

    public function testGetQueryBatalIncludesIdTipeAndExportBatalXlsxHandlesNullIdTipeSafely(): void
    {
        $prefix   = $this->repository->getQueryBatal()->db()->getPrefix();
        $batalBuilder = $this->repository->getQueryBatal();
        $this->repository->applyBatalFilters($batalBuilder, [
            'id_proyek'     => 1,
            'periode_batal' => '2026-11-01 to 2026-11-30',
        ]);
        $batalSql = $batalBuilder->getCompiledSelect(false);
        $this->assertStringContainsString("`{$prefix}hargajual`.`id_tipe`", $batalSql);
        $this->assertStringContainsString('as um_raw,', $batalSql);
        $this->assertStringNotContainsString("NULLIF(mkdt.mkdt_batal_tgl, '')", $batalSql);
        $this->assertStringNotContainsString("NULLIF(mkdt.keuangan_batal_tgl, '')", $batalSql);

        $db = Database::connect('tests', true);
        $this->seedPoskonSqliteSchema($db);

        $printService = new PrintService();
        $result       = $printService->exportPoskonXlsx(1, null, null, 'batal');

        $this->assertTrue($result['status']);
        $this->assertSame('xlsx', $result['tipe']);
        $savedPath = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'private_uploads' . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, rtrim($result['path'], '/')) . DIRECTORY_SEPARATOR . $result['randomName'];
        if (is_file($savedPath)) {
            $this->createdExportFiles[] = $savedPath;
        }
    }

    public function testGetQueryBatalIncludesCancelledNupAndSupportsJenisBatalAndStatusRefundFilters(): void
    {
        $db = Database::connect('tests', true);
        $this->seedPoskonSqliteSchema($db);
        $this->seedCancelledNupFixture($db);

        $service = new PosisiKonsumenService(
            new PosisiKonsumenRepository($db),
            $this->createMock(ActiveProyekService::class)
        );

        // 1. Raw DataTables semua status batal untuk id_proyek = 1 (menghasilkan Kavling + NUP via COALESCE id_proyek)
        $allRaw = $service->getRawDataTablesBatal([
            'draw'      => 2,
            'start'     => 0,
            'length'    => 10,
            'id_proyek' => 1,
            'search'    => ['value' => ''],
        ]);

        $this->assertSame(2, $allRaw['recordsTotal']);
        $this->assertSame(2, $allRaw['recordsFiltered']);
        $byMkdt = [];
        foreach ($allRaw['items'] as $item) {
            $byMkdt[$item['id_mkdt']] = $item;
        }

        $this->assertArrayHasKey(2, $byMkdt);
        $this->assertSame('Kavling', $byMkdt[2]['jenis_batal']);
        $this->assertSame(500000.0, $byMkdt[2]['sudah_bayar']);

        $this->assertArrayHasKey(3, $byMkdt);
        $this->assertSame('NUP', $byMkdt[3]['jenis_batal']);
        $this->assertSame('NUP-009', $byMkdt[3]['no_nup']);
        $this->assertSame(0, $byMkdt[3]['id_kavling']);
        $this->assertSame(1, $byMkdt[3]['id_proyek']);
        $this->assertSame('keuangan_user', $byMkdt[3]['nama_pembatal']);
        $this->assertSame(2000000.0, $byMkdt[3]['total_booking']);
        $this->assertSame(2000000.0, $byMkdt[3]['sudah_bayar']);

        // 2. Filter jenis_batal = NUP & search by no_nup
        $nupOnly = $service->getRawDataTablesBatal([
            'id_proyek'   => 1,
            'jenis_batal' => 'NUP',
            'search'      => ['value' => 'NUP-009'],
        ]);
        $this->assertSame(1, $nupOnly['recordsTotal']);
        $this->assertSame(1, $nupOnly['recordsFiltered']);
        $this->assertSame(3, $nupOnly['items'][0]['id_mkdt']);

        // 3. Filter jenis_batal = Kavling
        $kavlingOnly = $service->getRawDataTablesBatal([
            'id_proyek'   => 1,
            'jenis_batal' => 'Kavling',
        ]);
        $this->assertSame(1, $kavlingOnly['recordsFiltered']);
        $this->assertSame(2, $kavlingOnly['items'][0]['id_mkdt']);

        // 4. Filter status_refund = 0 (hanya NUP yang perlu_refund = 0) dan 1 (hanya Kavling yang perlu_refund = 1)
        $noRefund = $service->getRawDataTablesBatal(['id_proyek' => 1, 'status_refund' => '0']);
        $this->assertSame(1, $noRefund['recordsFiltered']);
        $this->assertSame(3, $noRefund['items'][0]['id_mkdt']);

        $needRefund = $service->getRawDataTablesBatal(['id_proyek' => 1, 'status_refund' => '1']);
        $this->assertSame(1, $needRefund['recordsFiltered']);
        $this->assertSame(2, $needRefund['items'][0]['id_mkdt']);

        // 4b. Filter periode_batal (menguji ekspresi COALESCE tanggal batal MKDT/Keuangan)
        $periodeBatal = $service->getRawDataTablesBatal([
            'id_proyek'     => 1,
            'periode_batal' => '2026-11-18 to 2026-11-25',
        ]);
        $this->assertSame(1, $periodeBatal['recordsFiltered']);
        $this->assertSame(3, $periodeBatal['items'][0]['id_mkdt']);

        // 5. Legacy DataTables endpoint tetap kompatibel dan menampilkan badge NUP + no_nup + sudah_bayar
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'draw'        => 1,
            'start'       => 0,
            'length'      => 10,
            'id_proyek'   => 1,
            'jenis_batal' => 'NUP',
            'search'      => ['value' => ''],
            'columns'     => [],
        ];
        $_REQUEST = $_POST;
        Services::resetSingle('request');
        $nupDtResponse = $service->getDataTablesBatal(Services::request());
        $nupDtPayload  = json_decode((string) $nupDtResponse->getBody(), true);
        $this->assertSame(1, $nupDtPayload['recordsFiltered']);
        $nupRow = $nupDtPayload['data'][0];
        $this->assertStringContainsString('badge-info', (string) $nupRow[1]);
        $this->assertStringContainsString('NUP', (string) $nupRow[1]);
        $this->assertSame('NUP-009', $nupRow[2]);
        $this->assertSame('-', $nupRow[3]);
        $this->assertSame('Konsumen NUP Batal', $nupRow[7]);
        $this->assertSame('2,000,000', $nupRow[11]);
    }

    public function testPoskonBatalPdfViewAndXlsxExportRenderCancelledNupRows(): void
    {
        $db = Database::connect('tests', true);
        $this->seedPoskonSqliteSchema($db);
        $this->seedCancelledNupFixture($db);

        $builder = (new PosisiKonsumenRepository($db))->getQueryBatal();
        (new PosisiKonsumenRepository($db))->applyBatalFilters($builder, [
            'id_proyek'   => 1,
            'jenis_batal' => 'NUP',
        ]);
        $rows = $builder->get()->getResult();

        $html = view('pdf/poskon-batal', [
            'poskon'      => $rows,
            'status'      => 'Batal',
            'nama_proyek' => 'Grand Harmoni',
        ]);
        $this->assertStringContainsString('Grand Harmoni', $html);
        $this->assertStringContainsString('NUP', $html);
        $this->assertStringContainsString('NUP-009', $html);
        $this->assertStringContainsString('Konsumen NUP Batal', $html);
        $this->assertStringContainsString('2000000', $html);

        $emptyHtml = view('pdf/poskon-batal', [
            'poskon'      => [],
            'status'      => 'Batal',
            'nama_proyek' => 'Grand Harmoni',
        ]);
        $this->assertStringContainsString('Tidak ada data sesuai filter', $emptyHtml);

        $printService = new PrintService();
        $result       = $printService->exportPoskonXlsx(1, null, null, 'batal', ['jenis_batal' => 'NUP']);
        $this->assertTrue($result['status']);
        $this->assertSame('xlsx', $result['tipe']);
        $savedPath = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'private_uploads' . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, rtrim($result['path'], '/')) . DIRECTORY_SEPARATOR . $result['randomName'];
        if (is_file($savedPath)) {
            $this->createdExportFiles[] = $savedPath;
        }
    }

    public function testNupServiceCancelNupValidatesUpdatesDatabaseLogsHistoryAndNotifies(): void
    {
        $db         = $this->createMock(BaseConnection::class);
        $nupRepo    = $this->createMock(NupRepository::class);
        $fileAccess = $this->createMock(FileAccessService::class);
        $history    = $this->createMock(MkdtHistoryService::class);
        $notifikasi = $this->createMock(NotifikasiService::class);

        $service = new NupService($db, $nupRepo, $fileAccess, $history, $notifikasi);

        // 1. Validasi keterangan wajib diisi
        try {
            $service->cancelNup(['id_mkdt' => 15, 'keterangan_batal' => '   '], null, 7, [4]);
            $this->fail('Expected ServiceException for empty keterangan_batal');
        } catch (\App\Exceptions\ServiceException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }

        // 2. Happy path dengan upload surat batal & Keuangan actor (group 3)
        $nupRow = [
            'id_mkdt'       => 15,
            'id_konsumen'   => 91,
            'id_proyek'     => 3,
            'id_kavling'    => null,
            'no_nup'        => 'NUP-015',
            'nama_konsumen' => 'Siti NUP',
            'status_mkdt'   => 'NUP',
            'is_batal'      => 0,
        ];

        $nupRepo->expects($this->once())
            ->method('getNupDetail')
            ->with(15, true)
            ->willReturn($nupRow);

        $uploadedFile = $this->createMock(UploadedFile::class);
        $uploadedFile->method('getError')->willReturn(UPLOAD_ERR_OK);
        $uploadedFile->method('isValid')->willReturn(true);
        $uploadedFile->method('hasMoved')->willReturn(false);
        $uploadedFile->method('getClientExtension')->willReturn('pdf');
        $uploadedFile->method('getSize')->willReturn(2048);
        $uploadedFile->method('getRandomName')->willReturn('surat_batal_nup.pdf');

        $expectedPath = 'uploads/batal/' . date('Ymd') . '/surat_batal_nup.pdf';
        $fileAccess->expects($this->once())
            ->method('storeAs')
            ->with($uploadedFile, 'uploads/batal/' . date('Ymd') . '/', 'surat_batal_nup.pdf')
            ->willReturn($expectedPath);
        $fileAccess->expects($this->once())
            ->method('accessUrl')
            ->with('mkdt_surat_batal', 15)
            ->willReturn('https://example.test/files/mkdt_surat_batal/15');

        $db->expects($this->once())->method('transStart');
        $db->expects($this->once())->method('transComplete');
        $db->expects($this->once())->method('transStatus')->willReturn(true);

        $nupRepo->expects($this->once())
            ->method('updateBatalNup')
            ->with(
                15,
                $this->callback(function (array $data) use ($expectedPath): bool {
                    return ($data['status_mkdt'] ?? null) === 'Batal'
                        && ($data['is_batal'] ?? null) === 1
                        && ($data['perlu_refund'] ?? null) === 1
                        && ($data['keterangan_batal'] ?? null) === 'Mundur sebelum pilih unit'
                        && ($data['surat_batal'] ?? null) === $expectedPath
                        && ($data['keuangan_batal_oleh'] ?? null) === 7
                        && !empty($data['keuangan_batal_tgl'])
                        && !isset($data['mkdt_batal_oleh']);
                })
            )
            ->willReturn(true);

        $history->expects($this->once())
            ->method('log')
            ->with(
                0,
                15,
                MkdtHistoryService::ACTION_BATAL_BOOKING,
                $this->stringContains('NUP-015'),
                $nupRow,
                $this->arrayHasKey('surat_batal'),
                7,
                $this->callback(static fn (array $meta): bool => ($meta['jenis_batal'] ?? null) === 'NUP' && ($meta['no_nup'] ?? null) === 'NUP-015')
            )
            ->willReturn(true);

        $notifikasi->expects($this->once())
            ->method('tambah_notif')
            ->with(
                '3;4;9',
                $this->stringContains('NUP-015'),
                7,
                null,
                91,
                NotificationEvent::BATAL_BOOKING,
                3,
                'list-kavling/batal'
            )
            ->willReturn(456);

        $res = $service->cancelNup([
            'id_mkdt'          => 15,
            'keterangan_batal' => 'Mundur sebelum pilih unit',
            'perlu_refund'     => 1,
        ], $uploadedFile, 7, [3]);

        $this->assertSame(15, $res['id_mkdt']);
        $this->assertSame('Batal', $res['status_mkdt']);
        $this->assertSame(1, $res['is_batal']);
        $this->assertSame('NUP-015', $res['no_nup']);
        $this->assertSame($expectedPath, $res['surat_batal']);
        $this->assertSame('https://example.test/files/mkdt_surat_batal/15', $res['surat_batal_access_url']);
    }

    public function testControllerExportPoskonForwardsBatalFiltersToService(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'id_proyek'       => 1,
            'id_cluster'      => 2,
            'id_jalan'        => 3,
            'periode_booking' => '2026-11-01 to 2026-11-30',
            'periode_batal'   => '2026-12-01 to 2026-12-04',
            'jenis_batal'     => 'NUP',
            'status_refund'   => '1',
            'search'          => 'NUP-009',
            'export_token'    => 'tok_batal_1',
        ];
        $_REQUEST = $_POST;
        Services::resetSingle('request');
        $request  = Services::request();
        $response = Services::response();

        $service = $this->createMock(PosisiKonsumenService::class);
        $service->expects($this->once())
            ->method('exportPoskon')
            ->with(
                'xlsx',
                'batal',
                $this->callback(static function (array $filters): bool {
                    return (int) ($filters['id_proyek'] ?? 0) === 1
                        && ($filters['periode_booking'] ?? null) === '2026-11-01 to 2026-11-30'
                        && ($filters['periode_batal'] ?? null) === '2026-12-01 to 2026-12-04'
                        && ($filters['jenis_batal'] ?? null) === 'NUP'
                        && ($filters['status_refund'] ?? null) === '1'
                        && ($filters['search'] ?? null) === 'NUP-009'
                        && ($filters['export_token'] ?? null) === 'tok_batal_1';
                }),
                $this->isType('int')
            )
            ->willReturn([
                'status'     => true,
                'message'    => 'File berhasil disimpan di server',
                'tipe'       => 'xlsx',
                'randomName' => 'test.xlsx',
                'filename'   => 'Poskon.xlsx',
                'path'       => 'upload/poskon/202612/',
            ]);

        $controller = new PosisiKonsumenController($service);
        $controller->initController($request, $response, Services::logger());
        $res = $controller->exportPoskon('xlsx', 'batal');

        $payload = json_decode((string) $res->getBody(), true);
        $this->assertTrue($payload['status']);
    }

    public function testControllerJsonPostWithFormatRawQueryReturnsRawEnvelopeAcrossEndpoints(): void
    {
        $db = Database::connect('tests', true);
        $this->seedPoskonSqliteSchema($db);
        $this->seedCancelledNupFixture($db);

        $service = new PosisiKonsumenService(
            new PosisiKonsumenRepository($db),
            $this->createMock(ActiveProyekService::class)
        );

        // 1. POST JSON + ?format=raw pada datatable
        $request = $this->makeJsonPostRequest('api/mkdt/posisi-konsumen/datatable?format=raw', [
            'page'           => 1,
            'per_page'       => 25,
            'search'         => '',
            'id_proyek'      => 1,
            'status_kavling' => 'aktif',
        ]);
        $controller = new PosisiKonsumenController($service);
        $controller->initController($request, Services::response(), Services::logger());
        $res     = $controller->getDataTables();
        $payload = json_decode((string) $res->getBody(), true);

        $this->assertSame(200, $res->getStatusCode());
        $this->assertTrue($payload['success']);
        $this->assertSame(1, $payload['data']['recordsTotal']);
        $this->assertSame(1, $payload['data']['meta']['page']);
        $this->assertSame(25, $payload['data']['meta']['per_page']);
        $this->assertSame('Konsumen Aktif', $payload['data']['items'][0]['nama_konsumen']);

        // 2. POST JSON + ?format=raw pada datatable-akad
        $akadRequest = $this->makeJsonPostRequest('api/mkdt/posisi-konsumen/datatable-akad?format=raw', [
            'page'      => 1,
            'per_page'  => 25,
            'search'    => '',
            'id_proyek' => 1,
        ]);
        $akadController = new PosisiKonsumenController($service);
        $akadController->initController($akadRequest, Services::response(), Services::logger());
        $akadRes     = $akadController->getDataTablesAkad();
        $akadPayload = json_decode((string) $akadRes->getBody(), true);

        $this->assertSame(200, $akadRes->getStatusCode());
        $this->assertTrue($akadPayload['success']);
        $this->assertSame(0, $akadPayload['data']['recordsTotal']);
        $this->assertSame([], $akadPayload['data']['items']);

        // 3. POST JSON + ?format=raw pada datatable-batal (juga uji fallback X-Project-Id)
        $batalRequest = $this->makeJsonPostRequest(
            'api/mkdt/posisi-konsumen/datatable-batal?format=raw',
            ['page' => 1, 'per_page' => 25, 'search' => 'NUP-009'],
            ['X-Project-Id' => '1']
        );
        $batalController = new PosisiKonsumenController($service);
        $batalController->initController($batalRequest, Services::response(), Services::logger());
        $batalRes     = $batalController->getDataTablesBatal();
        $batalPayload = json_decode((string) $batalRes->getBody(), true);

        $this->assertSame(200, $batalRes->getStatusCode());
        $this->assertTrue($batalPayload['success']);
        $this->assertSame(1, $batalPayload['data']['recordsFiltered']);
        $this->assertSame('NUP-009', $batalPayload['data']['items'][0]['no_nup']);

        // 4. POST JSON dengan format=raw di JSON body (tanpa query string) tetap diterima
        $bodyRawRequest = $this->makeJsonPostRequest('api/mkdt/posisi-konsumen/datatable', [
            'format'         => 'raw',
            'page'           => 1,
            'per_page'       => 10,
            'id_proyek'      => 1,
            'status_kavling' => 'aktif',
        ]);
        $bodyRawController = new PosisiKonsumenController($service);
        $bodyRawController->initController($bodyRawRequest, Services::response(), Services::logger());
        $bodyRawPayload = json_decode((string) $bodyRawController->getDataTables()->getBody(), true);
        $this->assertTrue($bodyRawPayload['success']);
        $this->assertCount(1, $bodyRawPayload['data']['items']);

        // 5. POST JSON + ?format=raw pada exportPoskon dan getRiwayatExport
        $mockService = $this->createMock(PosisiKonsumenService::class);
        $mockService->expects($this->once())
            ->method('exportPoskon')
            ->with(
                'xlsx',
                'aktif',
                $this->callback(static fn (array $filters): bool => (int) ($filters['id_proyek'] ?? 0) === 1
                    && ($filters['search'] ?? null) === 'Budi'
                    && ($filters['export_token'] ?? null) === 'tok_raw_1'),
                $this->isType('int')
            )
            ->willReturn([
                'status'     => true,
                'message'    => 'File berhasil disimpan di server',
                'tipe'       => 'xlsx',
                'randomName' => 'raw.xlsx',
                'filename'   => 'Poskon.xlsx',
                'path'       => 'upload/poskon/202612/',
            ]);
        $mockService->expects($this->once())
            ->method('getRiwayatExport')
            ->with(1, 'Aktif')
            ->willReturn([]);

        $exportReq = $this->makeJsonPostRequest('api/mkdt/posisi-konsumen/export/xlsx/aktif?format=raw', [
            'id_proyek'    => 1,
            'search'       => 'Budi',
            'export_token' => 'tok_raw_1',
        ]);
        $exportCtrl = new PosisiKonsumenController($mockService);
        $exportCtrl->initController($exportReq, Services::response(), Services::logger());
        $exportRes     = $exportCtrl->exportPoskon('xlsx', 'aktif');
        $exportPayload = json_decode((string) $exportRes->getBody(), true);
        $this->assertSame(200, $exportRes->getStatusCode());
        $this->assertTrue($exportPayload['success']);
        $this->assertSame('raw.xlsx', $exportPayload['data']['randomName']);

        $riwayatReq  = $this->makeJsonPostRequest('api/mkdt/posisi-konsumen/riwayat/Aktif?format=raw', ['id_proyek' => 1]);
        $riwayatCtrl = new PosisiKonsumenController($mockService);
        $riwayatCtrl->initController($riwayatReq, Services::response(), Services::logger());
        $riwayatRes     = $riwayatCtrl->getRiwayatExport('Aktif');
        $riwayatPayload = json_decode((string) $riwayatRes->getBody(), true);
        $this->assertSame(200, $riwayatRes->getStatusCode());
        $this->assertTrue($riwayatPayload['success']);
        $this->assertSame([], $riwayatPayload['data']);

        // 6. Legacy DataTables POST form (tanpa ?format=raw) tetap mengembalikan format DataTables klasik
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_GET = [];
        $_POST = [
            'draw'           => 1,
            'start'          => 0,
            'length'         => 10,
            'id_proyek'      => 1,
            'status_kavling' => 'aktif',
            'search'         => ['value' => ''],
            'columns'        => [],
        ];
        $_REQUEST = $_POST;
        Services::resetSingle('request');
        $legacyCtrl = new PosisiKonsumenController($service);
        $legacyCtrl->initController(Services::request(), Services::response(), Services::logger());
        $legacyRes     = $legacyCtrl->getDataTables();
        $legacyPayload = json_decode((string) $legacyRes->getBody(), true);
        $this->assertArrayHasKey('recordsTotal', $legacyPayload);
        $this->assertArrayNotHasKey('success', $legacyPayload);
        $this->assertSame(1, $legacyPayload['recordsTotal']);
    }

    /**
     * @param array<string, mixed>  $payload
     * @param array<string, string> $headers
     */
    private function makeJsonPostRequest(string $path, array $payload = [], array $headers = []): IncomingRequest
    {
        $uri     = new URI('http://example.com/' . ltrim($path, '/'));
        $body    = json_encode($payload, JSON_THROW_ON_ERROR);
        $request = new IncomingRequest(config('App'), $uri, $body, new UserAgent());
        $request->setMethod('POST');
        $request->setHeader('Content-Type', 'application/json');

        foreach ($headers as $name => $value) {
            $request->setHeader($name, $value);
        }

        parse_str((string) $uri->getQuery(), $queryParams);
        $request->setGlobal('get', $queryParams);

        return $request;
    }

    private function seedPoskonSqliteSchema(\CodeIgniter\Database\BaseConnection $db): void
    {
        if ($this->originalDbPrefix === null) {
            $this->originalDbPrefix = $db->getPrefix();
        }
        $db->setPrefix('');
        $db->initialize();
        if ($db->connID instanceof \SQLite3) {
            $db->connID->createFunction('GREATEST', static fn (...$args) => max($args));
        }

        $tables = [
            'mkdt' => 'CREATE TABLE IF NOT EXISTS ' . $db->prefixTable('mkdt') . ' (
                id_mkdt INTEGER PRIMARY KEY,
                id_kavling INTEGER,
                id_proyek INTEGER,
                no_nup TEXT,
                id_hargajual INTEGER,
                id_bank INTEGER,
                id_konsumen INTEGER,
                status_mkdt TEXT,
                is_batal INTEGER DEFAULT 0,
                akad INTEGER DEFAULT 0,
                akad_indent INTEGER DEFAULT 0,
                akad_tgl TEXT,
                akad_indent_tgl TEXT,
                booking_fee REAL DEFAULT 0,
                booking_tgl TEXT,
                wawancara_tgl TEXT,
                is_kpr INTEGER DEFAULT 1,
                keterangan TEXT,
                sp3k INTEGER,
                wawancara INTEGER,
                sp3k_tgl TEXT,
                sp3k_tgl_exp TEXT,
                harga_uang_muka REAL DEFAULT 0,
                harga_diskon_uang_muka REAL DEFAULT 0,
                harga_sbum REAL DEFAULT 0,
                harga_administrasi REAL DEFAULT 0,
                harga_bphtb REAL DEFAULT 0,
                harga_biaya_proses REAL DEFAULT 0,
                harga_ppn REAL DEFAULT 0,
                harga_penambahan REAL DEFAULT 0,
                harga_penambahan_tanah REAL DEFAULT 0,
                harga_kpr REAL DEFAULT 0,
                harga_kpr_acc REAL DEFAULT 0,
                keterangan_status TEXT,
                keterangan_batal TEXT,
                perlu_refund INTEGER DEFAULT 0,
                mkdt_batal_tgl TEXT,
                mkdt_batal_oleh INTEGER,
                keuangan_batal_tgl TEXT,
                keuangan_batal_oleh INTEGER,
                add_by INTEGER,
                edit_by INTEGER
            )',
            'kavling' => 'CREATE TABLE IF NOT EXISTS ' . $db->prefixTable('kavling') . ' (
                id_kavling INTEGER PRIMARY KEY,
                id_mkdt INTEGER,
                no_kavling TEXT,
                id_produksi INTEGER,
                id_tipe INTEGER,
                id_legal INTEGER,
                id_keuangan INTEGER,
                id_jalan INTEGER
            )',
            'hargajual' => 'CREATE TABLE IF NOT EXISTS ' . $db->prefixTable('hargajual') . ' (
                id INTEGER PRIMARY KEY,
                id_tipe TEXT,
                hargajual REAL
            )',
            'list_bank' => 'CREATE TABLE IF NOT EXISTS ' . $db->prefixTable('list_bank') . ' (
                id INTEGER PRIMARY KEY,
                bank TEXT
            )',
            'produksi' => 'CREATE TABLE IF NOT EXISTS ' . $db->prefixTable('produksi') . ' (
                id_produksi INTEGER PRIMARY KEY,
                progres_bangunan INTEGER DEFAULT 0,
                lpa INTEGER DEFAULT 0,
                st_jalan INTEGER DEFAULT 0,
                lpa_tanggal TEXT
            )',
            'tipe' => 'CREATE TABLE IF NOT EXISTS ' . $db->prefixTable('tipe') . ' (
                id_tipe INTEGER PRIMARY KEY,
                lb REAL,
                lt REAL,
                tipe_rumah TEXT,
                no_tipe_rumah TEXT
            )',
            'konsumen' => 'CREATE TABLE IF NOT EXISTS ' . $db->prefixTable('konsumen') . ' (
                id_konsumen INTEGER PRIMARY KEY,
                nama_konsumen TEXT,
                kode_referal TEXT,
                sales TEXT
            )',
            'legal' => 'CREATE TABLE IF NOT EXISTS ' . $db->prefixTable('legal') . ' (
                id_legal INTEGER PRIMARY KEY,
                sertifikat_split_no_hgb TEXT,
                sertifikat_split_nib TEXT,
                pbg_no TEXT,
                pbb_pecah_nop TEXT
            )',
            'jalan' => 'CREATE TABLE IF NOT EXISTS ' . $db->prefixTable('jalan') . ' (
                id_jalan INTEGER PRIMARY KEY,
                nama_jalan TEXT,
                id_cluster INTEGER
            )',
            'cluster' => 'CREATE TABLE IF NOT EXISTS ' . $db->prefixTable('cluster') . ' (
                id_cluster INTEGER PRIMARY KEY,
                id_proyek INTEGER
            )',
            'proyek' => 'CREATE TABLE IF NOT EXISTS ' . $db->prefixTable('proyek') . ' (
                id_proyek INTEGER PRIMARY KEY,
                nama_proyek TEXT
            )',
            'users' => 'CREATE TABLE IF NOT EXISTS ' . $db->prefixTable('users') . ' (
                id INTEGER PRIMARY KEY,
                username TEXT
            )',
            'mkdt_payment_summary' => 'CREATE TABLE IF NOT EXISTS ' . $db->prefixTable('mkdt_payment_summary') . ' (
                id_mkdt INTEGER PRIMARY KEY,
                total_um REAL DEFAULT 0,
                total_adm REAL DEFAULT 0,
                total_bb REAL DEFAULT 0,
                total_booking REAL DEFAULT 0
            )',
        ];

        $this->createdSqliteTables = array_keys($tables);
        foreach ($tables as $table => $ddl) {
            $db->query('DROP TABLE IF EXISTS ' . $db->prefixTable($table));
            $db->query($ddl);
        }

        $db->table('proyek')->insert(['id_proyek' => 1, 'nama_proyek' => 'Grand Harmoni']);
        $db->table('cluster')->insert(['id_cluster' => 1, 'id_proyek' => 1]);
        $db->table('jalan')->insert(['id_jalan' => 1, 'nama_jalan' => 'Jl. Mawar', 'id_cluster' => 1]);
        $db->table('tipe')->insert(['id_tipe' => 1, 'lb' => 36, 'lt' => 72, 'tipe_rumah' => '36/72', 'no_tipe_rumah' => 'T1']);
        $db->table('tipe')->insert(['id_tipe' => 2, 'lb' => 45, 'lt' => 90, 'tipe_rumah' => '45/90', 'no_tipe_rumah' => 'T2']);
        $db->table('hargajual')->insert(['id' => 1, 'id_tipe' => 'Tipe 36', 'hargajual' => 150000000]);
        $db->table('konsumen')->insert(['id_konsumen' => 1, 'nama_konsumen' => 'Konsumen Aktif', 'kode_referal' => 'REF01', 'sales' => 'Sales A']);
        $db->table('konsumen')->insert(['id_konsumen' => 2, 'nama_konsumen' => 'Konsumen Batal', 'kode_referal' => 'REF02', 'sales' => 'Sales B']);
        $db->table('kavling')->insert(['id_kavling' => 1, 'id_mkdt' => 1, 'no_kavling' => 'A1', 'id_tipe' => 1, 'id_jalan' => 1]);
        $db->table('kavling')->insert(['id_kavling' => 2, 'id_mkdt' => 99, 'no_kavling' => 'B2', 'id_tipe' => 2, 'id_jalan' => 1]);

        $db->table('mkdt')->insert([
            'id_mkdt'                => 1,
            'id_kavling'             => 1,
            'id_hargajual'           => 1,
            'id_konsumen'            => 1,
            'status_mkdt'            => 'Booking',
            'akad'                   => 0,
            'akad_indent'            => 0,
            'booking_tgl'            => '2026-11-01',
            'is_kpr'                 => 1,
            'harga_uang_muka'        => 1000000,
            'harga_diskon_uang_muka' => 1500000, // um_raw = -500_000, um = 0
            'harga_administrasi'     => 2000000,
            'keterangan_status'      => 'STATUS_AKHIR_29',
        ]);
        $db->table('mkdt_payment_summary')->insert(['id_mkdt' => 1, 'total_um' => 0, 'total_adm' => 1000000, 'total_bb' => 0]);

        $db->table('mkdt')->insert([
            'id_mkdt'                => 2,
            'id_kavling'             => 2,
            'id_hargajual'           => 999, // left join miss -> hargajual.id_tipe is NULL
            'id_konsumen'            => 2,
            'status_mkdt'            => 'Batal',
            'booking_tgl'            => '2026-11-02',
            'is_kpr'                 => 1,
            'harga_uang_muka'        => 1000000,
            'harga_diskon_uang_muka' => 1500000, // um_raw = -500_000
            'harga_administrasi'     => 2000000, // um_raw + adm + bb = 1_500_000
            'keterangan_batal'       => 'Mundur',
            'perlu_refund'           => 1,
            'mkdt_batal_tgl'         => '2026-11-15',
        ]);
        $db->table('mkdt_payment_summary')->insert(['id_mkdt' => 2, 'total_um' => 0, 'total_adm' => 500000, 'total_bb' => 0]);
    }

    private function seedCancelledNupFixture(\CodeIgniter\Database\BaseConnection $db): void
    {
        $db->table('users')->insert(['id' => 5, 'username' => 'keuangan_user']);
        $db->table('konsumen')->insert(['id_konsumen' => 3, 'nama_konsumen' => 'Konsumen NUP Batal', 'kode_referal' => 'REF03', 'sales' => 'Sales C']);
        $db->table('mkdt')->insert([
            'id_mkdt'             => 3,
            'id_kavling'          => null,
            'id_proyek'           => 1,
            'no_nup'              => 'NUP-009',
            'id_konsumen'         => 3,
            'status_mkdt'         => 'Batal',
            'is_batal'            => 1,
            'booking_fee'         => 2000000,
            'booking_tgl'         => '2026-11-05',
            'is_kpr'              => 1,
            'keterangan_batal'    => 'Batal NUP Test',
            'perlu_refund'        => 0,
            'keuangan_batal_tgl'  => '2026-11-20 10:15:00',
            'keuangan_batal_oleh' => 5,
        ]);
        $db->table('mkdt_payment_summary')->insert([
            'id_mkdt'       => 3,
            'total_um'      => 0,
            'total_adm'     => 0,
            'total_bb'      => 0,
            'total_booking' => 2000000,
        ]);
    }

    private function compileStatusKavlingSql(string $statusKavling): string
    {
        $builder = $this->repository->getBaseQuery(null);
        $this->repository->applyStatusKavlingFilter($builder, $statusKavling);

        return $builder->getCompiledSelect();
    }
}
