<?php

namespace App\Controllers;

use App\Models\MkdtModel;
use App\Models\KavlingModel;
use App\Models\KonsumenModel;
use App\Models\KeuanganModel;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

use App\Controllers\Api\Mkdt\MkdtOperationController;
use App\Controllers\Notif;
use App\Controllers\Web\Mkdt\StockController;
use App\Services\FileAccessService;
use App\Services\BookingPaymentService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * @deprecated Zero-Downtime legacy shim. Use App\Controllers\Web\Mkdt\* or App\Controllers\Api\Mkdt\* (and App\Controllers\Api\Transaksi\* for transaction endpoints).
 */
class Mkdt extends BaseController
{
    protected $db;
    protected $keuModel;
    protected $mkdtModel;
    protected $kavlingModel;
    protected $konsumenModel;
    protected $validation;
    protected $notif;
    protected $fileAccessService;
    protected BookingPaymentService $bookingPaymentService;
    protected StockController $stockController;
    protected MkdtOperationController $operationController;

    public function __construct()
    {
        $this->notif = new Notif();
        $this->keuModel = new KeuanganModel();
        $this->mkdtModel = new MkdtModel();
        $this->kavlingModel = new KavlingModel();
        $this->konsumenModel = new KonsumenModel();
        $this->validation = \Config\Services::validation();
        $this->db = db_connect();
        $this->fileAccessService = new FileAccessService();
        $this->bookingPaymentService = new BookingPaymentService($this->db);
        $this->stockController = new StockController();
        $this->operationController = new MkdtOperationController();
    }

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->stockController->initController($request, $response, $logger);
        $this->operationController->initController($request, $response, $logger);
    }

    /**
     * @deprecated Legacy endpoint. Use App\Controllers\Api\Transaksi\TransaksiController.
     */
    function get_data_by_id($st = null)
    {
        log_message('warning', 'DEPRECATED_MKDT_HIT: ' . __METHOD__ . ' called by user ' . (function_exists('user_id') ? (user_id() ?? 'guest') : 'cli') . '. Use App\Controllers\Api\Transaksi\TransaksiController.');
        $hj = [];
        $id_hargajual = $this->request->getVar('id_hargajual');
        if ($id_hargajual) {
            $q = $this->db->table('hargajual as b')
                ->select('
                    b.id,
                    b.id as harga_akhir,
                    b.tgl_harga,
                    b.row,
                    b.hargajual,
                    b.hargajual_net,
                    b.kpr,
                    b.uang_muka,
                    b.bphtb,
                    b.ppn,
                    b.biaya_proses,
                    b.biaya_adm,
                    a.tipe_rumah as tipe,
                    b.lb,
                    b.lt
                ')
                ->join('tipe as a', 'a.id_tipe = b.id_tipe')
                ->where('id', $id_hargajual)
                ->get()->getResult()[0];
            $hj = $q;
        }


        $condition = ['kavling.id_kavling' => $this->request->getVar('id_kavling')];
        $y = $this->kavlingModel
            ->select('
                    kavling.id_kavling,
                    perintah_bangun,
                    perintah_bangun_tgl,
                    perintah_bangun_file,
                    username,
                ')
            ->join('users', 'users.id = kavling.perintah_bangun_oleh', 'left')
            ->where($condition)
            ->first();
        if ($y && !empty($y->perintah_bangun_file)) {
            $y->perintah_bangun_access_url = $this->fileAccessService->accessUrl('kavling_perintah_bangun', (int) $y->id_kavling);
        }

        $r['perintah_bangun'] = $y;

        $condition = ['mkdt.id_mkdt' => $this->request->getVar('id_mkdt')];
        $x = $this->mkdtModel
            ->select('
                    mkdt.*,
                    konsumen.id_konsumen,
                    konsumen.nama_konsumen,
                    konsumen.no_spptb,
                    konsumen.nik as nik_konsumen,
                    konsumen.npwp as npwp_konsumen,
                    konsumen.email_konsumen,
                    konsumen.file_ktp as ktp_lok,
                    konsumen.file_npwp as npwp_lok,
                    konsumen.file_data_diri as data_diri_lok,
                    konsumen.hp_konsumen,
                    konsumen.alamat_konsumen,
                    konsumen.status_konsumen,
                    konsumen.refund,
                    konsumen.refund_tgl,
                    konsumen.status_pernikahan,
                    konsumen.nama_pasangan,
                    konsumen.nik_pasangan,
                    konsumen.nama_instansi,
                    konsumen.alamat_instansi,
                    konsumen.tel_instansi,
                    konsumen.sales,
                    konsumen.keterangan as keterangan_batal,
                    username,
                    list_bank.bank as nama_bank,
                ')
            ->join('list_bank', 'list_bank.id = mkdt.id_bank', 'left')
            ->join('konsumen', 'konsumen.id_konsumen = mkdt.id_konsumen', 'left')
            ->join('users', 'users.id = mkdt.edit_by', 'left')
            ->where($condition)
            ->first();

        if ($x) {
            if (!empty($x->ktp_lok)) {
                $x->ktp_access_url = $this->fileAccessService->accessUrl('konsumen_ktp', (int) $x->id_konsumen);
            }
            if (!empty($x->npwp_lok)) {
                $x->npwp_access_url = $this->fileAccessService->accessUrl('konsumen_npwp', (int) $x->id_konsumen);
            }
            if (!empty($x->data_diri_lok)) {
                $x->data_diri_access_url = $this->fileAccessService->accessUrl('konsumen_data', (int) $x->id_konsumen);
            }
            if (!empty($x->sp3k_file)) {
                $x->sp3k_access_url = $this->fileAccessService->accessUrl('mkdt_sp3k', (int) $x->id_mkdt);
            }
            if (!empty($x->bast_file)) {
                $x->bast_access_url = $this->fileAccessService->accessUrl('mkdt_bast', (int) $x->id_mkdt);
            }
            $r['data'] = $x;
            $r['hj'] = $hj;
            $r['token'] = csrf_hash();
            $r['tagihan'] = $this->keuModel
                ->select("*")
                ->where("id_mkdt", $x->id_mkdt)
                ->find();
        } else {
            $r['data'] = null;
            $r['token'] = csrf_hash();
            $r['hj'] = $hj;
        }

        return $this->response->setJSON($r);
    }

    /**
     * @deprecated Legacy shim. Use App\Controllers\Api\Mkdt\MkdtOperationController::simpanBatal().
     */
    function simpan_batal()
    {
        return $this->operationController->simpanBatal();
    }

    /**
     * @deprecated Legacy shim. Use App\Controllers\Api\Mkdt\MkdtOperationController::getBatal().
     */
    function batal_mkdt()
    {
        return $this->operationController->getBatal();
    }
    // function inst(){
    //     $ft['berita_acara'] = "ewean kuda";
    //     $ft['jatuh_tempo_tgl'] = date("Y-m-d hi:i:s");
    //     $ft['nominal'] = 666;
    //     $ft['id_mkdt'] = 99;
    //     $ft['add_by'] = 1;
    //     $ft['edit_by'] = 1;

    //     $this->keuModel->insert($ft);

    //     // $this->db->table("keuangan")->insert($ft);
    // }
    /**
     * @deprecated Legacy endpoint. Use App\Controllers\Api\Transaksi\TransaksiController.
     */
    function save()
    {
        log_message('warning', 'DEPRECATED_MKDT_HIT: ' . __METHOD__ . ' called by user ' . (function_exists('user_id') ? (user_id() ?? 'guest') : 'cli') . '. Use App\Controllers\Api\Transaksi\TransaksiController.');

        return $this->response->setStatusCode(410)->setJSON([
            'token'    => csrf_hash(),
            'success'  => false,
            'messages' => 'Endpoint legacy /mkdt/save telah dinonaktifkan. Gunakan /api/transaksi/simpan.',
        ]);
    }
    /**
     * @deprecated Legacy endpoint. Use App\Controllers\Api\Transaksi\HargajualController::set_harga().
     */
    function set_harga()
    {
        log_message('warning', 'DEPRECATED_MKDT_HIT: ' . __METHOD__ . ' called by user ' . (function_exists('user_id') ? (user_id() ?? 'guest') : 'cli') . '. Use App\Controllers\Api\Transaksi\HargajualController::set_harga().');
        $response = array();
        $response['token'] = csrf_hash();

        $fields['id_kavling'] = $this->request->getVar('id_kavling');
        $fields['harga_akhir'] = $this->num($this->request->getVar('harga'));
        $fields['harga_akhir_tgl'] = date('Y-m-d');
        $fields['harga_akhir_oleh'] = user_id();
        $fields['edit_by'] = user_id();

        $id = explode(";", $this->request->getPost('id_kavling'));
        $id_last = $id[count($id) - 1];
        $id_len = ($id_last == "") ? count($id) - 1 : count($id);

        $this->validation->setRules([
            'harga' => ['label' => 'Harga', 'rules' => 'permit_empty|max_length[255]']
        ]);


        if ($id_len > 0) {
            for ($x = 0; $x < $id_len; $x++) {

                $fields['id_kavling'] = $id[$x];


                if ($this->validation->run($fields) == FALSE) {
                    $response['success'] = false;
                    $response['messages'] = $this->validation->listErrors();
                } else {
                    if ($this->kavlingModel->update($fields['id_kavling'], $fields)) {
                        $response['success'] = true;
                        $response['messages'] = 'Successfully updated';
                    } else {
                        $response['success'] = false;
                        $response['messages'] = 'Update error!';
                    }
                }
            }
        } else {
            if ($this->validation->run($fields) == FALSE) {
                $response['success'] = false;
                $response['messages'] = $this->validation->listErrors();
            } else {

                if ($this->kavlingModel->update($fields['id_kavling'], $fields)) {

                    $response['success'] = true;
                    $response['messages'] = 'Successfully updated';
                } else {

                    $response['success'] = false;
                    $response['messages'] = 'Update error!';
                }
            }
        }
        return $this->response->setJSON($response);
    }

    /**
     * @deprecated Legacy shim. Use App\Controllers\Web\Mkdt\StockController::index().
     */
    function list_stock()
    {
        return $this->stockController->index();
    }

    /**
     * @deprecated Legacy shim. Use App\Controllers\Api\Mkdt\MkdtOperationController::getListStock().
     */
    function getListStock()
    {
        return $this->operationController->getListStock();
    }

    /**
     * @deprecated Legacy orphan public helper. No active callers; kept for Zero-Downtime observation.
     */
    function if_where($var, $column, $condition, $query)
    {
        log_message('warning', 'DEPRECATED_MKDT_HIT: ' . __METHOD__ . ' called by user ' . (function_exists('user_id') ? (user_id() ?? 'guest') : 'cli') . '.');
        $x = 0;
        foreach ($column as $i) {
            if ($x === 0) {
                $query->like($i, $var['search']['value']);
            } else {
                $query->orLike($i, $var['search']['value']);
            }
            $query->where($condition);
            $x++;
        }
        return $query;
    }

    /**
     * @deprecated Internal helper used only by deprecated save()/set_harga().
     */
    protected function num($d)
    {
        $d = str_replace('.', "", $d);
        $d = str_replace(',', "", $d);

        return $d;
    }

    /**
     * @deprecated Legacy orphan public helper. No active callers; kept for Zero-Downtime observation.
     */
    function format_tgl($tgl)
    {
        log_message('warning', 'DEPRECATED_MKDT_HIT: ' . __METHOD__ . ' called by user ' . (function_exists('user_id') ? (user_id() ?? 'guest') : 'cli') . '.');
        if ($tgl == "" || $tgl == "0000-00-00" || $tgl == null)
            return "-";
        return date_format(date_create($tgl), "d-M-Y");
    }

    /**
     * @deprecated Legacy orphan public helper. No active callers; kept for Zero-Downtime observation.
     */
    function is_active($id, $texts, $textf)
    {
        log_message('warning', 'DEPRECATED_MKDT_HIT: ' . __METHOD__ . ' called by user ' . (function_exists('user_id') ? (user_id() ?? 'guest') : 'cli') . '.');
        $r = '<span class="btn btn-primary btn-sm" text-capitalized="">' . $textf . '</span>';
        if ($id == "1")
            $r = '<span class="btn btn-success btn-sm" text-capitalized="">' . $texts . '</span>';
        return $r;
    }

    /**
     * @deprecated Legacy shim. Use App\Controllers\Api\Mkdt\MkdtOperationController::getSi().
     */
    function getsi()
    {
        return $this->operationController->getSi();
    }

    /**
     * @deprecated Legacy shim. Use App\Controllers\Api\Mkdt\MkdtOperationController::saveSi().
     */
    function saveSI()
    {
        return $this->operationController->saveSi();
    }

    /******************************** export *******************************/
    /**
     * @deprecated Legacy endpoint. No modular target exists yet; kept for Zero-Downtime observation.
     */
    public function export_xlsx()
    {
        log_message('warning', 'DEPRECATED_MKDT_HIT: ' . __METHOD__ . ' called by user ' . (function_exists('user_id') ? (user_id() ?? 'guest') : 'cli') . '. No modular replacement yet.');
        $table = $this->request->getVar('table');

        // $spreadsheet = new Spreadsheet();

        $firstHtmlString = '<table>' . $table . '</table>';

        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Html();
        $spreadsheet = $reader->loadFromString($firstHtmlString);
        $reader->setSheetIndex(1);
        // $spreadhseet = $reader->loadFromString($secondHtmlString, $spreadsheet);

        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xls');
        // $writer->save('write.xls');

        // $sheet = $spreadsheet->getActiveSheet();
        // $sheet->setCellValue('A1', 'Employee Name');
        // $sheet->setCellValue('B1', 'Email Address');
        // $sheet->setCellValue('C1', 'Mobile No.');
        // $sheet->setCellValue('D1', 'Department');

        // $count = 2;

        // foreach ($data as $row) {
        //     $sheet->setCellValue('A' . $count, $row['employee_name']);

        //     $sheet->setCellValue('B' . $count, $row['employee_email']);

        //     $sheet->setCellValue('C' . $count, $row['employee_mobile']);

        //     $sheet->setCellValue('D' . $count, $row['employee_department']);

        //     $count++;
        // }
        ob_start();
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        $xlsData = ob_get_contents();
        ob_end_clean();
        $response = array(
            'status' => TRUE,
            'file' => "data:application/vnd.ms-excel;base64," . base64_encode($xlsData)
        );

        return $this->response->setJSON($response);
    }
}
