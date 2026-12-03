<?php

namespace App\Controllers\Api\Keuangan;

use App\Controllers\Api\BaseApiController;
use App\Services\Keuangan\PenagihanService;
use App\Services\Keuangan\PencairanAkadService;
use App\Services\Keuangan\PrintService;
use CodeIgniter\HTTP\ResponseInterface;

class PrintController extends BaseApiController
{
    protected PrintService $printService;
    protected PenagihanService $penagihanService;
    protected PencairanAkadService $pencairanAkadService;

    public function __construct(
        ?PrintService $printService = null,
        ?PenagihanService $penagihanService = null,
        ?PencairanAkadService $pencairanAkadService = null
    ) {
        $this->printService = $printService ?? new PrintService();
        $this->penagihanService = $penagihanService ?? new PenagihanService();
        $this->pencairanAkadService = $pencairanAkadService ?? new PencairanAkadService();
    }

    public function kuitansi($id = null): ResponseInterface
    {
        $input = $this->readRequestData();
        $idPembayaran = $this->resolvePositiveInt($id, $input, ['id', 'id_pembayaran', 'e']);

        if ($idPembayaran <= 0) {
            return $this->error('ID pembayaran wajib diisi.', 422, [
                'id_pembayaran' => 'ID pembayaran wajib diisi dan harus berupa angka positif.',
            ]);
        }

        $idMkdt = $this->resolveNullablePositiveInt($input, ['id_mkdt', 'e2']);
        $idProyek = $this->resolveNullablePositiveInt($input, ['id_proyek', 'e3']);

        try {
            $rendered = $this->printService->renderKuitansiBinary($idPembayaran, $idMkdt, $idProyek);

            return $this->pdfResponse($rendered['binary'], $rendered['filename'], $input);
        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), $this->resolveDomainStatus($e->getMessage()));
        } catch (\Throwable $e) {
            log_message('error', '[Api\Keuangan\PrintController::kuitansi] {msg}', ['msg' => $e->getMessage()]);

            return $this->error('Gagal mencetak kuitansi pembayaran.', 500);
        }
    }

    public function kuitansiUm($id = null): ResponseInterface
    {
        $input = $this->readRequestData();
        $idPembayaran = $this->resolvePositiveInt($id, $input, ['id', 'id_pembayaran', 'e']);

        if ($idPembayaran <= 0) {
            return $this->error('ID pembayaran wajib diisi.', 422, [
                'id_pembayaran' => 'ID pembayaran wajib diisi dan harus berupa angka positif.',
            ]);
        }

        $idMkdt = $this->resolveNullablePositiveInt($input, ['id_mkdt', 'e2']);
        $idProyek = $this->resolveNullablePositiveInt($input, ['id_proyek', 'e3']);

        try {
            $rendered = $this->printService->renderKuitansiUmBinary($idPembayaran, $idMkdt, $idProyek);

            return $this->pdfResponse($rendered['binary'], $rendered['filename'], $input);
        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), $this->resolveDomainStatus($e->getMessage()));
        } catch (\Throwable $e) {
            log_message('error', '[Api\Keuangan\PrintController::kuitansiUm] {msg}', ['msg' => $e->getMessage()]);

            return $this->error('Gagal mencetak kuitansi uang muka.', 500);
        }
    }

    public function tagihan($id = null): ResponseInterface
    {
        $input = $this->readRequestData();
        $identifier = $id !== null && trim((string) $id) !== ''
            ? rawurldecode(trim((string) $id))
            : trim((string) ($input['no_inv'] ?? $input['id'] ?? ''));
        $idMkdt = $this->resolveNullablePositiveInt($input, ['id_mkdt']);

        if ($identifier === '' && $idMkdt === null) {
            return $this->error('ID tagihan atau id_mkdt wajib diisi.', 422, [
                'id' => 'ID tagihan atau id_mkdt wajib diisi.',
            ]);
        }

        $actorId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;

        try {
            $rendered = $this->printService->renderTagihanBinary($identifier, $actorId, $idMkdt);

            return $this->pdfResponse($rendered['binary'], $rendered['filename'], $input);
        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), $this->resolveDomainStatus($e->getMessage()));
        } catch (\Throwable $e) {
            log_message('error', '[Api\Keuangan\PrintController::tagihan] {msg}', ['msg' => $e->getMessage()]);

            return $this->error('Gagal mencetak tagihan.', 500);
        }
    }

    public function penagihan(...$segments): ResponseInterface
    {
        $input = $this->readRequestData();
        $decodedSegments = [];
        foreach ($segments as $segment) {
            $part = trim((string) $segment);
            if ($part !== '') {
                $decodedSegments[] = rawurldecode($part);
            }
        }

        $noInv = $decodedSegments !== []
            ? implode('/', $decodedSegments)
            : trim((string) ($input['no_inv'] ?? $input['id'] ?? ''));

        if ($noInv === '') {
            return $this->error('Nomor invoice (no_inv) wajib diisi.', 422, [
                'no_inv' => 'Nomor invoice (no_inv) wajib diisi.',
            ]);
        }

        try {
            $rendered = $this->penagihanService->renderPenagihanBinary($noInv);
            if ($rendered === null) {
                return $this->error('Surat penagihan tidak ditemukan.', 404);
            }

            return $this->pdfResponse($rendered['binary'], $rendered['filename'], $input);
        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), $this->resolveDomainStatus($e->getMessage()));
        } catch (\Throwable $e) {
            log_message('error', '[Api\Keuangan\PrintController::penagihan] {msg}', ['msg' => $e->getMessage()]);

            return $this->error('Gagal mencetak surat penagihan.', 500);
        }
    }

    public function exportTemplateHasilAkad(): ResponseInterface
    {
        $input = $this->readRequestData();
        $idKavling = $input['id_kavling'] ?? null;
        $idProyek = $input['id_proyek'] ?? null;

        if (($idProyek === null || $idProyek === '') && ($idKavling === null || $idKavling === '')) {
            $headerProjectId = $this->request->header('X-Project-Id')?->getValue();
            if ($headerProjectId !== null && $headerProjectId !== '' && is_numeric($headerProjectId) && (int) $headerProjectId > 0) {
                $idProyek = (int) $headerProjectId;
            }
        }

        try {
            $rows = $this->pencairanAkadService->exportTemplate([
                'id_kavling' => $idKavling,
                'id_proyek'  => $idProyek,
            ]);

            $columns = PencairanAkadService::templateColumns();

            $handle = fopen('php://temp', 'w+');
            fputcsv($handle, $columns);
            foreach ($rows as $row) {
                fputcsv($handle, array_map(static fn (string $c) => $row[$c] ?? '', $columns));
            }
            rewind($handle);
            $csv = (string) stream_get_contents($handle);
            fclose($handle);

            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', 'text/csv; charset=utf-8')
                ->setHeader('Content-Disposition', 'attachment; filename="template_pencairan_akad.csv"')
                ->setBody($csv);
        } catch (\Throwable $e) {
            log_message('error', '[Api\Keuangan\PrintController::exportTemplateHasilAkad] {msg}', ['msg' => $e->getMessage()]);

            return $this->error('Gagal mengekspor template pencairan akad.', 500);
        }
    }

    protected function pdfResponse(string $binary, string $filename, array $input): ResponseInterface
    {
        $safeFilename = $this->sanitizeFilename($filename, 'dokumen.pdf');
        if (! str_ends_with(strtolower($safeFilename), '.pdf')) {
            $safeFilename .= '.pdf';
        }

        $isAttachment = ((string) ($input['download'] ?? '') === '1')
            || (strtolower((string) ($input['disposition'] ?? '')) === 'attachment');
        $disposition = $isAttachment ? 'attachment' : 'inline';

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', $disposition . '; filename="' . $safeFilename . '"')
            ->setBody($binary);
    }

    protected function resolvePositiveInt(mixed $uriValue, array $input, array $keys): int
    {
        if ($uriValue !== null && $uriValue !== '' && is_numeric($uriValue)) {
            $val = (int) $uriValue;
            if ($val > 0) {
                return $val;
            }
        }

        foreach ($keys as $key) {
            $raw = $input[$key] ?? null;
            if ($raw !== null && $raw !== '' && is_numeric($raw)) {
                $val = (int) $raw;
                if ($val > 0) {
                    return $val;
                }
            }
        }

        return 0;
    }

    protected function resolveNullablePositiveInt(array $input, array $keys): ?int
    {
        foreach ($keys as $key) {
            $raw = $input[$key] ?? null;
            if ($raw !== null && $raw !== '' && is_numeric($raw)) {
                $val = (int) $raw;
                if ($val > 0) {
                    return $val;
                }
            }
        }

        return null;
    }

    protected function resolveDomainStatus(string $message): int
    {
        if (
            str_contains($message, 'tidak terkait')
            || str_contains($message, 'tidak dapat dicetak')
            || str_contains(strtolower($message), 'akses')
        ) {
            return 403;
        }

        return 404;
    }

    protected function sanitizeFilename(string $filename, string $fallback): string
    {
        $cleaned = preg_replace('/["\r\n\/\\\\]+/', '_', trim($filename));
        $cleaned = trim((string) $cleaned, " ._");

        return $cleaned !== '' ? $cleaned : $fallback;
    }
}
