<?php

use App\Services\Copilot\TelegramMarkdownFormatter;
use CodeIgniter\Test\CIUnitTestCase;

final class TelegramMarkdownFormatterTest extends CIUnitTestCase
{
    private TelegramMarkdownFormatter $formatter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->formatter = new TelegramMarkdownFormatter();
    }

    public function testConvertsBoldItalicAndPreservesIdentifiers(): void
    {
        $md = "Halo **Budi** dan *Siti*, ini _catatan penting_ serta ***sorotan utama***.\n"
            . 'Tool: get_booking_per_bulan oleh @nama_user.';

        $html = $this->formatter->toTelegramHtml($md);

        $this->assertStringContainsString('<b>Budi</b>', $html);
        $this->assertStringContainsString('<b>Siti</b>', $html);
        $this->assertStringContainsString('<i>catatan penting</i>', $html);
        $this->assertStringContainsString('<b><i>sorotan utama</i></b>', $html);
        $this->assertStringContainsString('get_booking_per_bulan', $html);
        $this->assertStringContainsString('@nama_user', $html);
        $this->assertStringNotContainsString('<i>booking', $html);
        $this->assertStringNotContainsString('<i>user', $html);
    }

    public function testConvertsHeadingsBulletsBlockquotesAndEscapesHtmlEntities(): void
    {
        $md = "### Ringkasan **Proyek** A & B\n"
            . "* Unit < 5 terjual\n"
            . "- Sisa > 10 unit\n"
            . "> Data resmi dari sistem";

        $html = $this->formatter->toTelegramHtml($md);

        $this->assertStringContainsString('<b>Ringkasan Proyek A &amp; B</b>', $html);
        $this->assertStringNotContainsString('<b><b>', $html);
        $this->assertStringContainsString('• Unit &lt; 5 terjual', $html);
        $this->assertStringContainsString('• Sisa &gt; 10 unit', $html);
        $this->assertStringContainsString('│ <i>Data resmi dari sistem</i>', $html);
    }

    public function testProtectsFencedAndInlineCodeFromFormattingAndEscapesHtml(): void
    {
        $md = "Gunakan `get_booking_per_bulan` dengan syarat `x < 10 & y > 2`.\n\n"
            . "```sql\nSELECT * FROM tb_booking WHERE nominal < 5000000 AND status = 'AKTIF';\n```";

        $html = $this->formatter->toTelegramHtml($md);

        $this->assertStringContainsString('<code>get_booking_per_bulan</code>', $html);
        $this->assertStringContainsString('<code>x &lt; 10 &amp; y &gt; 2</code>', $html);
        $this->assertStringContainsString("<pre>SELECT * FROM tb_booking WHERE nominal &lt; 5000000 AND status = 'AKTIF';</pre>", $html);
        $this->assertStringNotContainsString('<b>FROM', $html);
    }

    public function testConvertsTwoAndThreeColumnPipeTablesIntoMobileFriendlyLists(): void
    {
        $md2 = "| Proyek | Booking |\n"
            . "| --- | --- |\n"
            . "| **Palastri** | 12 |\n"
            . "| Sanggar Indah | 8 |";

        $chunks2 = $this->formatter->formatToHtmlChunks($md2);
        $this->assertCount(1, $chunks2);
        $this->assertStringNotContainsString('| --- |', $chunks2[0]['html']);
        $this->assertStringContainsString('• <b>Palastri</b> — Booking: 12', $chunks2[0]['html']);
        $this->assertStringContainsString('• <b>Sanggar Indah</b> — Booking: 8', $chunks2[0]['html']);

        $md3 = "| Konsumen | Blok | Nominal |\n"
            . "| --- | :---: | ---: |\n"
            . "| Andi Wijaya | A-12 | Rp 5.000.000 |\n"
            . "| Budi Santoso | B-03 | Rp 3.250.000 |";

        $chunks3 = $this->formatter->formatToHtmlChunks($md3);
        $this->assertCount(1, $chunks3);
        $this->assertStringNotContainsString('| --- |', $chunks3[0]['html']);
        $this->assertStringContainsString("1. <b>Andi Wijaya</b>\n   Blok: A-12 | Nominal: Rp 5.000.000", $chunks3[0]['html']);
        $this->assertStringContainsString("2. <b>Budi Santoso</b>\n   Blok: B-03 | Nominal: Rp 3.250.000", $chunks3[0]['html']);
    }

    public function testChunkingNeverSplitsHtmlTagsOrExceedsMaxLength(): void
    {
        $lines = [];
        for ($i = 1; $i <= 40; $i++) {
            $lines[] = "• **Konsumen {$i}** — Proyek _Sanggar_ dengan nominal **Rp {$i}.000.000** & status `AKTIF`";
        }
        $md = implode("\n\n", $lines);

        $maxLen = 350;
        $chunks = $this->formatter->formatToHtmlChunks($md, $maxLen);

        $this->assertGreaterThan(3, count($chunks));
        foreach ($chunks as $chunk) {
            $html = $chunk['html'];
            $this->assertLessThanOrEqual($maxLen, mb_strlen($html, 'UTF-8'));
            $this->assertSame(substr_count($html, '<b>'), substr_count($html, '</b>'));
            $this->assertSame(substr_count($html, '<i>'), substr_count($html, '</i>'));
            $this->assertSame(substr_count($html, '<code>'), substr_count($html, '</code>'));
            $this->assertSame(substr_count($html, '<pre>'), substr_count($html, '</pre>'));
        }
    }

    public function testPlainTextFallbackStripsMarkdownSafely(): void
    {
        $md = "### **Judul Laporan**\n"
            . "* **Budi** _lunas_ via `get_booking_per_bulan`\n\n"
            . "| Nama | Total |\n| --- | --- |\n| Siti | 2 |";

        $plain = $this->formatter->toPlainTextFallback($md);

        $this->assertStringNotContainsString('**', $plain);
        $this->assertStringNotContainsString('###', $plain);
        $this->assertStringNotContainsString('`', $plain);
        $this->assertStringContainsString('Judul Laporan', $plain);
        $this->assertStringContainsString('• Budi lunas via get_booking_per_bulan', $plain);
        $this->assertStringContainsString('• Siti — Total: 2', $plain);
    }
}
