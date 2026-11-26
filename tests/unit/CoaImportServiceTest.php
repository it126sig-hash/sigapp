<?php

use App\Exceptions\ServiceException;
use App\Repositories\Keuangan\CoaRepository;
use App\Services\Keuangan\CoaService;
use CodeIgniter\Test\CIUnitTestCase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class CoaImportServiceTest extends CIUnitTestCase
{
    private const ACCURATE_FIXTURE_PATH = 'C:/Users/Salivs/.gemini/antigravity/brain/daed95a0-2361-4a7b-9734-46f9a1fd59f3/.user_uploaded/media_1795580753720_b06319c0.xlsx';

    /** @var string[] */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->tempFiles = [];

        parent::tearDown();
    }

    public function testParseAccurateRealExportFile(): void
    {
        if (! is_file(self::ACCURATE_FIXTURE_PATH)) {
            $this->markTestSkipped('Fixture Excel Accurate tidak tersedia di lingkungan ini.');
        }

        $service = new CoaService($this->createMock(CoaRepository::class));
        $result  = $service->parseExcelFile(self::ACCURATE_FIXTURE_PATH);

        $this->assertSame(0, $result['summary']['error_rows']);
        $this->assertSame(334, $result['summary']['valid_rows']);
        $this->assertSame(334, $result['summary']['total_rows']);
        $this->assertSame([], $result['errors']);

        $byNoAkun = [];
        foreach ($result['rows'] as $row) {
            $byNoAkun[$row['no_akun']] = $row;
        }

        $this->assertArrayHasKey('100.1', $byNoAkun);
        $this->assertSame(0, $byNoAkun['100.1']['level']);
        $this->assertSame(1, $byNoAkun['100.1']['is_header']);
        $this->assertNull($byNoAkun['100.1']['parent_no_akun']);

        $this->assertArrayHasKey('100.1001', $byNoAkun);
        $this->assertSame(1, $byNoAkun['100.1001']['level']);
        $this->assertSame(0, $byNoAkun['100.1001']['is_header']);
        $this->assertSame('100.1', $byNoAkun['100.1001']['parent_no_akun']);

        $this->assertArrayHasKey('800.003', $byNoAkun);
        $this->assertSame(2, $byNoAkun['800.003']['level']);
        $this->assertSame(0, $byNoAkun['800.003']['is_header']);
        $this->assertNotNull($byNoAkun['800.003']['parent_no_akun']);
    }

    public function testParseCleanFourColumnTemplate(): void
    {
        $filePath = $this->createXlsx([
            ['No. Akun', 'Nama Akun', 'Tipe Akun', 'Tingkat Indentasi'],
            ['500', 'BEBAN OPERASIONAL', 'Beban', 0],
            ['500.01', 'BIAYA KANTOR', 'Beban', 1],
            ['500.01.001', 'ATK DAN CETAK', 'Beban', 2],
            ['500.02', 'BIAYA LISTRIK', 'Beban', 1],
        ]);

        $service = new CoaService($this->createMock(CoaRepository::class));
        $result  = $service->parseExcelFile($filePath);

        $this->assertSame(0, $result['summary']['error_rows']);
        $this->assertSame(4, $result['summary']['valid_rows']);
        $this->assertSame(2, $result['summary']['header_count']);
        $this->assertSame(2, $result['summary']['leaf_count']);

        $rows = $result['rows'];
        $this->assertSame(1, $rows[0]['is_header']);
        $this->assertNull($rows[0]['parent_no_akun']);

        $this->assertSame(1, $rows[1]['is_header']);
        $this->assertSame('500', $rows[1]['parent_no_akun']);

        $this->assertSame(0, $rows[2]['is_header']);
        $this->assertSame('500.01', $rows[2]['parent_no_akun']);

        $this->assertSame(0, $rows[3]['is_header']);
        $this->assertSame('500', $rows[3]['parent_no_akun']);
    }

    public function testParseDetectsDuplicateNoAkunCaseInsensitive(): void
    {
        $filePath = $this->createXlsx([
            ['No. Akun', 'Nama Akun', 'Tipe Akun', 'Tingkat Indentasi'],
            ['COA-100', 'KAS UTAMA', 'Kas/Bank', 0],
            ['coa-100 ', 'KAS DUPLIKAT', 'Kas/Bank', 0],
        ]);

        $service = new CoaService($this->createMock(CoaRepository::class));
        $result  = $service->parseExcelFile($filePath);

        $this->assertSame(1, $result['summary']['valid_rows']);
        $this->assertSame(1, $result['summary']['error_rows']);
        $this->assertStringContainsString('Duplikat No. Akun', $result['errors'][0]['message']);
    }

    public function testParseDetectsIndentationJump(): void
    {
        $filePath = $this->createXlsx([
            ['No. Akun', 'Nama Akun', 'Tipe Akun', 'Tingkat Indentasi'],
            ['100', 'ASET', 'Aset', 0],
            ['100.01.001', 'KAS LOMPAT LEVEL', 'Kas/Bank', 2],
        ]);

        $service = new CoaService($this->createMock(CoaRepository::class));
        $result  = $service->parseExcelFile($filePath);

        $this->assertSame(1, $result['summary']['valid_rows']);
        $this->assertSame(1, $result['summary']['error_rows']);
        $this->assertStringContainsString('Indentasi loncat dari level 0 ke level 2', $result['errors'][0]['message']);
    }

    public function testParseDetectsFirstAccountWithLevelGreaterThanZero(): void
    {
        $filePath = $this->createXlsx([
            ['No. Akun', 'Nama Akun', 'Tipe Akun', 'Tingkat Indentasi'],
            ['100.01', 'KAS TANPA INDUK', 'Kas/Bank', 1],
        ]);

        $service = new CoaService($this->createMock(CoaRepository::class));
        $result  = $service->parseExcelFile($filePath);

        $this->assertSame(0, $result['summary']['valid_rows']);
        $this->assertSame(1, $result['summary']['error_rows']);
        $this->assertStringContainsString('Baris akun pertama harus berada pada level 0', $result['errors'][0]['message']);
    }

    public function testSaveItemDefaultRejectsHeaderCoa(): void
    {
        $repo = $this->createMock(CoaRepository::class);
        $repo->method('proyekExists')->with(7)->willReturn(true);
        $repo->method('itemCashoutExists')->with(12)->willReturn(true);
        $repo->method('findById')->with(99)->willReturn((object) [
            'id'        => 99,
            'id_proyek' => 7,
            'no_akun'   => '600',
            'nama_akun' => 'BEBAN HEADER',
            'is_active' => 1,
            'is_header' => 1,
        ]);

        $service = new CoaService($repo);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage('Akun header tidak boleh dijadikan default item cashout');

        $service->saveItemDefault(7, 12, 99);
    }

    private function createXlsx(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();

        foreach ($rows as $rowIndex => $rowData) {
            foreach ($rowData as $colIndex => $value) {
                $sheet->setCellValue([$colIndex + 1, $rowIndex + 1], $value);
            }
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'coa_test_') . '.xlsx';
        $writer  = new Xlsx($spreadsheet);
        $writer->save($tmpPath);

        $this->tempFiles[] = $tmpPath;

        return $tmpPath;
    }
}
