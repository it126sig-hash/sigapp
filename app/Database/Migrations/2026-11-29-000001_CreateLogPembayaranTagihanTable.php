<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLogPembayaranTagihanTable extends Migration
{
    public function up()
    {
        $this->createLogPembayaranTagihanTable();
        $this->backfillHistoricalAllocations();
    }

    public function down()
    {
        if ($this->db->tableExists('log_pembayaran_tagihan')) {
            $this->forge->dropTable('log_pembayaran_tagihan', true);
        }
    }

    private function createLogPembayaranTagihanTable(): void
    {
        if ($this->db->tableExists('log_pembayaran_tagihan')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_pembayaran' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'id_keuangan' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'id_mkdt' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'nominal_alokasi' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0,
            ],
            'is_auto' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'urutan' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 1,
            ],
            'add_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['id_pembayaran', 'id_keuangan'], 'uniq_lpt_pembayaran_keuangan');
        $this->forge->addKey('id_pembayaran', false, false, 'idx_lpt_pembayaran');
        $this->forge->addKey('id_keuangan', false, false, 'idx_lpt_keuangan');
        $this->forge->addKey('id_mkdt', false, false, 'idx_lpt_mkdt');
        $this->forge->addKey(['id_mkdt', 'id_keuangan'], false, false, 'idx_lpt_mkdt_keuangan');
        $this->forge->createTable('log_pembayaran_tagihan', true);

        $this->db->resetDataCache();
    }

    private function backfillHistoricalAllocations(): void
    {
        if (
            ! $this->db->tableExists('log_pembayaran_tagihan')
            || ! $this->db->tableExists('keuangan')
            || ! $this->db->tableExists('log_pembayaran')
        ) {
            return;
        }

        if (
            ! $this->db->fieldExists('is_void', 'keuangan')
            || ! $this->db->fieldExists('sudah_dibayar', 'keuangan')
            || ! $this->db->fieldExists('is_deleted', 'log_pembayaran')
        ) {
            return;
        }

        $hasDetailTables = $this->db->tableExists('log_pembayaran_detail')
            && $this->db->tableExists('keuangan_item_list');
        $hasInstallmentFlag = $hasDetailTables
            && $this->db->fieldExists('booking_is_installment', 'log_pembayaran_detail');

        // Catat pembayaran yang sudah memiliki alokasi agar backfill bersifat idempoten
        $existingAllocRows = $this->db->table('log_pembayaran_tagihan lpt')
            ->select('lpt.id_pembayaran, lpt.id_keuangan, lpt.nominal_alokasi, lp.is_deleted')
            ->join('log_pembayaran lp', 'lp.id_pembayaran = lpt.id_pembayaran', 'left')
            ->get()
            ->getResultArray();

        $allocatedPaymentIds = [];
        $paidByKeuangan = [];
        foreach ($existingAllocRows as $row) {
            $pid = (int) ($row['id_pembayaran'] ?? 0);
            $kid = (int) ($row['id_keuangan'] ?? 0);
            if ($pid > 0) {
                $allocatedPaymentIds[$pid] = true;
            }
            if ($kid > 0 && (int) ($row['is_deleted'] ?? 0) === 0) {
                $paidByKeuangan[$kid] = round(($paidByKeuangan[$kid] ?? 0.0) + (float) ($row['nominal_alokasi'] ?? 0), 2);
            }
        }

        // Ambil seluruh tagihan aktif dikelompokkan per id_mkdt
        $billRows = $this->db->table('keuangan')
            ->select('id_keuangan, id_mkdt, nominal, jatuh_tempo_tgl, sudah_dibayar')
            ->where('is_void', 0)
            ->orderBy('id_mkdt', 'ASC')
            ->orderBy('jatuh_tempo_tgl', 'ASC')
            ->orderBy('id_keuangan', 'ASC')
            ->get()
            ->getResultArray();

        $billsByMkdt = [];
        foreach ($billRows as $bill) {
            $idMkdt = (int) ($bill['id_mkdt'] ?? 0);
            $idKeu = (int) ($bill['id_keuangan'] ?? 0);
            if ($idMkdt <= 0 || $idKeu <= 0) {
                continue;
            }
            $nominal = round((float) ($bill['nominal'] ?? 0), 2);
            $alreadyPaid = $paidByKeuangan[$idKeu] ?? 0.0;
            $billsByMkdt[$idMkdt][] = [
                'id_keuangan'   => $idKeu,
                'nominal'       => $nominal,
                'sisa'          => round(max(0.0, $nominal - $alreadyPaid), 2),
                'sudah_dibayar' => (int) ($bill['sudah_dibayar'] ?? 0),
            ];
        }

        // Ambil seluruh pembayaran aktif
        $hasAddBy = $this->db->fieldExists('add_by', 'log_pembayaran');
        $hasCreatedAt = $this->db->fieldExists('created_at', 'log_pembayaran');
        $paymentSelect = 'id_pembayaran, id_mkdt, id_keuangan, nominal, tanggal_bayar, payment_type';
        if ($hasAddBy) {
            $paymentSelect .= ', add_by';
        }
        if ($hasCreatedAt) {
            $paymentSelect .= ', created_at';
        }

        $paymentRows = $this->db->table('log_pembayaran')
            ->select($paymentSelect)
            ->where('is_deleted', 0)
            ->orderBy('id_mkdt', 'ASC')
            ->orderBy('tanggal_bayar', 'ASC')
            ->orderBy('id_pembayaran', 'ASC')
            ->get()
            ->getResultArray();

        // Hitung komponen eligible & separate BO per pembayaran dari log_pembayaran_detail
        $detailMap = [];
        if ($hasDetailTables) {
            $installmentExpr = $hasInstallmentFlag ? 'COALESCE(lpd.booking_is_installment, 0)' : '0';
            $detailRows = $this->db->table('log_pembayaran_detail lpd')
                ->select("lpd.id_pembayaran, lpd.nominal, kl.kategori, {$installmentExpr} AS booking_is_installment", false)
                ->join('keuangan_item_list kl', 'kl.id_keuangan_item_list = lpd.id_keuangan_item_list', 'left')
                ->get()
                ->getResultArray();

            foreach ($detailRows as $d) {
                $pid = (int) ($d['id_pembayaran'] ?? 0);
                if ($pid <= 0) {
                    continue;
                }
                if (! isset($detailMap[$pid])) {
                    $detailMap[$pid] = ['has_details' => true, 'eligible_nominal' => 0.0];
                }
                $isSeparateBo = (($d['kategori'] ?? '') === 'BO') && ((int) ($d['booking_is_installment'] ?? 0) === 0);
                if (! $isSeparateBo) {
                    $detailMap[$pid]['eligible_nominal'] = round(
                        $detailMap[$pid]['eligible_nominal'] + (float) ($d['nominal'] ?? 0),
                        2
                    );
                }
            }
        }

        $now = date('Y-m-d H:i:s');
        $insertRows = [];

        foreach ($paymentRows as $payment) {
            $idPembayaran = (int) ($payment['id_pembayaran'] ?? 0);
            $idMkdt = (int) ($payment['id_mkdt'] ?? 0);
            if ($idPembayaran <= 0 || $idMkdt <= 0) {
                continue;
            }
            if (isset($allocatedPaymentIds[$idPembayaran])) {
                continue;
            }
            if (empty($billsByMkdt[$idMkdt])) {
                continue;
            }

            $cleanType = strtolower(str_replace(';', '', trim((string) ($payment['payment_type'] ?? ''))));
            if ($cleanType === 'refund') {
                continue;
            }

            if (isset($detailMap[$idPembayaran])) {
                $allocatable = (float) $detailMap[$idPembayaran]['eligible_nominal'];
            } else {
                if ($cleanType === 'booking') {
                    continue;
                }
                $allocatable = round((float) ($payment['nominal'] ?? 0), 2);
            }

            if ($allocatable <= 0.009) {
                continue;
            }

            // Parse id_keuangan list (dipisah ';')
            $preferredIds = [];
            $rawIdKeuangan = trim((string) ($payment['id_keuangan'] ?? ''));
            if ($rawIdKeuangan !== '') {
                foreach (explode(';', $rawIdKeuangan) as $part) {
                    $kid = (int) trim($part);
                    if ($kid > 0 && ! in_array($kid, $preferredIds, true)) {
                        $preferredIds[] = $kid;
                    }
                }
            }

            $isAuto = empty($preferredIds) ? 1 : 0;
            $remaining = $allocatable;
            $urutan = 1;
            $allocatedForPayment = [];

            // Index posisi tagihan di $billsByMkdt[$idMkdt]
            $indexByKeuanganId = [];
            foreach ($billsByMkdt[$idMkdt] as $idx => $billRow) {
                $indexByKeuanganId[$billRow['id_keuangan']] = $idx;
            }

            // 1. Prioritaskan id_keuangan spesifik dari pembayaran lama
            foreach ($preferredIds as $prefId) {
                if ($remaining <= 0.009) {
                    break;
                }
                if (! isset($indexByKeuanganId[$prefId])) {
                    continue;
                }
                $idx = $indexByKeuanganId[$prefId];
                $sisa = $billsByMkdt[$idMkdt][$idx]['sisa'];
                if ($sisa <= 0.009) {
                    continue;
                }
                $take = round(min($remaining, $sisa), 2);
                if ($take <= 0.0) {
                    continue;
                }

                $billsByMkdt[$idMkdt][$idx]['sisa'] = round($sisa - $take, 2);
                $paidByKeuangan[$prefId] = round(($paidByKeuangan[$prefId] ?? 0.0) + $take, 2);
                $remaining = round($remaining - $take, 2);
                $allocatedForPayment[$prefId] = true;

                $insertRows[] = [
                    'id_pembayaran'   => $idPembayaran,
                    'id_keuangan'     => $prefId,
                    'id_mkdt'         => $idMkdt,
                    'nominal_alokasi' => $take,
                    'is_auto'         => $isAuto,
                    'urutan'          => $urutan++,
                    'add_by'          => isset($payment['add_by']) ? (int) $payment['add_by'] : null,
                    'created_at'      => ! empty($payment['created_at']) ? $payment['created_at'] : $now,
                    'updated_at'      => $now,
                ];
            }

            // 2. Alirkan sisa nominal secara FIFO ke tagihan aktif yang masih memiliki sisa
            if ($remaining > 0.009) {
                foreach ($billsByMkdt[$idMkdt] as $idx => $billRow) {
                    if ($remaining <= 0.009) {
                        break;
                    }
                    $kid = $billRow['id_keuangan'];
                    if (isset($allocatedForPayment[$kid])) {
                        continue;
                    }
                    $sisa = $billRow['sisa'];
                    if ($sisa <= 0.009) {
                        continue;
                    }
                    $take = round(min($remaining, $sisa), 2);
                    if ($take <= 0.0) {
                        continue;
                    }

                    $billsByMkdt[$idMkdt][$idx]['sisa'] = round($sisa - $take, 2);
                    $paidByKeuangan[$kid] = round(($paidByKeuangan[$kid] ?? 0.0) + $take, 2);
                    $remaining = round($remaining - $take, 2);
                    $allocatedForPayment[$kid] = true;

                    $insertRows[] = [
                        'id_pembayaran'   => $idPembayaran,
                        'id_keuangan'     => $kid,
                        'id_mkdt'         => $idMkdt,
                        'nominal_alokasi' => $take,
                        'is_auto'         => $isAuto,
                        'urutan'          => $urutan++,
                        'add_by'          => isset($payment['add_by']) ? (int) $payment['add_by'] : null,
                        'created_at'      => ! empty($payment['created_at']) ? $payment['created_at'] : $now,
                        'updated_at'      => $now,
                    ];
                }
            }
        }

        $this->db->transException(true)->transBegin();
        try {
            if (! empty($insertRows)) {
                foreach (array_chunk($insertRows, 500) as $chunk) {
                    $this->db->table('log_pembayaran_tagihan')->insertBatch($chunk);
                }
            }

            // Sinkronkan keuangan.sudah_dibayar untuk semua baris is_void = 0
            foreach ($billsByMkdt as $bills) {
                foreach ($bills as $bill) {
                    $kid = $bill['id_keuangan'];
                    $paid = $paidByKeuangan[$kid] ?? 0.0;
                    $targetSudahDibayar = ($paid >= $bill['nominal'] - 0.01) ? 1 : 0;
                    if ($bill['sudah_dibayar'] !== $targetSudahDibayar) {
                        $this->db->table('keuangan')
                            ->where('id_keuangan', $kid)
                            ->update(['sudah_dibayar' => $targetSudahDibayar]);
                    }
                }
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
}
