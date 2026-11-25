<?php

namespace App\Commands;

use App\Exceptions\ServiceException;
use App\Repositories\Copilot\MemoryRepository;
use App\Services\Copilot\CopilotOrchestrator;
use App\Services\Copilot\LlmProviderException;
use App\Services\Copilot\LlmProviderFactory;
use App\Services\Copilot\MemoryService;
use App\Services\Copilot\PiiGuard;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class CopilotSummarize extends BaseCommand
{
    protected $group       = 'Copilot';
    protected $name        = 'copilot:summarize';
    protected $description = 'Merangkum riwayat percakapan lama user menjadi 1 memori pribadi ringkas (auto_summary).';
    protected $usage       = 'copilot:summarize [--user=<id>] [--min-messages=20] [--dry-run]';
    protected $options     = [
        '--user'         => 'ID user tertentu yang ingin dirangkum (opsional)',
        '--min-messages' => 'Minimal pesan lama di luar window riwayat aktif (default 20)',
        '--dry-run'      => 'Simulasi tanpa memanggil LLM atau menyimpan perubahan ke database',
    ];

    public function run(array $params)
    {
        $userOpt = CLI::getOption('user');
        $filterUserId = null;
        if ($userOpt !== null && trim((string) $userOpt) !== '') {
            $filterUserId = (int) $userOpt;
            if ($filterUserId <= 0) {
                CLI::error('Opsi --user harus berupa ID user integer positif.');
                return;
            }
        }

        $minOpt = CLI::getOption('min-messages');
        $minMessages = $minOpt !== null && trim((string) $minOpt) !== '' ? (int) $minOpt : 20;
        if ($minMessages <= 0) {
            CLI::error('Opsi --min-messages harus berupa integer positif.');
            return;
        }

        $dryRun = (bool) CLI::getOption('dry-run');

        $db = db_connect();
        if (! $db->tableExists('copilot_messages') || ! $db->tableExists('copilot_memories')) {
            CLI::write('Tabel copilot_messages atau copilot_memories belum tersedia.', 'yellow');
            return;
        }

        $threshold = CopilotOrchestrator::DEFAULT_HISTORY_LIMIT + $minMessages;

        $builder = $db->table('copilot_messages')
            ->select('user_id, COUNT(*) AS total_messages')
            ->whereIn('role', ['user', 'assistant'])
            ->groupBy('user_id')
            ->having('COUNT(*) >', $threshold);

        if ($filterUserId !== null) {
            $builder->where('user_id', $filterUserId);
        }

        $candidates = $builder->orderBy('user_id', 'ASC')->get()->getResultArray();
        if ($candidates === []) {
            CLI::write(
                sprintf('Tidak ada user yang memenuhi ambang batas (> %d pesan) untuk dirangkum.', $threshold),
                'yellow'
            );
            return;
        }

        $provider = null;
        if (! $dryRun) {
            try {
                $provider = (new LlmProviderFactory())->make();
            } catch (LlmProviderException $e) {
                CLI::write('Ringkasan dibatalkan: ' . $e->getMessage(), 'yellow');
                return;
            } catch (\Throwable $e) {
                CLI::error('Gagal menginisialisasi provider LLM: ' . $e->getMessage());
                return;
            }
        }

        $config = config('Copilot');
        $piiGuard = new PiiGuard();
        $memoryRepo = new MemoryRepository($db);
        $memoryService = new MemoryService($memoryRepo, null, $piiGuard, null, $config);
        $maxContentLength = max(100, (int) ($config->memoryMaxContentLength ?? 500));

        $summarizedCount = 0;

        foreach ($candidates as $candidate) {
            $userId = (int) ($candidate['user_id'] ?? 0);
            $totalMessages = (int) ($candidate['total_messages'] ?? 0);
            if ($userId <= 0) {
                continue;
            }

            $olderRows = $db->table('copilot_messages')
                ->select('id, channel, role, content, created_at')
                ->where('user_id', $userId)
                ->whereIn('role', ['user', 'assistant'])
                ->orderBy('id', 'DESC')
                ->limit(50, CopilotOrchestrator::DEFAULT_HISTORY_LIMIT)
                ->get()
                ->getResultArray();

            if ($olderRows === []) {
                continue;
            }

            $olderRows = array_reverse($olderRows);
            $existingSummary = $this->findExistingAutoSummary($memoryRepo, $userId);

            if ($dryRun) {
                CLI::write(
                    sprintf(
                        '[DRY-RUN] User #%d: total %d pesan, %d pesan lama siap dirangkum (%s).',
                        $userId,
                        $totalMessages,
                        count($olderRows),
                        $existingSummary !== null ? 'update summary #' . $existingSummary['id'] : 'buat summary baru'
                    ),
                    'cyan'
                );
                $summarizedCount++;
                continue;
            }

            $transcriptLines = [];
            foreach ($olderRows as $row) {
                $role = (string) ($row['role'] ?? 'user');
                $cleanText = $piiGuard->redactText((string) ($row['content'] ?? ''))['text'];
                $singleLine = trim((string) (preg_replace('/\s+/u', ' ', $cleanText) ?? ''));
                if ($singleLine === '') {
                    continue;
                }
                if (mb_strlen($singleLine, 'UTF-8') > 220) {
                    $singleLine = mb_substr($singleLine, 0, 217, 'UTF-8') . '...';
                }
                $transcriptLines[] = strtoupper($role) . ': ' . $singleLine;
            }

            if ($transcriptLines === []) {
                continue;
            }

            $promptBody = implode("\n", $transcriptLines);
            if ($existingSummary !== null && ! empty($existingSummary['content'])) {
                $promptBody = "Ringkasan sebelumnya:\n" . $existingSummary['content'] . "\n\nPercakapan lama tambahan:\n" . $promptBody;
            }

            try {
                $response = $provider->chat([
                    [
                        'role'    => 'system',
                        'content' => 'Ringkas percakapan berikut menjadi 1 paragraf singkat Bahasa Indonesia (maksimal 450 karakter) tentang preferensi kerja, gaya laporan, dan topik proyek yang sering dibahas user. DILARANG mencantumkan NIK, NPWP, email, nomor HP, atau angka transaksi operasional.',
                    ],
                    [
                        'role'    => 'user',
                        'content' => $promptBody,
                    ],
                ]);

                $summaryRaw = trim($response->text);
                $summaryClean = trim((string) (preg_replace('/\s+/u', ' ', $piiGuard->redactText($summaryRaw)['text']) ?? ''));
                if ($summaryClean === '') {
                    CLI::write(sprintf('Lewati user #%d: hasil ringkasan kosong.', $userId), 'yellow');
                    continue;
                }

                if (mb_strlen($summaryClean, 'UTF-8') > $maxContentLength) {
                    $summaryClean = mb_substr($summaryClean, 0, $maxContentLength - 3, 'UTF-8') . '...';
                }

                if ($existingSummary !== null) {
                    $memoryService->updateMemory($userId, (int) $existingSummary['id'], [
                        'title'      => 'Ringkasan Percakapan Otomatis',
                        'content'    => $summaryClean,
                        'importance' => 2,
                        'is_active'  => 1,
                    ]);
                    CLI::write(sprintf('User #%d: summary #%d berhasil diperbarui.', $userId, (int) $existingSummary['id']), 'green');
                } else {
                    $created = $memoryService->createMemory($userId, [
                        'scope'      => 'user',
                        'category'   => 'summary',
                        'title'      => 'Ringkasan Percakapan Otomatis',
                        'content'    => $summaryClean,
                        'importance' => 2,
                    ], 'auto_summary');
                    CLI::write(sprintf('User #%d: summary #%d berhasil dibuat.', $userId, (int) ($created['id'] ?? 0)), 'green');
                }

                $summarizedCount++;
            } catch (ServiceException | LlmProviderException $e) {
                CLI::write(sprintf('Lewati user #%d: %s', $userId, $e->getMessage()), 'yellow');
            } catch (\Throwable $e) {
                CLI::write(sprintf('Gagal merangkum user #%d: %s', $userId, $e->getMessage()), 'red');
            }
        }

        CLI::write(
            sprintf('Selesai memproses ringkasan untuk %d user.', $summarizedCount),
            'green'
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findExistingAutoSummary(MemoryRepository $memoryRepo, int $userId): ?array
    {
        $userMemories = $memoryRepo->findManageableForUser($userId, false, 'user');
        foreach ($userMemories as $item) {
            if (($item['category'] ?? '') === 'summary' && ($item['source'] ?? '') === 'auto_summary') {
                return $item;
            }
        }

        return null;
    }
}
