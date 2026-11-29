<?php

use App\Repositories\Mkdt\PosisiKonsumenRepository;
use App\Services\Mkdt\PosisiKonsumenService;
use App\Services\PrintService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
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

        $_POST = [];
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
        $batalSql = $this->repository->getQueryBatal()->getCompiledSelect(false);
        $this->assertStringContainsString("`{$prefix}hargajual`.`id_tipe`", $batalSql);
        $this->assertStringContainsString('as um_raw,', $batalSql);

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
                id_hargajual INTEGER,
                id_bank INTEGER,
                id_konsumen INTEGER,
                status_mkdt TEXT,
                akad INTEGER DEFAULT 0,
                akad_indent INTEGER DEFAULT 0,
                akad_tgl TEXT,
                akad_indent_tgl TEXT,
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
                id_komplain INTEGER,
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
                total_bb REAL DEFAULT 0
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

    private function compileStatusKavlingSql(string $statusKavling): string
    {
        $builder = $this->repository->getBaseQuery(null);
        $this->repository->applyStatusKavlingFilter($builder, $statusKavling);

        return $builder->getCompiledSelect();
    }
}
