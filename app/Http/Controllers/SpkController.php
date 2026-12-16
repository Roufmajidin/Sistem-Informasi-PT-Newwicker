<?php

namespace App\Http\Controllers;

use App\Models\DetailPo;
use App\Models\JenisSupplier;
use App\Models\Karyawan;
use App\Models\PaymentRequest;
use App\Models\PaymentRequestApproval;
use App\Models\PaymentRequestSaved;
use App\Models\PaymentRequestSignature;
use App\Models\Po;
use App\Models\ProductionTimeline;
use App\Models\SignatureSpk;
use App\Models\Spk;
use App\Models\SpkTimeline;
use App\Models\Supplier;
use App\Models\TransaksiStok;
use Carbon\Carbon;
use Google\Client;
use Google\Service\Calendar;
use Google\Service\Calendar\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use App\Exports\ExportPengajuanSpk;
use App\Exports\ExportAllPaymentRequest;
use App\Models\Kredit;
use App\Helpers\ExportSpks;
use App\Models\ApprovalMagicLink;
use Illuminate\Support\Str;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use App\Models\Pengajuan;
use App\Models\PengajuanDetail;
use App\Models\PengajuanApprovalStep;
use App\Models\PengajuanMeta;
use App\Exports\PaymentRequestExcelExportHelper;
use Illuminate\Http\Response;

use Symfony\Component\HttpFoundation\StreamedResponse;

class SpkController extends Controller
{
    //
    public function delete($id)
    {
        $spk = Spk::find($id);
        if (!$spk) {
            return response()->json([
                'message' => 'SPK tidak ditemukan',
            ], 404);
        }
        $spk->delete();
        return response()->json([
            'message' => 'SPK berhasil dihapus',
        ]);
    }
    private function saveBase64Image($base64, $folder = 'spk')
    {
        if (!str_starts_with($base64, 'data:image')) {
            return $base64;
        }
        preg_match('/data:image\/(.*?);base64,/', $base64, $match);
        $extension = $match[1] ?? 'png';
        $image = substr($base64, strpos($base64, ',') + 1);
        $image = base64_decode($image);
        $filename = $folder . '/' . Str::uuid() . '.' . $extension;
        Storage::disk('public')->put($filename, $image);
        return Storage::url($filename);
    }
    public function show($id)
    {
        $spk = [
            'no_spk' => '25-1254/NW 25-81/12/2025',
            'no_po' => 'NW 25-81',
            'nama' => 'PAK HERI',
            'tgl_terima' => '22-Dec-25',
            'tgl_selesai' => '',
            'items' => [
                [
                    'kode' => '17744',
                    'gambar' => '/storage/spk/chair.jpg',
                    'nama' => 'ELEGANT SLIMIT CHAIR',
                    'ukuran' => [62, 75, 97],
                    'material' => 'Rattan Frame',
                    'qty_pcs' => 70,
                    'qty_set' => '',
                    'harga' => 'Rp',
                    'total' => '-',
                    'catatan' => '',
                ],
            ],
        ];
        return view('spk.show', compact('spk'));
    }
    // Replace ONLY existing index() function in SpkController.
// Requires User import and resolveSpkMagic().
// Do not remove auth from mutation endpoints.

    public function index(Request $request, $id)
    {

        // MAGIC LINK SPK: hanya identitas approval, bukan sesi login.
        $isMagicApproval = false;
        $magicApproval = null;
        $magicSlot = null;
        $magicApprover = null;
        $approvalToken = $request->query('approval_token');

        if ($approvalToken !== null) {
            abort_unless(is_string($approvalToken) && $approvalToken !== '', 403, 'Token tidak valid.');

            [$magicApproval, $magicSignature, $magicSlot] =
                $this->resolveSpkMagic($approvalToken);

            abort_unless(
                (int) $magicApproval->spk_id === (int) $id,
                403,
                'Magic Link bukan untuk SPK ini.'
            );

            $magicApprover = User::findOrFail($magicApproval->user_id);
            $isMagicApproval = true;
        } else {
            abort_unless(auth()->check(), 401, 'Silakan login terlebih dahulu.');
        }

        $viewOnly = $request->is('spk/views/*') || $isMagicApproval;



        $bahanBaku = collect();



        $mode = (

            $request->routeIs('spk.edit') ||

            $request->routeIs('spk.view')

        )

            ? 'edit'

            : 'create';



        $jenisSuppliers = JenisSupplier::orderBy('name')->get();



        // =====================================================

        // EDIT MODE

        // =====================================================

        if ($mode === 'edit') {



            $spkModel = Spk::findOrFail($id);



            // =================================================

            // BAHAN BAKU

            // =================================================

            $bahanBaku = TransaksiStok::with('stok')
                ->where('spk_id', $spkModel->id)
                ->where(function ($query) {
                    $query->where('tipe', 'out')
                        ->orWhereIn('tipe', ['return', 'return_bahan'])
                        ->orWhere(function ($returns) {
                            // Transaksi masuk hanya jika memang pengembalian bahan.
                            $returns->where('tipe', 'in')
                                ->where(function ($remarks) {
                                $remarks->where('keterangan', 'like', '%return%')
                                    ->orWhere('keterangan', 'like', '%pengembalian%');
                            });
                        });
                })
                ->orderBy('tanggal')
                ->orderBy('id')
                ->get();



            // =================================================

            // DATA SPK

            // =================================================

            $data = $spkModel->data ?? [];



            if (!is_array($data)) {

                $data = [];

            }



            // =================================================

            // SIGNATURE APPROVAL SPK

            // =================================================

            $signature = SignatureSpk::with([

                'madeBy.karyawan.divisi',

                'checkedBy.karyawan.divisi',

                'checkedBy2.karyawan.divisi',

                'approvedBy.karyawan.divisi',

                'supplier',

            ])

                ->where('spk_id', $spkModel->id)

                ->first();



            // =================================================

            // PAYMENT REQUEST

            // =================================================

            $paymentRequest = PaymentRequest::where(

                'spk_id',

                $spkModel->id

            )

                ->latest()

                ->first();



            // =================================================

            // ITEMS

            // =================================================

            $items = collect(

                $data['items'] ?? []

            )->map(function ($item) {



                if (!is_array($item)) {

                    $item = [];

                }



                // Fallback kode untuk SPK lama yang belum memiliki kode.

                // Kode tersimpan yang valid tetap dipertahankan.

                $kode = trim((string) ($item['kode'] ?? ''));

                if ($kode === '' || $kode === '-') {

                    $detailId = $item['detail_po_id'] ?? $item['detail_id'] ?? null;

                    if ($detailId) {

                        $detailPo = DetailPo::find($detailId);

                        $detail = $detailPo?->detail ?? [];

                        if (!is_array($detail)) {

                            $detail = [];

                        }

                        $article = trim((string) ($detail['article_nr_'] ?? ''));

                        $nwCode = trim((string) ($detail['nw_code'] ?? ''));

                        $kode = ($article !== '' && $article !== '-') ? $article

                            : (($nwCode !== '' && $nwCode !== '-') ? $nwCode : '-');

                    }

                }

                $item['kode'] = ($kode !== '' ? $kode : '-');



                // =================================================

                // SATUAN

                // =================================================

                $satuan = strtolower(

                    trim(

                        (string) (

                            $item['satuan'] ?? 'pcs'

                        )

                    )

                );



                if ($satuan === '') {

                    $satuan = 'pcs';

                }



                // =================================================

                // QTY

                // =================================================

                $qty = $item['qty'] ?? 0;



                if (is_string($qty)) {



                    $qty = trim($qty);



                    if ($qty !== '') {



                        if (

                            str_contains($qty, ',') &&

                            !str_contains($qty, '.')

                        ) {

                            $qty = str_replace(',', '.', $qty);

                        }



                        $qty = (float) $qty;



                    } else {



                        $qty = 0;

                    }



                } else {



                    $qty = (float) $qty;

                }



                // =================================================

                // SET

                // =================================================

                $setQty = 0;



                if ($satuan === 'set') {

                    $setQty = $qty;

                }



                // =================================================

                // MAIN QTY

                // =================================================

                $mainQty = $satuan === 'set'

                    ? 0

                    : $qty;



                return [



                    // =================================================

                    // DETAIL PO

                    // =================================================

                    'detail_id' =>

                        $item['detail_po_id']

                        ?? $item['detail_id']

                        ?? null,



                    // =================================================

                    // IDENTITAS ITEM

                    // =================================================

                    'kode' =>

                        $item['kode']

                        ?? '-',



                    'nama' =>

                        $item['nama']

                        ?? '-',



                    // =================================================

                    // CUSTOM VALUE

                    // =================================================

                    'custom_columns' =>

                        $item['custom_columns']

                        ?? [],



                    // =================================================

                    // QUANTITY UTAMA

                    // =================================================

                    'pcs' =>

                        $mainQty,



                    // =================================================

                    // SET

                    // =================================================

                    'set' =>

                        $setQty,



                    // =================================================

                    // SATUAN

                    // =================================================

                    'satuan' =>

                        $item['satuan']

                        ?? 'pcs',



                    // =================================================

                    // HARGA

                    // =================================================

                    'harga' =>

                        $item['harga']

                        ?? 0,



                    // =================================================

                    // TOTAL

                    // =================================================

                    'total' =>

                        $item['total']

                        ?? 0,



                    // =================================================

                    // IMAGE

                    // =================================================

                    'images' =>

                        $item['images']

                        ?? [],



                    // =================================================

                    // CATATAN

                    // =================================================

                    'catatan' =>

                        $item['catatan']

                        ?? [],



                    // =================================================

                    // DIMENSI

                    // =================================================

                    'p' =>

                        $item['p']

                        ?? '-',



                    'l' =>

                        $item['l']

                        ?? '-',



                    't' =>

                        $item['t']

                        ?? '-',



                    // =================================================

                    // MATERIAL

                    // =================================================

                    'material' =>

                        $item['material']

                        ?? '-',

                ];

            })->values();



            // =====================================================

            // FINAL DATA EDIT

            // =====================================================

            $spk = [



                // =================================================

                // SIGNATURE

                // =================================================

                'signature' =>

                    $signature,



                // =================================================

                // ID

                // =================================================

                'id' =>

                    $spkModel->id,



                // =================================================

                // STATUS

                // =================================================

                'status' =>

                    $spkModel->status

                    ?? 'draft',



                // =================================================

                // PAYMENT REQUEST STATUS

                // =================================================

                'request_status' =>

                    $paymentRequest->status

                    ?? null,



                // =================================================

                // NO SPK

                // =================================================

                'no_spk' =>

                    $data['no_spk']

                    ?? '-',



                // =================================================

                // NO PO

                // =================================================

                'no_po' =>

                    $data['no_po']

                    ?? '-',



                // =================================================

                // SUPPLIER

                // =================================================

                'nama' =>

                    $data['sup']

                    ?? '-',



                'sup_id' =>

                    !empty($data['sup_id'])

                    ? $data['sup_id']

                    : (

                        !empty($data['sup'])

                        ? Supplier::where(

                            'name',

                            $data['sup']

                        )->value('id')

                        : null

                    ),



                // =================================================

                // TANGGAL TERIMA

                // =================================================

                'tgl_terima' =>

                    $data['tgl_terima']

                    ?? null,



                // =================================================

                // TANGGAL SELESAI

                // =================================================

                'tgl_selesai' =>

                    $data['tgl_selesai']

                    ?? null,



                // =================================================

                // KATEGORI

                // =================================================

                'type' =>

                    $data['kategori']

                    ?? '-',



                // =================================================

                // ITEMS

                // =================================================

                'items' =>

                    $items,



                // =================================================

                // MODE

                // =================================================

                'mode' =>

                    'edit',



                // =================================================

                // PAYMENTS

                // =================================================

                'payments' =>

                    $data['payments']

                    ?? [],



                // =================================================

                // CHECKED TYPES

                // =================================================

                'checked_types' =>

                    $data['checked_types']

                    ?? [],



                // =================================================

                // CUSTOM HEADERS

                // =================================================

                'custom_headers' =>

                    $data['custom_headers']

                    ?? [],



                // =================================================

                // PPN

                // =================================================

                'ppn_enabled' =>

                    (bool) (

                        $data['ppn_enabled']

                        ?? false

                    ),



                'ppn_rate' =>

                    (float) (

                        $data['ppn_rate']

                        ?? 11

                    ),

            ];

        }



        // =====================================================

        // CREATE MODE

        // =====================================================
        else {



            $po = Po::with('details')

                ->findOrFail($id);



            // =================================================

            // GENERATE NO SPK

            // =================================================

            $noSpk =

                $this->generateNoSpk(

                    $po->order_no

                );



            // =================================================

            // ITEMS DARI PO

            // =================================================

            $items = $po->details->map(function ($d) {



                $detail = $d->detail;



                if (!is_array($detail)) {

                    $detail = [];

                }



                // =================================================

                // NORMALISASI DIMENSI

                //

                // PENTING:

                // Format normal item_w/item_d/item_h tetap

                // menjadi prioritas pertama.

                //

                // Kalau Home Buyers menyimpan dimensi pada

                // field lama / berbeda, baru fallback digunakan.

                //

                // Kalau item_w/item_d/item_h bernilai 0,

                // dianggap belum memiliki dimensi valid.

                // =================================================



                // -------------------------------------------------

                // P / WIDTH

                // -------------------------------------------------

                $dimensionW = null;



                $primaryW = $detail['item_w'] ?? null;



                if (

                    $primaryW !== null &&

                    trim((string) $primaryW) !== '' &&

                    !(

                        is_numeric($primaryW) &&

                        (float) $primaryW == 0

                    )

                ) {



                    $dimensionW = $primaryW;



                } else {



                    foreach ([

                        'dimention_(cm)',

                        'dimension_(cm)',

                        'dimension',

                        'w',

                        'width',

                    ] as $key) {



                        if (

                            array_key_exists($key, $detail) &&

                            $detail[$key] !== null &&

                            trim((string) $detail[$key]) !== '' &&

                            !(

                                is_numeric($detail[$key]) &&

                                (float) $detail[$key] == 0

                            )

                        ) {



                            $dimensionW = $detail[$key];



                            break;

                        }

                    }

                }



                // -------------------------------------------------

                // L / DEPTH

                // -------------------------------------------------

                $dimensionD = null;



                $primaryD = $detail['item_d'] ?? null;



                if (

                    $primaryD !== null &&

                    trim((string) $primaryD) !== '' &&

                    !(

                        is_numeric($primaryD) &&

                        (float) $primaryD == 0

                    )

                ) {



                    $dimensionD = $primaryD;



                } else {



                    foreach ([

                        'd',

                        'depth',

                        'lebar',

                    ] as $key) {



                        if (

                            array_key_exists($key, $detail) &&

                            $detail[$key] !== null &&

                            trim((string) $detail[$key]) !== '' &&

                            !(

                                is_numeric($detail[$key]) &&

                                (float) $detail[$key] == 0

                            )

                        ) {



                            $dimensionD = $detail[$key];



                            break;

                        }

                    }

                }



                // -------------------------------------------------

                // T / HEIGHT

                // -------------------------------------------------

                $dimensionH = null;



                $primaryH = $detail['item_h'] ?? null;



                if (

                    $primaryH !== null &&

                    trim((string) $primaryH) !== '' &&

                    !(

                        is_numeric($primaryH) &&

                        (float) $primaryH == 0

                    )

                ) {



                    $dimensionH = $primaryH;



                } else {



                    foreach ([

                        'h',

                        'height',

                        'tinggi',

                    ] as $key) {



                        if (

                            array_key_exists($key, $detail) &&

                            $detail[$key] !== null &&

                            trim((string) $detail[$key]) !== '' &&

                            !(

                                is_numeric($detail[$key]) &&

                                (float) $detail[$key] == 0

                            )

                        ) {



                            $dimensionH = $detail[$key];



                            break;

                        }

                    }

                }



                // =================================================

                // IMAGE

                // =================================================

                $images = [];



                if (!empty($detail['photo'])) {

                    $images[] = $detail['photo'];

                }



                // =================================================

                // SATUAN DEFAULT CREATE

                // =================================================

                $satuan = 'pcs';



                // =================================================

                // QTY DARI PO

                // =================================================

                $qty = $detail['qty'] ?? 0;



                if (is_string($qty)) {



                    $qty = trim($qty);



                    if ($qty === '') {



                        $qty = 0;



                    } elseif (

                        str_contains($qty, ',') &&

                        !str_contains($qty, '.')

                    ) {



                        // 56,5 -> 56.5

                        $qty = str_replace(

                            ',',

                            '.',

                            $qty

                        );



                    } elseif (

                        str_contains($qty, ',') &&

                        str_contains($qty, '.')

                    ) {



                        // 1.250,5 -> 1250.5

                        if (

                            strrpos($qty, ',') >

                            strrpos($qty, '.')

                        ) {



                            $qty = str_replace(

                                '.',

                                '',

                                $qty

                            );



                            $qty = str_replace(

                                ',',

                                '.',

                                $qty

                            );



                        } else {



                            // 1,250.5 -> 1250.5

                            $qty = str_replace(

                                ',',

                                '',

                                $qty

                            );

                        }



                    } elseif (

                        substr_count($qty, '.') > 1

                    ) {



                        // 1.250.000 -> 1250000

                        $qty = str_replace(

                            '.',

                            '',

                            $qty

                        );

                    }



                    $qty = is_numeric($qty)

                        ? (float) $qty

                        : 0;



                } else {



                    $qty = is_numeric($qty)

                        ? (float) $qty

                        : 0;

                }



                // =================================================

                // PCS / SET

                // =================================================

                $mainQty = $qty;



                $setQty = 0;



                // =================================================

                // RETURN ITEM

                // =================================================

                return [



                    'detail_id' =>

                        $d->id ?? null,



                    'kode' => (function () use ($detail) {

                        $article = trim((string) ($detail['article_nr_'] ?? ''));

                        $nwCode = trim((string) ($detail['nw_code'] ?? ''));

                        return ($article !== '' && $article !== '-') ? $article

                            : (($nwCode !== '' && $nwCode !== '-') ? $nwCode : '-');

                    })(),



                    'nama' =>

                        $detail['description']

                        ?? '-',



                    'custom_columns' =>

                        [],



                    // QTY ASLI

                    'qty' =>

                        $qty,



                    // QUANTITY UTAMA

                    'pcs' =>

                        $mainQty,



                    // SET

                    'set' =>

                        $setQty,



                    // SATUAN

                    'satuan' =>

                        $satuan,



                    // HARGA

                    'harga' =>

                        $detail['harga']

                        ?? 0,



                    // TOTAL

                    'total' =>

                        0,



                    // IMAGE

                    'images' =>

                        $images,



                    // CATATAN

                    'catatan' =>

                        $d->remark_update

                        ?? '',



                    // =================================================

                    // DIMENSI P

                    // =================================================

                    'p' =>

                        $dimensionW

                        ?? '-',



                    // =================================================

                    // DIMENSI L

                    // =================================================

                    'l' =>

                        $dimensionD

                        ?? '-',



                    // =================================================

                    // DIMENSI T

                    // =================================================

                    't' =>

                        $dimensionH

                        ?? '-',



                    // =================================================

                    // MATERIAL

                    // =================================================

                    'material' =>

                        $detail['composition']

                        ?? '-',

                ];



            })->values();



            // =====================================================

            // FINAL DATA CREATE

            // =====================================================

            $spk = [



                'id' =>

                    $po->id,



                'status' =>

                    'draft',



                'request_status' =>

                    null,



                'no_spk' =>

                    $noSpk,



                'no_po' =>

                    $po->order_no,



                'nama' =>

                    $po->supplier_name

                    ?? '-',



                'tgl_terima' =>

                    now()->format('Y-m-d'),



                'tgl_selesai' =>

                    $request->tgl_selesai,



                'type' =>

                    'rangka',



                'items' =>

                    $items,



                'payments' =>

                    [],



                'mode' =>

                    'create',



                'checked_types' =>

                    [],



                'custom_headers' =>

                    [],



                'ppn_enabled' =>

                    false,



                'ppn_rate' =>

                    11,

            ];

        }



        // =====================================================

        // RETURN VIEW

        // =====================================================

        return view(

            'pages.spk.index',

            compact(

                'spk',

                'jenisSuppliers',

                'viewOnly',

                'bahanBaku',
                'isMagicApproval',
                'magicApproval',
                'magicSlot',
                'magicApprover',
                'approvalToken'

            )

        );

    }




    //     public function index(Request $request, $id)
// {
//     $viewOnly = $request->is('spk/views/*');

    //     $bahanBaku = collect();

    //     $mode = (
//         $request->routeIs('spk.edit') ||
//         $request->routeIs('spk.view')
//     )
//         ? 'edit'
//         : 'create';

    //     $jenisSuppliers = JenisSupplier::orderBy('name')->get();

    //     /*
//     |--------------------------------------------------------------------------
//     | HELPER VALIDASI DIMENSI
//     |--------------------------------------------------------------------------
//     |
//     | Nilai berikut dianggap TIDAK VALID:
//     | - null
//     | - string kosong
//     | - "-"
//     | - "0"
//     | - 0
//     |
//     */
//     $isValidDimension = function ($value) {

    //         if ($value === null) {
//             return false;
//         }

    //         $value = trim((string) $value);

    //         if ($value === '') {
//             return false;
//         }

    //         if ($value === '-') {
//             return false;
//         }

    //         if (is_numeric($value) && (float) $value == 0) {
//             return false;
//         }

    //         return true;
//     };

    //     /*
//     |--------------------------------------------------------------------------
//     | HELPER AMBIL DIMENSI DARI DETAIL PO
//     |--------------------------------------------------------------------------
//     */
//     $getDimensionFromDetail = function ($detail, array $keys) use ($isValidDimension) {

    //         if (!is_array($detail)) {
//             return null;
//         }

    //         foreach ($keys as $key) {

    //             if (
//                 array_key_exists($key, $detail) &&
//                 $isValidDimension($detail[$key])
//             ) {
//                 return $detail[$key];
//             }
//         }

    //         return null;
//     };

    //     /*
//     |--------------------------------------------------------------------------
//     | EDIT MODE
//     |--------------------------------------------------------------------------
//     */
//     if ($mode === 'edit') {

    //         $spkModel = Spk::findOrFail($id);

    //         /*
//         |--------------------------------------------------------------------------
//         | BAHAN BAKU
//         |--------------------------------------------------------------------------
//         */
//         $bahanBaku = TransaksiStok::with('stok')
//             ->where('spk_id', $spkModel->id)
//             ->where('tipe', 'out')
//             ->orderBy('tanggal')
//             ->get();

    //         /*
//         |--------------------------------------------------------------------------
//         | DATA SPK
//         |--------------------------------------------------------------------------
//         */
//         $data = $spkModel->data ?? [];

    //         if (!is_array($data)) {
//             $data = [];
//         }

    //         /*
//         |--------------------------------------------------------------------------
//         | SIGNATURE APPROVAL SPK
//         |--------------------------------------------------------------------------
//         */
//         $signature = SignatureSpk::with([
//             'madeBy.karyawan.divisi',
//             'checkedBy.karyawan.divisi',
//             'checkedBy2.karyawan.divisi',
//             'approvedBy.karyawan.divisi',
//             'supplier',
//         ])
//             ->where('spk_id', $spkModel->id)
//             ->first();

    //         /*
//         |--------------------------------------------------------------------------
//         | PAYMENT REQUEST
//         |--------------------------------------------------------------------------
//         */
//         $paymentRequest = PaymentRequest::where(
//             'spk_id',
//             $spkModel->id
//         )
//             ->latest()
//             ->first();

    //         /*
//         |--------------------------------------------------------------------------
//         | ITEMS
//         |--------------------------------------------------------------------------
//         */
//         $items = collect(
//             $data['items'] ?? []
//         )->map(function ($item) use (
//             $isValidDimension,
//             $getDimensionFromDetail
//         ) {

    //             if (!is_array($item)) {
//                 $item = [];
//             }

    //             /*
//             |--------------------------------------------------------------------------
//             | DETAIL PO ID
//             |--------------------------------------------------------------------------
//             */
//             $detailId =
//                 $item['detail_po_id']
//                 ?? $item['detail_id']
//                 ?? null;

    //             /*
//             |--------------------------------------------------------------------------
//             | AMBIL DETAIL PO JIKA DIMENSI SPK TIDAK LENGKAP
//             |--------------------------------------------------------------------------
//             |
//             | Kita tidak langsung mengambil DetailPo.
//             |
//             | Hanya ambil kalau memang diperlukan.
//             |
//             */
//             $detailPo = null;

    //             /*
//             |--------------------------------------------------------------------------
//             | DIMENSI P
//             |--------------------------------------------------------------------------
//             |
//             | PRIORITAS:
//             |
//             | 1. p dari SPK
//             | 2. item_w dari SPK
//             | 3. w / width / dimension dari SPK
//             | 4. DetailPo item_w
//             | 5. DetailPo field lama
//             |
//             */

    //             $dimensionW = null;

    //             if (
//                 array_key_exists('p', $item) &&
//                 $isValidDimension($item['p'])
//             ) {
//                 $dimensionW = $item['p'];
//             }

    //             /*
//             |--------------------------------------------------------------------------
//             | FALLBACK DIMENSI DARI DATA ITEM SPK
//             |--------------------------------------------------------------------------
//             */
//             if (!$isValidDimension($dimensionW)) {

    //                 $dimensionW = $getDimensionFromDetail(
//                     $item,
//                     [
//                         'item_w',
//                         'dimention_(cm)',
//                         'dimension_(cm)',
//                         'dimension',
//                         'w',
//                         'width',
//                     ]
//                 );
//             }

    //             /*
//             |--------------------------------------------------------------------------
//             | DIMENSI L
//             |--------------------------------------------------------------------------
//             */
//             $dimensionD = null;

    //             if (
//                 array_key_exists('l', $item) &&
//                 $isValidDimension($item['l'])
//             ) {
//                 $dimensionD = $item['l'];
//             }

    //             /*
//             |--------------------------------------------------------------------------
//             | FALLBACK DIMENSI DARI DATA ITEM SPK
//             |--------------------------------------------------------------------------
//             */
//             if (!$isValidDimension($dimensionD)) {

    //                 $dimensionD = $getDimensionFromDetail(
//                     $item,
//                     [
//                         'item_d',
//                         'd',
//                         'depth',
//                         'lebar',
//                     ]
//                 );
//             }

    //             /*
//             |--------------------------------------------------------------------------
//             | DIMENSI T
//             |--------------------------------------------------------------------------
//             */
//             $dimensionH = null;

    //             if (
//                 array_key_exists('t', $item) &&
//                 $isValidDimension($item['t'])
//             ) {
//                 $dimensionH = $item['t'];
//             }

    //             /*
//             |--------------------------------------------------------------------------
//             | FALLBACK DIMENSI DARI DATA ITEM SPK
//             |--------------------------------------------------------------------------
//             */
//             if (!$isValidDimension($dimensionH)) {

    //                 $dimensionH = $getDimensionFromDetail(
//                     $item,
//                     [
//                         'item_h',
//                         'h',
//                         'height',
//                         'tinggi',
//                     ]
//                 );
//             }

    //             /*
//             |--------------------------------------------------------------------------
//             | JIKA DIMENSI MASIH TIDAK ADA
//             |--------------------------------------------------------------------------
//             |
//             | BARU ambil dari DetailPo.
//             |
//             | Ini penting supaya data SPK yang sudah benar tidak tertimpa.
//             |
//             */
//             if (
//                 !$isValidDimension($dimensionW) ||
//                 !$isValidDimension($dimensionD) ||
//                 !$isValidDimension($dimensionH)
//             ) {

    //                 if (!empty($detailId)) {

    //                     $detailPoModel = DetailPo::find($detailId);

    //                     if ($detailPoModel) {

    //                         $detailPo = $detailPoModel->detail;

    //                         if (!is_array($detailPo)) {
//                             $detailPo = [];
//                         }

    //                         /*
//                         |--------------------------------------------------------------------------
//                         | P DARI DETAIL PO
//                         |--------------------------------------------------------------------------
//                         */
//                         if (!$isValidDimension($dimensionW)) {

    //                             $dimensionW = $getDimensionFromDetail(
//                                 $detailPo,
//                                 [
//                                     'item_w',
//                                     'dimention_(cm)',
//                                     'dimension_(cm)',
//                                     'dimension',
//                                     'w',
//                                     'width',
//                                 ]
//                             );
//                         }

    //                         /*
//                         |--------------------------------------------------------------------------
//                         | L DARI DETAIL PO
//                         |--------------------------------------------------------------------------
//                         */
//                         if (!$isValidDimension($dimensionD)) {

    //                             $dimensionD = $getDimensionFromDetail(
//                                 $detailPo,
//                                 [
//                                     'item_d',
//                                     'd',
//                                     'depth',
//                                     'lebar',
//                                 ]
//                             );
//                         }

    //                         /*
//                         |--------------------------------------------------------------------------
//                         | T DARI DETAIL PO
//                         |--------------------------------------------------------------------------
//                         */
//                         if (!$isValidDimension($dimensionH)) {

    //                             $dimensionH = $getDimensionFromDetail(
//                                 $detailPo,
//                                 [
//                                     'item_h',
//                                     'h',
//                                     'height',
//                                     'tinggi',
//                                 ]
//                             );
//                         }
//                     }
//                 }
//             }

    //             /*
//             |--------------------------------------------------------------------------
//             | SATUAN
//             |--------------------------------------------------------------------------
//             */
//             $satuan = strtolower(
//                 trim(
//                     (string) (
//                         $item['satuan'] ?? 'pcs'
//                     )
//                 )
//             );

    //             if ($satuan === '') {
//                 $satuan = 'pcs';
//             }

    //             /*
//             |--------------------------------------------------------------------------
//             | QTY
//             |--------------------------------------------------------------------------
//             */
//             $qty = $item['qty'] ?? 0;

    //             if (is_string($qty)) {

    //                 $qty = trim($qty);

    //                 if ($qty !== '') {

    //                     if (
//                         str_contains($qty, ',') &&
//                         !str_contains($qty, '.')
//                     ) {
//                         $qty = str_replace(',', '.', $qty);
//                     }

    //                     $qty = (float) $qty;

    //                 } else {

    //                     $qty = 0;
//                 }

    //             } else {

    //                 $qty = (float) $qty;
//             }

    //             /*
//             |--------------------------------------------------------------------------
//             | SET
//             |--------------------------------------------------------------------------
//             */
//             $setQty = 0;

    //             if ($satuan === 'set') {
//                 $setQty = $qty;
//             }

    //             /*
//             |--------------------------------------------------------------------------
//             | MAIN QTY
//             |--------------------------------------------------------------------------
//             */
//             $mainQty = $satuan === 'set'
//                 ? 0
//                 : $qty;

    //             /*
//             |--------------------------------------------------------------------------
//             | RETURN ITEM
//             |--------------------------------------------------------------------------
//             */
//             return [

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | DETAIL PO
//                 |--------------------------------------------------------------------------
//                 */
//                 'detail_id' =>
//                     $detailId,

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | IDENTITAS ITEM
//                 |--------------------------------------------------------------------------
//                 */
//                 'kode' =>
//                     $item['kode']
//                     ?? '-',

    //                 'nama' =>
//                     $item['nama']
//                     ?? '-',

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | CUSTOM VALUE
//                 |--------------------------------------------------------------------------
//                 */
//                 'custom_columns' =>
//                     $item['custom_columns']
//                     ?? [],

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | QUANTITY UTAMA
//                 |--------------------------------------------------------------------------
//                 */
//                 'pcs' =>
//                     $mainQty,

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | SET
//                 |--------------------------------------------------------------------------
//                 */
//                 'set' =>
//                     $setQty,

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | SATUAN
//                 |--------------------------------------------------------------------------
//                 */
//                 'satuan' =>
//                     $item['satuan']
//                     ?? 'pcs',

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | HARGA
//                 |--------------------------------------------------------------------------
//                 */
//                 'harga' =>
//                     $item['harga']
//                     ?? 0,

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | TOTAL
//                 |--------------------------------------------------------------------------
//                 */
//                 'total' =>
//                     $item['total']
//                     ?? 0,

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | IMAGE
//                 |--------------------------------------------------------------------------
//                 */
//                 'images' =>
//                     $item['images']
//                     ?? [],

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | CATATAN
//                 |--------------------------------------------------------------------------
//                 */
//                 'catatan' =>
//                     $item['catatan']
//                     ?? [],

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | DIMENSI
//                 |--------------------------------------------------------------------------
//                 */
//                 'p' =>
//                     $isValidDimension($dimensionW)
//                         ? $dimensionW
//                         : '-',

    //                 'l' =>
//                     $isValidDimension($dimensionD)
//                         ? $dimensionD
//                         : '-',

    //                 't' =>
//                     $isValidDimension($dimensionH)
//                         ? $dimensionH
//                         : '-',

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | MATERIAL
//                 |--------------------------------------------------------------------------
//                 */
//                 'material' =>
//                     $item['material']
//                     ?? '-',
//             ];

    //         })->values();

    //         /*
//         |--------------------------------------------------------------------------
//         | FINAL DATA EDIT
//         |--------------------------------------------------------------------------
//         */
//         $spk = [

    //             /*
//             |--------------------------------------------------------------------------
//             | SIGNATURE
//             |--------------------------------------------------------------------------
//             */
//             'signature' =>
//                 $signature,

    //             /*
//             |--------------------------------------------------------------------------
//             | ID
//             |--------------------------------------------------------------------------
//             */
//             'id' =>
//                 $spkModel->id,

    //             /*
//             |--------------------------------------------------------------------------
//             | STATUS
//             |--------------------------------------------------------------------------
//             */
//             'status' =>
//                 $spkModel->status
//                 ?? 'draft',

    //             /*
//             |--------------------------------------------------------------------------
//             | PAYMENT REQUEST STATUS
//             |--------------------------------------------------------------------------
//             */
//             'request_status' =>
//                 $paymentRequest->status
//                 ?? null,

    //             /*
//             |--------------------------------------------------------------------------
//             | NO SPK
//             |--------------------------------------------------------------------------
//             */
//             'no_spk' =>
//                 $data['no_spk']
//                 ?? '-',

    //             /*
//             |--------------------------------------------------------------------------
//             | NO PO
//             |--------------------------------------------------------------------------
//             */
//             'no_po' =>
//                 $data['no_po']
//                 ?? '-',

    //             /*
//             |--------------------------------------------------------------------------
//             | SUPPLIER
//             |--------------------------------------------------------------------------
//             */
//             'nama' =>
//                 $data['sup']
//                 ?? '-',

    //             /*
//             |--------------------------------------------------------------------------
//             | TANGGAL TERIMA
//             |--------------------------------------------------------------------------
//             */
//             'tgl_terima' =>
//                 $data['tgl_terima']
//                 ?? null,

    //             /*
//             |--------------------------------------------------------------------------
//             | TANGGAL SELESAI
//             |--------------------------------------------------------------------------
//             */
//             'tgl_selesai' =>
//                 $data['tgl_selesai']
//                 ?? null,

    //             /*
//             |--------------------------------------------------------------------------
//             | KATEGORI
//             |--------------------------------------------------------------------------
//             */
//             'type' =>
//                 $data['kategori']
//                 ?? '-',

    //             /*
//             |--------------------------------------------------------------------------
//             | ITEMS
//             |--------------------------------------------------------------------------
//             */
//             'items' =>
//                 $items,

    //             /*
//             |--------------------------------------------------------------------------
//             | MODE
//             |--------------------------------------------------------------------------
//             */
//             'mode' =>
//                 'edit',

    //             /*
//             |--------------------------------------------------------------------------
//             | PAYMENTS
//             |--------------------------------------------------------------------------
//             */
//             'payments' =>
//                 $data['payments']
//                 ?? [],

    //             /*
//             |--------------------------------------------------------------------------
//             | CHECKED TYPES
//             |--------------------------------------------------------------------------
//             */
//             'checked_types' =>
//                 $data['checked_types']
//                 ?? [],

    //             /*
//             |--------------------------------------------------------------------------
//             | CUSTOM HEADERS
//             |--------------------------------------------------------------------------
//             */
//             'custom_headers' =>
//                 $data['custom_headers']
//                 ?? [],

    //             /*
//             |--------------------------------------------------------------------------
//             | PPN
//             |--------------------------------------------------------------------------
//             */
//             'ppn_enabled' =>
//                 (bool) (
//                     $data['ppn_enabled']
//                     ?? false
//                 ),

    //             'ppn_rate' =>
//                 (float) (
//                     $data['ppn_rate']
//                     ?? 11
//                 ),
//         ];

    //     }

    //     /*
//     |--------------------------------------------------------------------------
//     | CREATE MODE
//     |--------------------------------------------------------------------------
//     */
//     else {

    //         $po = Po::with('details')
//             ->findOrFail($id);

    //         /*
//         |--------------------------------------------------------------------------
//         | GENERATE NO SPK
//         |--------------------------------------------------------------------------
//         */
//         $noSpk =
//             $this->generateNoSpk(
//                 $po->order_no
//             );

    //         /*
//         |--------------------------------------------------------------------------
//         | ITEMS DARI PO
//         |--------------------------------------------------------------------------
//         */
//         $items = $po->details->map(function ($d) use (
//             $isValidDimension,
//             $getDimensionFromDetail
//         ) {

    //             $detail = $d->detail;

    //             if (!is_array($detail)) {
//                 $detail = [];
//             }

    //             /*
//             |--------------------------------------------------------------------------
//             | DIMENSI P
//             |--------------------------------------------------------------------------
//             */
//             $dimensionW = $getDimensionFromDetail(
//                 $detail,
//                 [
//                     'item_w',
//                     'dimention_(cm)',
//                     'dimension_(cm)',
//                     'dimension',
//                     'w',
//                     'width',
//                 ]
//             );

    //             /*
//             |--------------------------------------------------------------------------
//             | DIMENSI L
//             |--------------------------------------------------------------------------
//             */
//             $dimensionD = $getDimensionFromDetail(
//                 $detail,
//                 [
//                     'item_d',
//                     'd',
//                     'depth',
//                     'lebar',
//                 ]
//             );

    //             /*
//             |--------------------------------------------------------------------------
//             | DIMENSI T
//             |--------------------------------------------------------------------------
//             */
//             $dimensionH = $getDimensionFromDetail(
//                 $detail,
//                 [
//                     'item_h',
//                     'h',
//                     'height',
//                     'tinggi',
//                 ]
//             );

    //             /*
//             |--------------------------------------------------------------------------
//             | IMAGE
//             |--------------------------------------------------------------------------
//             */
//             $images = [];

    //             if (!empty($detail['photo'])) {
//                 $images[] = $detail['photo'];
//             }

    //             /*
//             |--------------------------------------------------------------------------
//             | SATUAN
//             |--------------------------------------------------------------------------
//             */
//             $satuan = 'pcs';

    //             /*
//             |--------------------------------------------------------------------------
//             | QTY
//             |--------------------------------------------------------------------------
//             */
//             $qty = $detail['qty'] ?? 0;

    //             if (is_string($qty)) {

    //                 $qty = trim($qty);

    //                 if ($qty === '') {

    //                     $qty = 0;

    //                 } elseif (
//                     str_contains($qty, ',') &&
//                     !str_contains($qty, '.')
//                 ) {

    //                     /*
//                     |--------------------------------------------------------------------------
//                     | 56,5 -> 56.5
//                     |--------------------------------------------------------------------------
//                     */
//                     $qty = str_replace(
//                         ',',
//                         '.',
//                         $qty
//                     );

    //                 } elseif (
//                     str_contains($qty, ',') &&
//                     str_contains($qty, '.')
//                 ) {

    //                     /*
//                     |--------------------------------------------------------------------------
//                     | 1.250,5 -> 1250.5
//                     |--------------------------------------------------------------------------
//                     */
//                     if (
//                         strrpos($qty, ',') >
//                         strrpos($qty, '.')
//                     ) {

    //                         $qty = str_replace(
//                             '.',
//                             '',
//                             $qty
//                         );

    //                         $qty = str_replace(
//                             ',',
//                             '.',
//                             $qty
//                         );

    //                     } else {

    //                         /*
//                         |--------------------------------------------------------------------------
//                         | 1,250.5 -> 1250.5
//                         |--------------------------------------------------------------------------
//                         */
//                         $qty = str_replace(
//                             ',',
//                             '',
//                             $qty
//                         );
//                     }

    //                 } elseif (
//                     substr_count($qty, '.') > 1
//                 ) {

    //                     /*
//                     |--------------------------------------------------------------------------
//                     | 1.250.000 -> 1250000
//                     |--------------------------------------------------------------------------
//                     */
//                     $qty = str_replace(
//                         '.',
//                         '',
//                         $qty
//                     );
//                 }

    //                 $qty = is_numeric($qty)
//                     ? (float) $qty
//                     : 0;

    //             } else {

    //                 $qty = is_numeric($qty)
//                     ? (float) $qty
//                     : 0;
//             }

    //             /*
//             |--------------------------------------------------------------------------
//             | PCS / SET
//             |--------------------------------------------------------------------------
//             */
//             $mainQty = $qty;

    //             $setQty = 0;

    //             /*
//             |--------------------------------------------------------------------------
//             | RETURN ITEM
//             |--------------------------------------------------------------------------
//             */
//             return [

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | DETAIL PO
//                 |--------------------------------------------------------------------------
//                 */
//                 'detail_id' =>
//                     $d->id
//                     ?? null,

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | KODE
//                 |--------------------------------------------------------------------------
//                 */
//                 'kode' =>
//                     $detail['article_nr_']
//                     ?? '-',

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | NAMA
//                 |--------------------------------------------------------------------------
//                 */
//                 'nama' =>
//                     $detail['description']
//                     ?? '-',

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | CUSTOM COLUMN
//                 |--------------------------------------------------------------------------
//                 */
//                 'custom_columns' =>
//                     [],

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | QTY ASLI
//                 |--------------------------------------------------------------------------
//                 */
//                 'qty' =>
//                     $qty,

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | QUANTITY UTAMA
//                 |--------------------------------------------------------------------------
//                 */
//                 'pcs' =>
//                     $mainQty,

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | SET
//                 |--------------------------------------------------------------------------
//                 */
//                 'set' =>
//                     $setQty,

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | SATUAN
//                 |--------------------------------------------------------------------------
//                 */
//                 'satuan' =>
//                     $satuan,

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | HARGA
//                 |--------------------------------------------------------------------------
//                 */
//                 'harga' =>
//                     $detail['harga']
//                     ?? 0,

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | TOTAL
//                 |--------------------------------------------------------------------------
//                 */
//                 'total' =>
//                     0,

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | IMAGE
//                 |--------------------------------------------------------------------------
//                 */
//                 'images' =>
//                     $images,

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | CATATAN
//                 |--------------------------------------------------------------------------
//                 */
//                 'catatan' =>
//                     $d->remark_update
//                     ?? '',

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | DIMENSI P
//                 |--------------------------------------------------------------------------
//                 */
//                 'p' =>
//                     $isValidDimension($dimensionW)
//                         ? $dimensionW
//                         : '-',

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | DIMENSI L
//                 |--------------------------------------------------------------------------
//                 */
//                 'l' =>
//                     $isValidDimension($dimensionD)
//                         ? $dimensionD
//                         : '-',

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | DIMENSI T
//                 |--------------------------------------------------------------------------
//                 */
//                 't' =>
//                     $isValidDimension($dimensionH)
//                         ? $dimensionH
//                         : '-',

    //                 /*
//                 |--------------------------------------------------------------------------
//                 | MATERIAL
//                 |--------------------------------------------------------------------------
//                 */
//                 'material' =>
//                     $detail['composition']
//                     ?? '-',
//             ];

    //         })->values();

    //         /*
//         |--------------------------------------------------------------------------
//         | FINAL DATA CREATE
//         |--------------------------------------------------------------------------
//         */
//         $spk = [

    //             /*
//             |--------------------------------------------------------------------------
//             | ID
//             |--------------------------------------------------------------------------
//             */
//             'id' =>
//                 $po->id,

    //             /*
//             |--------------------------------------------------------------------------
//             | STATUS
//             |--------------------------------------------------------------------------
//             */
//             'status' =>
//                 'draft',

    //             /*
//             |--------------------------------------------------------------------------
//             | REQUEST STATUS
//             |--------------------------------------------------------------------------
//             */
//             'request_status' =>
//                 null,

    //             /*
//             |--------------------------------------------------------------------------
//             | NO SPK
//             |--------------------------------------------------------------------------
//             */
//             'no_spk' =>
//                 $noSpk,

    //             /*
//             |--------------------------------------------------------------------------
//             | NO PO
//             |--------------------------------------------------------------------------
//             */
//             'no_po' =>
//                 $po->order_no,

    //             /*
//             |--------------------------------------------------------------------------
//             | SUPPLIER
//             |--------------------------------------------------------------------------
//             */
//             'nama' =>
//                 $po->supplier_name
//                 ?? '-',

    //             /*
//             |--------------------------------------------------------------------------
//             | TANGGAL TERIMA
//             |--------------------------------------------------------------------------
//             */
//             'tgl_terima' =>
//                 now()->format('Y-m-d'),

    //             /*
//             |--------------------------------------------------------------------------
//             | TANGGAL SELESAI
//             |--------------------------------------------------------------------------
//             */
//             'tgl_selesai' =>
//                 $request->tgl_selesai,

    //             /*
//             |--------------------------------------------------------------------------
//             | TYPE
//             |--------------------------------------------------------------------------
//             */
//             'type' =>
//                 'rangka',

    //             /*
//             |--------------------------------------------------------------------------
//             | ITEMS
//             |--------------------------------------------------------------------------
//             */
//             'items' =>
//                 $items,

    //             /*
//             |--------------------------------------------------------------------------
//             | PAYMENTS
//             |--------------------------------------------------------------------------
//             */
//             'payments' =>
//                 [],

    //             /*
//             |--------------------------------------------------------------------------
//             | MODE
//             |--------------------------------------------------------------------------
//             */
//             'mode' =>
//                 'create',

    //             /*
//             |--------------------------------------------------------------------------
//             | CHECKED TYPES
//             |--------------------------------------------------------------------------
//             */
//             'checked_types' =>
//                 [],

    //             /*
//             |--------------------------------------------------------------------------
//             | CUSTOM HEADERS
//             |--------------------------------------------------------------------------
//             */
//             'custom_headers' =>
//                 [],

    //             /*
//             |--------------------------------------------------------------------------
//             | PPN
//             |--------------------------------------------------------------------------
//             */
//             'ppn_enabled' =>
//                 false,

    //             'ppn_rate' =>
//                 11,
//         ];
//     }

    //     /*
//     |--------------------------------------------------------------------------
//     | RETURN VIEW
//     |--------------------------------------------------------------------------
//     */
//     return view(
//         'pages.spk.index',
//         compact(
//             'spk',
//             'jenisSuppliers',
//             'viewOnly',
//             'bahanBaku'
//         )
//     );
// }
//   public function index(Request $request, $id)
// {
//     $viewOnly = $request->is('spk/views/*');

    //     $bahanBaku = collect();

    //     $mode = (
//         $request->routeIs('spk.edit') ||
//         $request->routeIs('spk.view')
//     )
//         ? 'edit'
//         : 'create';

    //     $jenisSuppliers = JenisSupplier::orderBy('name')->get();

    //     // =====================================================
//     // EDIT MODE
//     // =====================================================
//     if ($mode === 'edit') {

    //         $spkModel = Spk::findOrFail($id);

    //         // =================================================
//         // BAHAN BAKU
//         // =================================================
//         $bahanBaku = TransaksiStok::with('stok')
//             ->where('spk_id', $spkModel->id)
//             ->where('tipe', 'out')
//             ->orderBy('tanggal')
//             ->get();

    //         // =================================================
//         // DATA SPK
//         // =================================================
//         $data = $spkModel->data ?? [];

    //         // Pastikan data array
//         if (!is_array($data)) {
//             $data = [];
//         }

    //         // =================================================
//         // SIGNATURE APPROVAL SPK
//         // =================================================
//         $signature = SignatureSpk::with([
//             'madeBy.karyawan.divisi',
//             'checkedBy.karyawan.divisi',
//             'checkedBy2.karyawan.divisi',
//             'approvedBy.karyawan.divisi',
//             'supplier',
//         ])
//             ->where('spk_id', $spkModel->id)
//             ->first();

    //         // =================================================
//         // PAYMENT REQUEST
//         // =================================================
//         $paymentRequest = PaymentRequest::where(
//             'spk_id',
//             $spkModel->id
//         )
//             ->latest()
//             ->first();

    //         // =================================================
//         // ITEMS
//         // =================================================
//         $items = collect(
//             $data['items'] ?? []
//         )->map(function ($item) {

    //             // Pastikan item array
//             if (!is_array($item)) {
//                 $item = [];
//             }

    //             // =================================================
//             // SATUAN
//             // =================================================
//             $satuan = strtolower(
//                 trim(
//                     (string) (
//                         $item['satuan'] ?? 'pcs'
//                     )
//                 )
//             );

    //             if ($satuan === '') {
//                 $satuan = 'pcs';
//             }

    //             // =================================================
//             // QTY
//             //
//             // PENTING:
//             // Jangan lagi memaksa KG menjadi 0.
//             //
//             // Semua satuan selain SET menggunakan qty
//             // pada kolom quantity utama (.pcs) di Blade.
//             //
//             // Contoh:
//             // qty = 2.5
//             // satuan = kg
//             //
//             // maka:
//             // pcs = 2.5
//             // satuan = kg
//             // =================================================
//             $qty = $item['qty'] ?? 0;

    //             // Handle string decimal Indonesia
//             if (is_string($qty)) {

    //                 $qty = trim($qty);

    //                 if ($qty !== '') {

    //                     // 2,5 -> 2.5
//                     if (
//                         str_contains($qty, ',') &&
//                         !str_contains($qty, '.')
//                     ) {
//                         $qty = str_replace(',', '.', $qty);
//                     }

    //                     $qty = (float) $qty;
//                 } else {
//                     $qty = 0;
//                 }
//             } else {
//                 $qty = (float) $qty;
//             }

    //             // =================================================
//             // SET
//             // =================================================
//             $setQty = 0;

    //             if ($satuan === 'set') {
//                 $setQty = $qty;
//             }

    //             // =================================================
//             // PCS / KG / CUSTOM UNIT
//             //
//             // Quantity utama tetap dikirim melalui "pcs"
//             // karena Blade existing membaca:
//             //
//             // {{ $item['pcs'] }}
//             //
//             // dan JavaScript existing juga menggunakan
//             // .pcs sebagai quantity utama untuk selain SET.
//             // =================================================
//             $mainQty = $satuan === 'set'
//                 ? 0
//                 : $qty;

    //             return [

    //                 // =================================================
//                 // DETAIL PO
//                 // =================================================
//                 'detail_id' =>
//                     $item['detail_po_id']
//                     ?? $item['detail_id']
//                     ?? null,

    //                 // =================================================
//                 // IDENTITAS ITEM
//                 // =================================================
//                 'kode' =>
//                     $item['kode']
//                     ?? '-',

    //                 'nama' =>
//                     $item['nama']
//                     ?? '-',

    //                 // =================================================
//                 // CUSTOM VALUE
//                 // =================================================
//                 'custom_columns' =>
//                     $item['custom_columns']
//                     ?? [],

    //                 // =================================================
//                 // QUANTITY UTAMA
//                 // PCS / KG / CUSTOM UNIT
//                 // =================================================
//                 'pcs' =>
//                     $mainQty,

    //                 // =================================================
//                 // SET
//                 // =================================================
//                 'set' =>
//                     $setQty,

    //                 // =================================================
//                 // SATUAN ASLI
//                 // =================================================
//                 'satuan' =>
//                     $item['satuan']
//                     ?? 'pcs',

    //                 // =================================================
//                 // HARGA
//                 // =================================================
//                 'harga' =>
//                     $item['harga']
//                     ?? 0,

    //                 // =================================================
//                 // TOTAL
//                 // =================================================
//                 'total' =>
//                     $item['total']
//                     ?? 0,

    //                 // =================================================
//                 // IMAGE
//                 // =================================================
//                 'images' =>
//                     $item['images']
//                     ?? [],

    //                 // =================================================
//                 // CATATAN
//                 // =================================================
//                 'catatan' =>
//                     $item['catatan']
//                     ?? [],

    //                 // =================================================
//                 // DIMENSI
//                 // =================================================
//                 'p' =>
//                     $item['p']
//                     ?? '-',

    //                 'l' =>
//                     $item['l']
//                     ?? '-',

    //                 't' =>
//                     $item['t']
//                     ?? '-',

    //                 // =================================================
//                 // MATERIAL
//                 // =================================================
//                 'material' =>
//                     $item['material']
//                     ?? '-',
//             ];
//         })->values();

    //         // =====================================================
//         // FINAL DATA EDIT
//         // =====================================================
//         $spk = [

    //             // =================================================
//             // SIGNATURE
//             // =================================================
//             'signature' =>
//                 $signature,

    //             // =================================================
//             // ID
//             // =================================================
//             'id' =>
//                 $spkModel->id,

    //             // =================================================
//             // STATUS
//             // =================================================
//             'status' =>
//                 $spkModel->status
//                 ?? 'draft',

    //             // =================================================
//             // PAYMENT REQUEST STATUS
//             // =================================================
//             'request_status' =>
//                 $paymentRequest->status
//                 ?? null,

    //             // =================================================
//             // NO SPK
//             // =================================================
//             'no_spk' =>
//                 $data['no_spk']
//                 ?? '-',

    //             // =================================================
//             // NO PO
//             // =================================================
//             'no_po' =>
//                 $data['no_po']
//                 ?? '-',

    //             // =================================================
//             // SUPPLIER
//             // =================================================
//             'nama' =>
//                 $data['sup']
//                 ?? '-',

    //             // =================================================
//             // TANGGAL TERIMA
//             // =================================================
//             'tgl_terima' =>
//                 $data['tgl_terima']
//                 ?? null,

    //             // =================================================
//             // TANGGAL SELESAI
//             // =================================================
//             'tgl_selesai' =>
//                 $data['tgl_selesai']
//                 ?? null,

    //             // =================================================
//             // KATEGORI
//             // =================================================
//             'type' =>
//                 $data['kategori']
//                 ?? '-',

    //             // =================================================
//             // ITEMS
//             // =================================================
//             'items' =>
//                 $items,

    //             // =================================================
//             // MODE
//             // =================================================
//             'mode' =>
//                 'edit',

    //             // =================================================
//             // PAYMENTS
//             // =================================================
//             'payments' =>
//                 $data['payments']
//                 ?? [],

    //             // =================================================
//             // CHECKED TYPES
//             // =================================================
//             'checked_types' =>
//                 $data['checked_types']
//                 ?? [],

    //             // =================================================
//             // CUSTOM HEADERS
//             // =================================================
//             'custom_headers' =>
//                 $data['custom_headers']
//                 ?? [],

    //             // =================================================
//             // PPN
//             // =================================================
//             'ppn_enabled' =>
//                 (bool) (
//                     $data['ppn_enabled']
//                     ?? false
//                 ),

    //             'ppn_rate' =>
//                 (float) (
//                     $data['ppn_rate']
//                     ?? 11
//                 ),
//         ];
//     }

    //     // =====================================================
//     // CREATE MODE
//     // =====================================================
//     else {

    //         $po = Po::with('details')
//             ->findOrFail($id);

    //         // =================================================
//         // GENERATE NO SPK
//         // =================================================
//         $noSpk =
//             $this->generateNoSpk(
//                 $po->order_no
//             );

    //         // =================================================
//         // ITEMS DARI PO
//         // =================================================
//     // =================================================
// // ITEMS DARI PO
// // =================================================
// $items = $po->details->map(function ($d) {

    //     $detail = $d->detail;

    //     if (!is_array($detail)) {
//         $detail = [];
//     }

    //     // =================================================
//     // IMAGE
//     // =================================================
//     $images = [];

    //     if (!empty($detail['photo'])) {
//         $images[] = $detail['photo'];
//     }

    //     // =================================================
//     // SATUAN DEFAULT CREATE
//     // =================================================
//     $satuan = 'pcs';

    //     // =================================================
//     // QTY DARI PO
//     // =================================================
//     $qty = $detail['qty'] ?? 0;

    //     if (is_string($qty)) {

    //         $qty = trim($qty);

    //         if ($qty === '') {

    //             $qty = 0;

    //         } elseif (
//             str_contains($qty, ',') &&
//             !str_contains($qty, '.')
//         ) {

    //             // 56,5 -> 56.5
//             $qty = str_replace(
//                 ',',
//                 '.',
//                 $qty
//             );

    //         } elseif (
//             str_contains($qty, ',') &&
//             str_contains($qty, '.')
//         ) {

    //             // 1.250,5 -> 1250.5
//             if (
//                 strrpos($qty, ',') >
//                 strrpos($qty, '.')
//             ) {

    //                 $qty = str_replace(
//                     '.',
//                     '',
//                     $qty
//                 );

    //                 $qty = str_replace(
//                     ',',
//                     '.',
//                     $qty
//                 );

    //             } else {

    //                 // 1,250.5 -> 1250.5
//                 $qty = str_replace(
//                     ',',
//                     '',
//                     $qty
//                 );
//             }

    //         } elseif (
//             substr_count($qty, '.') > 1
//         ) {

    //             // 1.250.000 -> 1250000
//             $qty = str_replace(
//                 '.',
//                 '',
//                 $qty
//             );
//         }

    //         $qty = is_numeric($qty)
//             ? (float) $qty
//             : 0;

    //     } else {

    //         $qty = is_numeric($qty)
//             ? (float) $qty
//             : 0;
//     }

    //     // =================================================
//     // PCS / SET
//     // =================================================
//     $mainQty = $qty;

    //     $setQty = 0;

    //     // =================================================
//     // RETURN ITEM
//     // =================================================
//     return [

    //         'detail_id' =>
//             $d->id ?? null,

    //         'kode' =>
//             $detail['article_nr_']
//             ?? '-',

    //         'nama' =>
//             $detail['description']
//             ?? '-',

    //         'custom_columns' =>
//             [],

    //         // QTY ASLI
//         'qty' =>
//             $qty,

    //         // QUANTITY UTAMA
//         'pcs' =>
//             $mainQty,

    //         // SET
//         'set' =>
//             $setQty,

    //         // SATUAN
//         'satuan' =>
//             $satuan,

    //         'harga' =>
//             $detail['harga']
//             ?? 0,

    //         'total' =>
//             0,

    //         'images' =>
//             $images,

    //         'catatan' =>
//             $d->remark_update
//             ?? '',

    //         'p' =>
//             $detail['item_w']
//             ?? '-',

    //         'l' =>
//             $detail['item_d']
//             ?? '-',

    //         't' =>
//             $detail['item_h']
//             ?? '-',

    //         'material' =>
//             $detail['composition']
//             ?? '-',
//     ];

    // })->values();

    //         // =====================================================
//         // FINAL DATA CREATE
//         // =====================================================
//         $spk = [

    //             'id' =>
//                 $po->id,

    //             'status' =>
//                 'draft',

    //             'request_status' =>
//                 null,

    //             'no_spk' =>
//                 $noSpk,

    //             'no_po' =>
//                 $po->order_no,

    //             'nama' =>
//                 $po->supplier_name
//                 ?? '-',

    //             'tgl_terima' =>
//                 now()->format('Y-m-d'),

    //             'tgl_selesai' =>
//                 $request->tgl_selesai,

    //             'type' =>
//                 'rangka',

    //             'items' =>
//                 $items,

    //             'payments' =>
//                 [],

    //             'mode' =>
//                 'create',

    //             'checked_types' =>
//                 [],

    //             'custom_headers' =>
//                 [],

    //             'ppn_enabled' =>
//                 false,

    //             'ppn_rate' =>
//                 11,
//         ];
//     }

    //     // =====================================================
//     // RETURN VIEW
//     // =====================================================
//     return view(
//         'pages.spk.index',
//         compact(
//             'spk',
//             'jenisSuppliers',
//             'viewOnly',
//             'bahanBaku'
//         )
//     );
// }

    //   public function index(Request $request, $id)
//     {

    //         $viewOnly = $request->is('spk/views/*');

    //         $bahanBaku = collect(); // <-- default kosong

    //         $mode = (
//             $request->routeIs('spk.edit') ||
//             $request->routeIs('spk.view')
//         )
//             ? 'edit'
//             : 'create';

    //         $jenisSuppliers = JenisSupplier::orderBy('name')->get();

    //         // =====================================================
//         // EDIT MODE
//         // =====================================================
//         if ($mode === 'edit') {

    //             $spkModel = Spk::findOrFail($id);

    //             // =================================================
//             // BAHAN BAKU
//             // =================================================
//             $bahanBaku = TransaksiStok::with('stok')
//                 ->where('spk_id', $spkModel->id)
//                 ->where('tipe', 'out')
//                 ->orderBy('tanggal')
//                 ->get();

    //             $data = $spkModel->data ?? [];

    //             // =================================================
//             // SIGNATURE APPROVAL SPK
//             // =================================================
//             $signature = SignatureSpk::with([
//                 'madeBy.karyawan.divisi',
//                 'checkedBy.karyawan.divisi',
//                 'checkedBy2.karyawan.divisi',
//                 'approvedBy.karyawan.divisi',
//                 'supplier',
//             ])
//                 ->where('spk_id', $spkModel->id)
//                 ->first();

    //             // =================================================
//             // PAYMENT REQUEST
//             // =================================================
//             $paymentRequest = PaymentRequest::where(
//                 'spk_id',
//                 $spkModel->id
//             )
//                 ->latest()
//                 ->first();

    //             // =================================================
//             // ITEMS
//             // =================================================
//             $items = collect(
//                 $data['items'] ?? []
//             )->map(function ($item) {

    //                 return [
//                     'detail_id' =>
//                         $item['detail_po_id'] ?? null,

    //                     'kode' =>
//                         $item['kode'] ?? '-',

    //                     'nama' =>
//                         $item['nama'] ?? '-',

    //                     // CUSTOM VALUE
//                     'custom_columns' =>
//                         $item['custom_columns'] ?? [],

    //                     'pcs' =>
//                         ($item['satuan'] ?? '') === 'pcs'
//                         ? ($item['qty'] ?? 0)
//                         : 0,

    //                     'set' =>
//                         ($item['satuan'] ?? '') === 'set'
//                         ? ($item['qty'] ?? 0)
//                         : 0,

    //                     'harga' =>
//                         $item['harga'] ?? 0,

    //                     'total' =>
//                         $item['total'] ?? 0,

    //                     'satuan' =>
//                         $item['satuan'] ?? 'pcs',

    //                     'images' =>
//                         $item['images'] ?? [],

    //                     'catatan' =>
//                         $item['catatan'] ?? [],

    //                     'p' =>
//                         $item['p'] ?? '-',

    //                     'l' =>
//                         $item['l'] ?? '-',

    //                     't' =>
//                         $item['t'] ?? '-',

    //                     'material' =>
//                         $item['material'] ?? '-',
//                 ];
//             })->values();

    //             // =================================================
//             // FINAL DATA
//             // =================================================
//             $spk = [
//                 'signature' =>
//                     $signature,

    //                 'id' =>
//                     $spkModel->id,

    //                 'status' =>
//                     $spkModel->status ?? 'draft',

    //                 'request_status' =>
//                     $paymentRequest->status ?? null,

    //                 'no_spk' =>
//                     $data['no_spk'] ?? '-',

    //                 'no_po' =>
//                     $data['no_po'] ?? '-',

    //                 'nama' =>
//                     $data['sup'] ?? '-',

    //                 // Tanggal tetap dikirim dalam bentuk data tersimpan.
//                 // Blade yang mengubah ke format date input.
//                 'tgl_terima' =>
//                     $data['tgl_terima'] ?? null,

    //                 'tgl_selesai' =>
//                     $data['tgl_selesai'] ?? null,

    //                 'type' =>
//                     $data['kategori'] ?? '-',

    //                 'items' =>
//                     $items,

    //                 'mode' =>
//                     'edit',

    //                 'payments' =>
//                     $data['payments'] ?? [],

    //                 'checked_types' =>
//                     $data['checked_types'] ?? [],

    //                 // HEADER DINAMIS
//                 'custom_headers' =>
//                     $data['custom_headers'] ?? [],

    //                 // =================================================
//                 // PPN
//                 // Disimpan sebagai konfigurasi SPK, bukan item.
//                 // =================================================
//                 'ppn_enabled' =>
//                     (bool) ($data['ppn_enabled'] ?? false),

    //                 'ppn_rate' =>
//                     (float) ($data['ppn_rate'] ?? 11),
//             ];
//         }

    //         // =====================================================
//         // CREATE MODE
//         // =====================================================
//         else {

    //             $po = Po::with('details')
//                 ->findOrFail($id);

    //             $noSpk =
//                 $this->generateNoSpk(
//                     $po->order_no
//                 );

    //             // =================================================
//             // ITEMS
//             // =================================================
//             $items = $po->details->map(function ($d) {

    //                 $detail = $d->detail;

    //                 $images = [];

    //                 if (!empty($detail['photo'])) {
//                     $images[] = $detail['photo'];
//                 }

    //                 return [
//                     'kode' =>
//                         $detail['article_nr_'] ?? '-',

    //                     'detail_id' =>
//                         $d['id'] ?? '-',

    //                     'nama' =>
//                         $detail['description'] ?? '-',

    //                     // DEFAULT CUSTOM
//                     'custom_columns' =>
//                         [],

    //                     'p' =>
//                         $detail['item_w'] ?? '-',

    //                     'l' =>
//                         $detail['item_d'] ?? '-',

    //                     't' =>
//                         $detail['item_h'] ?? '-',

    //                     'material' =>
//                         $detail['composition'] ?? '-',

    //                     'pcs' =>
//                         $detail['qty'] ?? 0,

    //                     'set' =>
//                         $detail['set'] ?? 0,

    //                     'harga' =>
//                         $detail['harga'] ?? 0,

    //                     'catatan' =>
//                         $d->remark_update ?? '',

    //                     'images' =>
//                         $images,
//                 ];
//             })->values();

    //             // =================================================
//             // FINAL DATA
//             // =================================================
//             $spk = [
//                 'id' =>
//                     $po->id,

    //                 'status' =>
//                     'draft',

    //                 'request_status' =>
//                     null,

    //                 'no_spk' =>
//                     $noSpk,

    //                 'no_po' =>
//                     $po->order_no,

    //                 'nama' =>
//                     $po->supplier_name ?? '-',

    //                 'tgl_terima' =>
//                     now()->format('Y-m-d'),

    //                 'tgl_selesai' =>
//                     $request->tgl_selesai,

    //                 'type' =>
//                     'rangka',

    //                 'items' =>
//                     $items,

    //                 'payments' =>
//                     [],

    //                 'mode' =>
//                     'create',

    //                 'checked_types' =>
//                     [],

    //                 // HEADER KOSONG
//                 'custom_headers' =>
//                     [],

    //                 // PPN default nonaktif.
//                 'ppn_enabled' =>
//                     false,

    //                 'ppn_rate' =>
//                     11,
//             ];
//         }

    //         return view(
//             'pages.spk.index',
//             compact(
//                 'spk',
//                 'jenisSuppliers',
//                 'viewOnly',
//                 'bahanBaku'
//             )
//         );
//     }
    // helper
    private function generateNoSpk($noPo)
    {
        $now = now();
        $year = $now->format('y'); // 26
        $month = $now->format('m'); // 02
        $yearFull = $now->format('Y'); // 2026
        // 🔥 ambil SPK terakhir di tahun yg sama
        $lastSpk = Spk::where('data->no_spk', 'like', "{$year}-%")
            ->orderByDesc('id')
            ->first();
        $nextNumber = 1;
        if ($lastSpk) {
            // contoh: 26-0029/NW NW 25 - 02/02/2026
            $noSpk = $lastSpk->data['no_spk'] ?? '';
            if (preg_match('/^\d{2}-(\d{4})/', $noSpk, $match)) {
                $nextNumber = (int) $match[1] + 1;
            }
        }
        $urut = str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
        $tanggal = $now->format('m/Y');
        return "{$year}-{$urut}/{$noPo}/{$tanggal}";
    }
    //  public function save(Request $request, $poId)
    // {
    //     $kategori = $request->input('spk_type');
    //     $items = $request->input('items', []);
    //     $spkId = $request->input('spk_id');

    //     // =====================================================
    //     // VALIDASI DASAR
    //     // =====================================================
    //     if (!$kategori || empty($items)) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Data tidak lengkap',
    //         ], 422);
    //     }

    //     // =====================================================
    //     // MODE
    //     // =====================================================
    //     $mode = $spkId ? 'edit' : 'create';

    //     $beforeData = [];
    //     $spkModel = null;

    //     // =====================================================
    //     // EDIT MODE
    //     // =====================================================
    //     if ($mode === 'edit') {

    //         $spkModel = Spk::findOrFail($spkId);

    //         $beforeData = $spkModel->data ?? [];

    //         if (!is_array($beforeData)) {
    //             $beforeData = [];
    //         }
    //     }

    //     // =====================================================
    //     // PPN
    //     // =====================================================
    //     $ppnEnabled = $request->boolean('ppn_enabled');

    //     $ppnRate = $request->input('ppn_rate', 11);

    //     if (!is_numeric($ppnRate)) {
    //         $ppnRate = 11;
    //     }

    //     $ppnRate = (float) $ppnRate;

    //     if ($ppnRate < 0) {
    //         $ppnRate = 0;
    //     }

    //     if (!$ppnEnabled) {
    //         $ppnRate = 0;
    //     }

    //     // =====================================================
    //     // NORMALISASI KATEGORI
    //     // =====================================================
    //     $kategoriCheck = trim(
    //         strtolower($kategori)
    //     );

    //     // =====================================================
    //     // OLAH ITEMS
    //     // =====================================================
    //     $finalItems = [];

    //     foreach ($items as $item) {

    //         // =================================================
    //         // DETAIL PO
    //         // =================================================
    //         if (empty($item['detail_id'])) {
    //             continue;
    //         }

    //         // =================================================
    //         // HITUNG QTY
    //         // =================================================
    //         $qty = 0;

    //         if (($item['satuan'] ?? '') === 'pcs') {

    //             $qty = (int) (
    //                 $item['pcs'] ?? 0
    //             );

    //         } elseif (($item['satuan'] ?? '') === 'set') {

    //             $qty = (int) (
    //                 $item['set'] ?? 0
    //             );
    //         }

    //         if ($qty <= 0) {
    //             continue;
    //         }

    //         // =================================================
    //         // DETAIL PO
    //         // =================================================
    //         $detailPo = DetailPo::find(
    //             $item['detail_id']
    //         );

    //         if (!$detailPo) {

    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'Detail PO tidak ditemukan',
    //             ], 422);
    //         }

    //         // =================================================
    //         // QTY PO
    //         // =================================================
    //         $qtyPo = (int) (
    //             $detailPo->detail['qty'] ?? 0
    //         );

    //         // =================================================
    //         // HITUNG QTY SPK LAIN
    //         // =================================================
    //         //
    //         // SPK yang sedang diedit TIDAK dihitung.
    //         //
    //         // Yang dihitung hanya:
    //         // - SPK lain
    //         // - kategori sama
    //         // - detail_po_id sama
    //         //
    //         // =================================================
    //         $qtySpkLain = 0;

    //         $spkLain = Spk::query()
    //             ->where(
    //                 'id',
    //                 '!=',
    //                 $spkId ?: 0
    //             )
    //             ->get();

    //         foreach ($spkLain as $otherSpk) {

    //             $otherData = $otherSpk->data ?? [];

    //             if (!is_array($otherData)) {
    //                 continue;
    //             }

    //             // ---------------------------------------------
    //             // KATEGORI
    //             // ---------------------------------------------
    //             $otherKategori = trim(
    //                 strtolower(
    //                     $otherData['kategori'] ?? ''
    //                 )
    //             );

    //             if (
    //                 $otherKategori !==
    //                 $kategoriCheck
    //             ) {
    //                 continue;
    //             }

    //             // ---------------------------------------------
    //             // ITEMS
    //             // ---------------------------------------------
    //             foreach (
    //                 $otherData['items'] ?? []
    //                 as $otherItem
    //             ) {

    //                 if (
    //                     (string) (
    //                         $otherItem['detail_po_id']
    //                         ?? ''
    //                     )
    //                     !==
    //                     (string) $detailPo->id
    //                 ) {
    //                     continue;
    //                 }

    //                 $otherQty = (int) (
    //                     $otherItem['qty'] ?? 0
    //                 );

    //                 $qtySpkLain += $otherQty;
    //             }
    //         }

    //         // =================================================
    //         // QTY LAMA SPK YANG SEDANG DIEDIT
    //         // =================================================
    //         $qtyLama = 0;

    //         if ($mode === 'edit') {

    //             foreach (
    //                 $beforeData['items'] ?? []
    //                 as $oldItem
    //             ) {

    //                 if (
    //                     (string) (
    //                         $oldItem['detail_po_id']
    //                         ?? ''
    //                     )
    //                     !==
    //                     (string) $detailPo->id
    //                 ) {
    //                     continue;
    //                 }

    //                 $qtyLama += (int) (
    //                     $oldItem['qty'] ?? 0
    //                 );
    //             }
    //         }

    //         // =================================================
    //         // VALIDASI QTY SEMENTARA DIMATIKAN
    //         // =================================================
    //         //
    //         // Untuk sementara qty SPK BOLEH melebihi Qty PO.
    //         //
    //         // Perhitungan berikut tetap dipertahankan:
    //         // - $qtyPo
    //         // - $qtySpkLain
    //         // - $qtyLama
    //         //
    //         // Tidak ada fungsi lain yang diubah.
    //         //
    //         // Validasi Qty dapat diaktifkan kembali nanti
    //         // dengan mengembalikan blok VALIDASI QTY lama.
    //         // =================================================

    //         // =================================================
    //         // IMAGE ITEM
    //         // =================================================
    //         $itemImages = [];

    //         foreach (
    //             $item['images'] ?? []
    //             as $img
    //         ) {

    //             if (
    //                 is_string($img) &&
    //                 str_starts_with(
    //                     $img,
    //                     'data:image'
    //                 )
    //             ) {

    //                 $itemImages[] =
    //                     $this->saveBase64Image(
    //                         $img,
    //                         'spk/items'
    //                     );

    //             } else {

    //                 $itemImages[] = $img;
    //             }
    //         }

    //         // =================================================
    //         // IMAGE CATATAN
    //         // =================================================
    //         $noteImages = [];

    //         foreach (
    //             $item['catatan']['images'] ?? []
    //             as $img
    //         ) {

    //             if (
    //                 is_string($img) &&
    //                 str_starts_with(
    //                     $img,
    //                     'data:image'
    //                 )
    //             ) {

    //                 $noteImages[] =
    //                     $this->saveBase64Image(
    //                         $img,
    //                         'spk/notes'
    //                     );

    //             } else {

    //                 $noteImages[] = $img;
    //             }
    //         }

    //         // =================================================
    //         // ITEM FINAL
    //         // =================================================
    //         $finalItems[] = [

    //             'detail_po_id' =>
    //                 $detailPo->id,

    //             'kode' =>
    //                 (string) (
    //                     $item['kode'] ?? ''
    //                 ),

    //             'nama' =>
    //                 (string) (
    //                     $item['nama'] ?? ''
    //                 ),

    //             'qty' =>
    //                 $qty,

    //             'satuan' =>
    //                 $item['satuan'] ?? '',

    //             'material' =>
    //                 (string) (
    //                     $item['material'] ?? ''
    //                 ),

    //             'p' =>
    //                 (string) (
    //                     $item['p'] ?? ''
    //                 ),

    //             'l' =>
    //                 (string) (
    //                     $item['l'] ?? ''
    //                 ),

    //             't' =>
    //                 (string) (
    //                     $item['t'] ?? ''
    //                 ),

    //             // =================================================
    //             // HARGA DASAR TANPA PPN
    //             // =================================================
    //             'harga' =>
    //                 (float) (
    //                     $item['harga'] ?? 0
    //                 ),

    //             // =================================================
    //             // TOTAL DASAR TANPA PPN
    //             // =================================================
    //             'total' =>
    //                 (float) (
    //                     $item['total'] ?? 0
    //                 ),

    //             // =================================================
    //             // IMAGES
    //             // =================================================
    //             'images' =>
    //                 $itemImages,

    //             // =================================================
    //             // CATATAN
    //             // =================================================
    //             'catatan' => [

    //                 'remark' =>
    //                     (string) (
    //                         $item['catatan']['remark']
    //                         ?? ''
    //                     ),

    //                 'images' =>
    //                     $noteImages,
    //             ],

    //             // =================================================
    //             // CUSTOM COLUMNS
    //             // =================================================
    //             'custom_columns' =>
    //                 $item['custom_columns']
    //                 ?? [],
    //         ];
    //     }

    //     // =====================================================
    //     // VALIDASI FINAL
    //     // =====================================================
    //     if (empty($finalItems)) {

    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Tidak ada item valid',
    //         ], 422);
    //     }

    //     // =====================================================
    //     // DATA FINAL
    //     // =====================================================
    //     $afterData = [

    //         'status' =>
    //             $request->input(
    //                 'status',
    //                 'draft'
    //             ),

    //         'kategori' =>
    //             $kategori,

    //         'no_spk' =>
    //             $request->input(
    //                 'no_spk'
    //             ),

    //         'no_po' =>
    //             $request->input(
    //                 'no_po'
    //             ),

    //         'sup' =>
    //             $request->input(
    //                 'nama'
    //             ),

    //         'tgl_terima' =>
    //             $request->input(
    //                 'tgl_terima'
    //             ),

    //         'tgl_selesai' =>
    //             $request->input(
    //                 'tgl_selesai'
    //             ),

    //         // =================================================
    //         // PPN
    //         // =================================================
    //         'ppn_enabled' =>
    //             $ppnEnabled,

    //         'ppn_rate' =>
    //             $ppnRate,

    //         // =================================================
    //         // ITEMS
    //         // =================================================
    //         'items' =>
    //             $finalItems,

    //         // =================================================
    //         // PAYMENTS
    //         // =================================================
    //         'payments' =>
    //             $request->input(
    //                 'payments',
    //                 []
    //             ),

    //         // =================================================
    //         // CHECKED TYPES
    //         // =================================================
    //         'checked_types' =>
    //             $request->input(
    //                 'checked_types',
    //                 []
    //             ),

    //         // =================================================
    //         // CUSTOM HEADERS
    //         // =================================================
    //         'custom_headers' =>
    //             $request->input(
    //                 'custom_headers',
    //                 []
    //             ),
    //     ];

    //     // =====================================================
    //     // CREATE
    //     // =====================================================
    //     if ($mode === 'create') {

    //         $spk = Spk::create([
    //             'po_id' =>
    //                 $poId,

    //             'data' =>
    //                 $afterData,

    //             'created_by' =>
    //                 auth()->id(),
    //         ]);

    //         // =================================================
    //         // TIMELINE CREATE
    //         // =================================================
    //         SpkTimeline::create([
    //             'spk_id' =>
    //                 $spk->id,

    //             'data' => [

    //                 'type' =>
    //                     'create',

    //                 'user' =>
    //                     auth()->user()->name,

    //                 'time' =>
    //                     now(),

    //                 'after' =>
    //                     $afterData,
    //             ],
    //         ]);

    //     } else {

    //         // =================================================
    //         // UPDATE
    //         // =================================================

    //         $changes =
    //             $this->diffRecursive(
    //                 $beforeData,
    //                 $afterData
    //             );

    //         /*
    //         |--------------------------------------------------------------------------
    //         | JANGAN menggunakan updated_by
    //         |
    //         | Karena tabel spk Anda tidak mempunyai kolom updated_by.
    //         |--------------------------------------------------------------------------
    //         */

    //         $spkModel->update([
    //             'data' =>
    //                 $afterData,
    //         ]);

    //         // =================================================
    //         // TIMELINE UPDATE
    //         // =================================================
    //         SpkTimeline::create([
    //             'spk_id' =>
    //                 $spkModel->id,

    //             'data' => [

    //                 'type' =>
    //                     'update',

    //                 'user' =>
    //                     auth()->user()->name,

    //                 'time' =>
    //                     now(),

    //                 'before' =>
    //                     $beforeData,

    //                 'after' =>
    //                     $afterData,

    //                 'changes' =>
    //                     $changes,
    //             ],
    //         ]);

    //         $spk = $spkModel;
    //     }

    //     // =====================================================
    //     // DATA TERSIMPAN
    //     // =====================================================
    //     $savedData =
    //         $spk->data ?? [];

    //     // =====================================================
    //     // RESPONSE
    //     // =====================================================
    //     return response()->json([

    //         'success' =>
    //             true,

    //         'message' =>
    //             $mode === 'edit'
    //             ? 'SPK berhasil diperbarui'
    //             : 'SPK berhasil dibuat',

    //         'spk_id' =>
    //             $spk->id,

    //         'no_spk' =>
    //             $savedData['no_spk']
    //             ?? $request->input(
    //                 'no_spk'
    //             ),

    //         // =================================================
    //         // PPN DEBUG
    //         // =================================================
    //         'ppn_debug' => [

    //             'request_enabled' =>
    //                 $request->input(
    //                     'ppn_enabled'
    //                 ),

    //             'request_rate' =>
    //                 $request->input(
    //                     'ppn_rate'
    //                 ),

    //             'saved_enabled' =>
    //                 $savedData[
    //                     'ppn_enabled'
    //                 ] ?? null,

    //             'saved_rate' =>
    //                 $savedData[
    //                     'ppn_rate'
    //                 ] ?? null,
    //         ],
    //     ]);
    // }
//      public function save(Request $request, $poId)
// {
//     $kategori = $request->input('spk_type');
//     $items = $request->input('items', []);
//     $spkId = $request->input('spk_id');

    //     // =====================================================
//     // VALIDASI DASAR
//     // =====================================================
//     if (!$kategori || empty($items)) {

    //         return response()->json([
//             'success' => false,
//             'message' => 'Data tidak lengkap',
//         ], 422);
//     }

    //     // =====================================================
//     // MODE
//     // =====================================================
//     $mode = $spkId ? 'edit' : 'create';

    //     $beforeData = [];
//     $spkModel = null;

    //     // =====================================================
//     // EDIT MODE
//     // =====================================================
//     if ($mode === 'edit') {

    //         $spkModel = Spk::findOrFail($spkId);

    //         $beforeData = $spkModel->data ?? [];

    //         if (!is_array($beforeData)) {
//             $beforeData = [];
//         }
//     }

    //     // =====================================================
//     // PPN
//     // =====================================================
//     $ppnEnabled =
//         $request->boolean('ppn_enabled');

    //     $ppnRate =
//         $request->input(
//             'ppn_rate',
//             11
//         );

    //     if (!is_numeric($ppnRate)) {

    //         $ppnRate = 11;
//     }

    //     $ppnRate =
//         (float) $ppnRate;

    //     if ($ppnRate < 0) {

    //         $ppnRate = 0;
//     }

    //     if (!$ppnEnabled) {

    //         $ppnRate = 0;
//     }

    //     // =====================================================
//     // NORMALISASI KATEGORI
//     // =====================================================
//     $kategoriCheck = trim(
//         strtolower($kategori)
//     );

    //     // =====================================================
//     // OLAH ITEMS
//     // =====================================================
//     $finalItems = [];

    //     foreach ($items as $item) {

    //         // =================================================
//         // DETAIL PO
//         // =================================================
//         if (empty($item['detail_id'])) {

    //             continue;
//         }

    //         // =================================================
//         // HITUNG QTY
//         // =================================================
//         //
//         // PCS -> field pcs
//         // KG  -> field pcs
//         // SET -> field set
//         //
//         // Contoh:
//         // 2     -> 2
//         // 2,5   -> 2.5
//         // 56,5  -> 56.5
//         //
//         $satuanItem = strtolower(
//             trim(
//                 (string) (
//                     $item['satuan'] ?? 'pcs'
//                 )
//             )
//         );

    //         $qtyRaw = 0;

    //         if ($satuanItem === 'set') {

    //             $qtyRaw =
//                 $item['set'] ?? 0;

    //         } else {

    //             /*
//              * PCS
//              * KG
//              * Custom
//              *
//              * menggunakan quantity utama
//              */
//             $qtyRaw =
//                 $item['pcs'] ?? 0;
//         }

    //         // =================================================
//         // NORMALISASI ANGKA
//         // =================================================
//         if (is_string($qtyRaw)) {

    //             $qtyRaw =
//                 trim($qtyRaw);

    //             $qtyRaw =
//                 str_replace(
//                     ' ',
//                     '',
//                     $qtyRaw
//                 );

    //             /*
//              * 1.250,5
//              * menjadi 1250.5
//              */
//             if (
//                 str_contains(
//                     $qtyRaw,
//                     '.'
//                 ) &&
//                 str_contains(
//                     $qtyRaw,
//                     ','
//                 )
//             ) {

    //                 if (
//                     strrpos(
//                         $qtyRaw,
//                         ','
//                     ) >
//                     strrpos(
//                         $qtyRaw,
//                         '.'
//                     )
//                 ) {

    //                     $qtyRaw =
//                         str_replace(
//                             '.',
//                             '',
//                             $qtyRaw
//                         );

    //                     $qtyRaw =
//                         str_replace(
//                             ',',
//                             '.',
//                             $qtyRaw
//                         );

    //                 } else {

    //                     /*
//                      * 1,250.5
//                      * menjadi 1250.5
//                      */
//                     $qtyRaw =
//                         str_replace(
//                             ',',
//                             '',
//                             $qtyRaw
//                         );
//                 }

    //             /*
//              * 56,5
//              * menjadi 56.5
//              */
//             } elseif (
//                 str_contains(
//                     $qtyRaw,
//                     ','
//                 )
//             ) {

    //                 $qtyRaw =
//                     str_replace(
//                         ',',
//                         '.',
//                         $qtyRaw
//                     );

    //             /*
//              * 1.250.000
//              * menjadi 1250000
//              */
//             } elseif (
//                 substr_count(
//                     $qtyRaw,
//                     '.'
//                 ) > 1
//             ) {

    //                 $qtyRaw =
//                     str_replace(
//                         '.',
//                         '',
//                         $qtyRaw
//                     );
//             }
//         }

    //         $qty =
//             is_numeric($qtyRaw)
//                 ? (float) $qtyRaw
//                 : 0;

    //         if ($qty <= 0) {

    //             continue;
//         }

    //         // =================================================
//         // DETAIL PO
//         // =================================================
//         $detailPo =
//             DetailPo::find(
//                 $item['detail_id']
//             );

    //         if (!$detailPo) {

    //             return response()->json([
//                 'success' => false,
//                 'message' =>
//                     'Detail PO tidak ditemukan',
//             ], 422);
//         }

    //         // =================================================
//         // QTY PO
//         // =================================================
//         $qtyPo = (int) (
//             $detailPo->detail['qty'] ?? 0
//         );

    //         // =================================================
//         // HITUNG QTY SPK LAIN
//         // =================================================
//         //
//         // SPK yang sedang diedit TIDAK dihitung.
//         //
//         // Yang dihitung hanya:
//         // - SPK lain
//         // - kategori sama
//         // - detail_po_id sama
//         //
//         // =================================================
//         $qtySpkLain = 0;

    //         $spkLain = Spk::query()
//             ->where(
//                 'id',
//                 '!=',
//                 $spkId ?: 0
//             )
//             ->get();

    //         foreach ($spkLain as $otherSpk) {

    //             $otherData =
//                 $otherSpk->data ?? [];

    //             if (!is_array($otherData)) {

    //                 continue;
//             }

    //             // ---------------------------------------------
//             // KATEGORI
//             // ---------------------------------------------
//             $otherKategori =
//                 trim(
//                     strtolower(
//                         $otherData['kategori']
//                         ?? ''
//                     )
//                 );

    //             if (
//                 $otherKategori !==
//                 $kategoriCheck
//             ) {

    //                 continue;
//             }

    //             // ---------------------------------------------
//             // ITEMS
//             // ---------------------------------------------
//             foreach (
//                 $otherData['items'] ?? []
//                 as $otherItem
//             ) {

    //                 if (
//                     (string) (
//                         $otherItem['detail_po_id']
//                         ?? ''
//                     )
//                     !==
//                     (string) $detailPo->id
//                 ) {

    //                     continue;
//                 }

    //                 $otherQty =
//                     (int) (
//                         $otherItem['qty']
//                         ?? 0
//                     );

    //                 $qtySpkLain +=
//                     $otherQty;
//             }
//         }

    //         // =================================================
//         // QTY LAMA SPK YANG SEDANG DIEDIT
//         // =================================================
//         $qtyLama = 0;

    //         if ($mode === 'edit') {

    //             foreach (
//                 $beforeData['items'] ?? []
//                 as $oldItem
//             ) {

    //                 if (
//                     (string) (
//                         $oldItem['detail_po_id']
//                         ?? ''
//                     )
//                     !==
//                     (string) $detailPo->id
//                 ) {

    //                     continue;
//                 }

    //                 $qtyLama +=
//                     (int) (
//                         $oldItem['qty']
//                         ?? 0
//                     );
//             }
//         }

    //         // =================================================
//         // VALIDASI QTY SEMENTARA DIMATIKAN
//         // =================================================
//         //
//         // Untuk sementara qty SPK BOLEH
//         // melebihi Qty PO.
//         //
//         // Perhitungan:
//         // - $qtyPo
//         // - $qtySpkLain
//         // - $qtyLama
//         //
//         // tetap dipertahankan.
//         //
//         // =================================================

    //         /*
//         $sisaQty =
//             $qtyPo -
//             $qtySpkLain;

    //         if ($mode === 'edit') {

    //             $sisaQty += $qtyLama;
//         }

    //         if ($qty > $sisaQty) {

    //             return response()->json([
//                 'success' => false,

    //                 'message' =>
//                     'Qty SPK melebihi Qty PO ' .
//                     '(Sisa: ' .
//                     max(0, $sisaQty) .
//                     ')',

    //                 'debug' => [
//                     'mode' =>
//                         $mode,

    //                     'spk_id' =>
//                         $spkId,

    //                     'detail_po_id' =>
//                         $detailPo->id,

    //                     'qty_po' =>
//                         $qtyPo,

    //                     'qty_spk_lain' =>
//                         $qtySpkLain,

    //                     'qty_lama' =>
//                         $qtyLama,

    //                     'qty_request' =>
//                         $qty,

    //                     'sisa_qty' =>
//                         $sisaQty,
//                 ],
//             ], 422);
//         }
//         */

    //         // =================================================
//         // IMAGE ITEM
//         // =================================================
//         $itemImages = [];

    //         foreach (
//             $item['images'] ?? []
//             as $img
//         ) {

    //             if (
//                 is_string($img) &&
//                 str_starts_with(
//                     $img,
//                     'data:image'
//                 )
//             ) {

    //                 $itemImages[] =
//                     $this->saveBase64Image(
//                         $img,
//                         'spk/items'
//                     );

    //             } else {

    //                 $itemImages[] =
//                     $img;
//             }
//         }

    //         // =================================================
//         // IMAGE CATATAN
//         // =================================================
//         $noteImages = [];

    //         foreach (
//             $item['catatan']['images'] ?? []
//             as $img
//         ) {

    //             if (
//                 is_string($img) &&
//                 str_starts_with(
//                     $img,
//                     'data:image'
//                 )
//             ) {

    //                 $noteImages[] =
//                     $this->saveBase64Image(
//                         $img,
//                         'spk/notes'
//                     );

    //             } else {

    //                 $noteImages[] =
//                     $img;
//             }
//         }

    //         // =================================================
//         // ITEM FINAL
//         // =================================================
//         $finalItems[] = [

    //             'detail_po_id' =>
//                 $detailPo->id,

    //             'kode' =>
//                 (string) (
//                     $item['kode'] ?? ''
//                 ),

    //             'nama' =>
//                 (string) (
//                     $item['nama'] ?? ''
//                 ),

    //             'qty' =>
//                 $qty,

    //             'satuan' =>
//                 $item['satuan'] ?? '',

    //             'material' =>
//                 (string) (
//                     $item['material'] ?? ''
//                 ),

    //             'p' =>
//                 (string) (
//                     $item['p'] ?? ''
//                 ),

    //             'l' =>
//                 (string) (
//                     $item['l'] ?? ''
//                 ),

    //             't' =>
//                 (string) (
//                     $item['t'] ?? ''
//                 ),

    //             // =================================================
//             // HARGA DASAR TANPA PPN
//             // =================================================
//             'harga' =>
//                 (float) (
//                     $item['harga'] ?? 0
//                 ),

    //             // =================================================
//             // TOTAL DASAR TANPA PPN
//             // =================================================
//             'total' =>
//                 (float) (
//                     $item['total'] ?? 0
//                 ),

    //             // =================================================
//             // IMAGES
//             // =================================================
//             'images' =>
//                 $itemImages,

    //             // =================================================
//             // CATATAN
//             // =================================================
//             'catatan' => [

    //                 'remark' =>
//                     (string) (
//                         $item['catatan']['remark']
//                         ?? ''
//                     ),

    //                 'images' =>
//                     $noteImages,
//             ],

    //             // =================================================
//             // CUSTOM COLUMNS
//             // =================================================
//             'custom_columns' =>
//                 $item['custom_columns']
//                 ?? [],
//         ];
//     }

    //     // =====================================================
//     // VALIDASI FINAL
//     // =====================================================
//     if (empty($finalItems)) {

    //         return response()->json([
//             'success' => false,
//             'message' =>
//                 'Tidak ada item valid',
//         ], 422);
//     }

    //     // =====================================================
//     // DATA FINAL
//     // =====================================================
//     $afterData = [

    //         'status' =>
//             $request->input(
//                 'status',
//                 'draft'
//             ),

    //         'kategori' =>
//             $kategori,

    //         'no_spk' =>
//             $request->input(
//                 'no_spk'
//             ),

    //         'no_po' =>
//             $request->input(
//                 'no_po'
//             ),

    //         'sup' =>
//             $request->input(
//                 'nama'
//             ),

    //         'tgl_terima' =>
//             $request->input(
//                 'tgl_terima'
//             ),

    //         'tgl_selesai' =>
//             $request->input(
//                 'tgl_selesai'
//             ),

    //         // =================================================
//         // PPN
//         // =================================================
//         'ppn_enabled' =>
//             $ppnEnabled,

    //         'ppn_rate' =>
//             $ppnRate,

    //         // =================================================
//         // ITEMS
//         // =================================================
//         'items' =>
//             $finalItems,

    //         // =================================================
//         // PAYMENTS
//         // =================================================
//         'payments' =>
//             $request->input(
//                 'payments',
//                 []
//             ),

    //         // =================================================
//         // CHECKED TYPES
//         // =================================================
//         'checked_types' =>
//             $request->input(
//                 'checked_types',
//                 []
//             ),

    //         // =================================================
//         // CUSTOM HEADERS
//         // =================================================
//         'custom_headers' =>
//             $request->input(
//                 'custom_headers',
//                 []
//             ),
//     ];

    //     // =====================================================
//     // CREATE
//     // =====================================================
//     if ($mode === 'create') {

    //         $spk = Spk::create([

    //             'po_id' =>
//                 $poId,

    //             'data' =>
//                 $afterData,
//   'status' => 'draft',

    //             'created_by' =>
//                 auth()->id(),
//         ]);

    //         // =================================================
//         // TIMELINE CREATE
//         // =================================================
//         SpkTimeline::create([

    //             'spk_id' =>
//                 $spk->id,

    //             'data' => [

    //                 'type' =>
//                     'create',

    //                 'user' =>
//                     auth()->user()->name,

    //                 'time' =>
//                     now(),

    //                 'after' =>
//                     $afterData,
//             ],
//         ]);

    //     } else {

    //         // =================================================
//         // UPDATE
//         // =================================================
//         $changes =
//             $this->diffRecursive(
//                 $beforeData,
//                 $afterData
//             );

    //         /*
//         |--------------------------------------------------------------------------
//         | JANGAN menggunakan updated_by
//         |
//         | Karena tabel spk tidak memiliki kolom updated_by.
//         |--------------------------------------------------------------------------
//         */

    //         $spkModel->update([

    //             'data' =>
//                 $afterData,
//         ]);

    //         // =================================================
//         // TIMELINE UPDATE
//         // =================================================
//         SpkTimeline::create([

    //             'spk_id' =>
//                 $spkModel->id,

    //             'data' => [

    //                 'type' =>
//                     'update',

    //                 'user' =>
//                     auth()->user()->name,

    //                 'time' =>
//                     now(),

    //                 'before' =>
//                     $beforeData,

    //                 'after' =>
//                     $afterData,

    //                 'changes' =>
//                     $changes,
//             ],
//         ]);

    //         $spk =
//             $spkModel;
//     }

    //     // =====================================================
//     // DATA TERSIMPAN
//     // =====================================================
//     $savedData =
//         $spk->data ?? [];

    //     // =====================================================
//     // RESPONSE
//     // =====================================================
//     return response()->json([

    //         'success' =>
//             true,

    //         'message' =>
//             $mode === 'edit'
//                 ? 'SPK berhasil diperbarui'
//                 : 'SPK berhasil dibuat',

    //         'spk_id' =>
//             $spk->id,

    //         'no_spk' =>
//             $savedData['no_spk']
//             ?? $request->input(
//                 'no_spk'
//             ),

    //         // =================================================
//         // PPN DEBUG
//         // =================================================
//         'ppn_debug' => [

    //             'request_enabled' =>
//                 $request->input(
//                     'ppn_enabled'
//                 ),

    //             'request_rate' =>
//                 $request->input(
//                     'ppn_rate'
//                 ),

    //             'saved_enabled' =>
//                 $savedData[
//                     'ppn_enabled'
//                 ] ?? null,

    //             'saved_rate' =>
//                 $savedData[
//                     'ppn_rate'
//                 ] ?? null,
//         ],
//     ]);
// }
    public function save(Request $request, $poId)
    {
        $kategori = $request->input('spk_type');
        $items = $request->input('items', []);
        $spkId = $request->input('spk_id');

        // =====================================================
        // VALIDASI DASAR
        // =====================================================
        if (!$kategori || empty($items)) {

            return response()->json([
                'success' => false,
                'message' => 'Data tidak lengkap',
            ], 422);
        }

        // =====================================================
        // MODE
        // =====================================================
        $mode = $spkId ? 'edit' : 'create';

        $beforeData = [];
        $spkModel = null;

        // =====================================================
        // EDIT MODE
        // =====================================================
        if ($mode === 'edit') {

            $spkModel = Spk::findOrFail($spkId);

            $beforeData = $spkModel->data ?? [];

            if (!is_array($beforeData)) {
                $beforeData = [];
            }
        }

        // =====================================================
        // PPN
        // =====================================================
        $ppnEnabled =
            $request->boolean('ppn_enabled');

        $ppnRate =
            $request->input(
                'ppn_rate',
                11
            );

        if (!is_numeric($ppnRate)) {

            $ppnRate = 11;
        }

        $ppnRate =
            (float) $ppnRate;

        if ($ppnRate < 0) {

            $ppnRate = 0;
        }

        if (!$ppnEnabled) {

            $ppnRate = 0;
        }

        // =====================================================
        // NORMALISASI KATEGORI
        // =====================================================
        $kategoriCheck = trim(
            strtolower($kategori)
        );

        // =====================================================
        // OLAH ITEMS
        // =====================================================
        $finalItems = [];

        foreach ($items as $item) {

            // =================================================
            // DETAIL PO
            // =================================================
            if (empty($item['detail_id'])) {

                continue;
            }

            // =================================================
            // HITUNG QTY
            // =================================================
            //
            // PCS -> field pcs
            // KG  -> field pcs
            // SET -> field set
            //
            // Contoh:
            // 2     -> 2
            // 2,5   -> 2.5
            // 56,5  -> 56.5
            //
            $satuanItem = strtolower(
                trim(
                    (string) (
                        $item['satuan'] ?? 'pcs'
                    )
                )
            );

            $qtyRaw = 0;

            if ($satuanItem === 'set') {

                $qtyRaw =
                    $item['set'] ?? 0;

            } else {

                /*
                 * PCS
                 * KG
                 * Custom
                 *
                 * menggunakan quantity utama
                 */
                $qtyRaw =
                    $item['pcs'] ?? 0;
            }

            // =================================================
            // NORMALISASI ANGKA
            // =================================================
            if (is_string($qtyRaw)) {

                $qtyRaw =
                    trim($qtyRaw);

                $qtyRaw =
                    str_replace(
                        ' ',
                        '',
                        $qtyRaw
                    );

                /*
                 * 1.250,5
                 * menjadi 1250.5
                 */
                if (
                    str_contains(
                        $qtyRaw,
                        '.'
                    ) &&
                    str_contains(
                        $qtyRaw,
                        ','
                    )
                ) {

                    if (
                        strrpos(
                            $qtyRaw,
                            ','
                        ) >
                        strrpos(
                            $qtyRaw,
                            '.'
                        )
                    ) {

                        $qtyRaw =
                            str_replace(
                                '.',
                                '',
                                $qtyRaw
                            );

                        $qtyRaw =
                            str_replace(
                                ',',
                                '.',
                                $qtyRaw
                            );

                    } else {

                        /*
                         * 1,250.5
                         * menjadi 1250.5
                         */
                        $qtyRaw =
                            str_replace(
                                ',',
                                '',
                                $qtyRaw
                            );
                    }

                    /*
                     * 56,5
                     * menjadi 56.5
                     */
                } elseif (
                    str_contains(
                        $qtyRaw,
                        ','
                    )
                ) {

                    $qtyRaw =
                        str_replace(
                            ',',
                            '.',
                            $qtyRaw
                        );

                    /*
                     * 1.250.000
                     * menjadi 1250000
                     */
                } elseif (
                    substr_count(
                        $qtyRaw,
                        '.'
                    ) > 1
                ) {

                    $qtyRaw =
                        str_replace(
                            '.',
                            '',
                            $qtyRaw
                        );
                }
            }

            $qty =
                is_numeric($qtyRaw)
                ? (float) $qtyRaw
                : 0;

            if ($qty <= 0) {

                continue;
            }

            // =================================================
            // DETAIL PO
            // =================================================
            $detailPo =
                DetailPo::find(
                    $item['detail_id']
                );

            if (!$detailPo) {

                return response()->json([
                    'success' => false,
                    'message' =>
                        'Detail PO tidak ditemukan',
                ], 422);
            }

            // =================================================
            // QTY PO
            // =================================================
            $qtyPo = (int) (
                $detailPo->detail['qty'] ?? 0
            );

            // =================================================
            // HITUNG QTY SPK LAIN
            // =================================================
            //
            // SPK yang sedang diedit TIDAK dihitung.
            //
            // Yang dihitung hanya:
            // - SPK lain
            // - kategori sama
            // - detail_po_id sama
            //
            // =================================================
            $qtySpkLain = 0;

            $spkLain = Spk::query()
                ->where(
                    'id',
                    '!=',
                    $spkId ?: 0
                )
                ->get();

            foreach ($spkLain as $otherSpk) {

                $otherData =
                    $otherSpk->data ?? [];

                if (!is_array($otherData)) {

                    continue;
                }

                // ---------------------------------------------
                // KATEGORI
                // ---------------------------------------------
                $otherKategori =
                    trim(
                        strtolower(
                            $otherData['kategori']
                            ?? ''
                        )
                    );

                if (
                    $otherKategori !==
                    $kategoriCheck
                ) {

                    continue;
                }

                // ---------------------------------------------
                // ITEMS
                // ---------------------------------------------
                foreach (
                    $otherData['items'] ?? []
                    as $otherItem
                ) {

                    if (
                        (string) (
                            $otherItem['detail_po_id']
                            ?? ''
                        )
                        !==
                        (string) $detailPo->id
                    ) {

                        continue;
                    }

                    $otherQty =
                        (int) (
                            $otherItem['qty']
                            ?? 0
                        );

                    $qtySpkLain +=
                        $otherQty;
                }
            }

            // =================================================
            // QTY LAMA SPK YANG SEDANG DIEDIT
            // =================================================
            $qtyLama = 0;

            if ($mode === 'edit') {

                foreach (
                    $beforeData['items'] ?? []
                    as $oldItem
                ) {

                    if (
                        (string) (
                            $oldItem['detail_po_id']
                            ?? ''
                        )
                        !==
                        (string) $detailPo->id
                    ) {

                        continue;
                    }

                    $qtyLama +=
                        (int) (
                            $oldItem['qty']
                            ?? 0
                        );
                }
            }

            // =================================================
            // VALIDASI QTY SEMENTARA DIMATIKAN
            // =================================================
            //
            // Untuk sementara qty SPK BOLEH
            // melebihi Qty PO.
            //
            // Perhitungan:
            // - $qtyPo
            // - $qtySpkLain
            // - $qtyLama
            //
            // tetap dipertahankan.
            //
            // =================================================

            /*
            $sisaQty =
                $qtyPo -
                $qtySpkLain;

            if ($mode === 'edit') {

                $sisaQty += $qtyLama;
            }

            if ($qty > $sisaQty) {

                return response()->json([
                    'success' => false,

                    'message' =>
                        'Qty SPK melebihi Qty PO ' .
                        '(Sisa: ' .
                        max(0, $sisaQty) .
                        ')',

                    'debug' => [
                        'mode' =>
                            $mode,

                        'spk_id' =>
                            $spkId,

                        'detail_po_id' =>
                            $detailPo->id,

                        'qty_po' =>
                            $qtyPo,

                        'qty_spk_lain' =>
                            $qtySpkLain,

                        'qty_lama' =>
                            $qtyLama,

                        'qty_request' =>
                            $qty,

                        'sisa_qty' =>
                            $sisaQty,
                    ],
                ], 422);
            }
            */

            // =================================================
            // IMAGE ITEM
            // =================================================
            $itemImages = [];

            foreach (
                $item['images'] ?? []
                as $img
            ) {

                if (
                    is_string($img) &&
                    str_starts_with(
                        $img,
                        'data:image'
                    )
                ) {

                    $itemImages[] =
                        $this->saveBase64Image(
                            $img,
                            'spk/items'
                        );

                } else {

                    $itemImages[] =
                        $img;
                }
            }

            // =================================================
            // IMAGE CATATAN
            // =================================================
            $noteImages = [];

            foreach (
                $item['catatan']['images'] ?? []
                as $img
            ) {

                if (
                    is_string($img) &&
                    str_starts_with(
                        $img,
                        'data:image'
                    )
                ) {

                    $noteImages[] =
                        $this->saveBase64Image(
                            $img,
                            'spk/notes'
                        );

                } else {

                    $noteImages[] =
                        $img;
                }
            }

            // =================================================
            // ITEM FINAL
            // =================================================
            $finalItems[] = [

                'detail_po_id' =>
                    $detailPo->id,

                'kode' =>
                    (string) (
                        $item['kode'] ?? ''
                    ),

                'nama' =>
                    (string) (
                        $item['nama'] ?? ''
                    ),

                'qty' =>
                    $qty,

                'satuan' =>
                    $item['satuan'] ?? '',

                'material' =>
                    (string) (
                        $item['material'] ?? ''
                    ),

                'p' =>
                    (string) (
                        $item['p'] ?? ''
                    ),

                'l' =>
                    (string) (
                        $item['l'] ?? ''
                    ),

                't' =>
                    (string) (
                        $item['t'] ?? ''
                    ),

                // =================================================
                // HARGA DASAR TANPA PPN
                // =================================================
                'harga' =>
                    (float) (
                        $item['harga'] ?? 0
                    ),

                // =================================================
                // TOTAL DASAR TANPA PPN
                // =================================================
                'total' =>
                    (float) (
                        $item['total'] ?? 0
                    ),

                // =================================================
                // IMAGES
                // =================================================
                'images' =>
                    $itemImages,

                // =================================================
                // CATATAN
                // =================================================
                'catatan' => [

                    'remark' =>
                        (string) (
                            $item['catatan']['remark']
                            ?? ''
                        ),

                    'images' =>
                        $noteImages,
                ],

                // =================================================
                // CUSTOM COLUMNS
                // =================================================
                'custom_columns' =>
                    $item['custom_columns']
                    ?? [],
            ];
        }

        // =====================================================
        // VALIDASI FINAL
        // =====================================================
        if (empty($finalItems)) {

            return response()->json([
                'success' => false,
                'message' =>
                    'Tidak ada item valid',
            ], 422);
        }

        // =====================================================
        // DATA FINAL
        // =====================================================
        $afterData = [

            'status' =>
                $request->input(
                    'status',
                    'draft'
                ),

            'kategori' =>
                $kategori,

            'no_spk' =>
                $request->input(
                    'no_spk'
                ),

            'no_po' =>
                $request->input(
                    'no_po'
                ),

            'sup' =>
                $request->input(
                    'nama'
                ),
            'sup_id' =>
                $request->input(
                    'supplier_id'
                ),
            'tgl_terima' =>
                $request->input(
                    'tgl_terima'
                ),

            'tgl_selesai' =>
                $request->input(
                    'tgl_selesai'
                ),

            // =================================================
            // PPN
            // =================================================
            'ppn_enabled' =>
                $ppnEnabled,

            'ppn_rate' =>
                $ppnRate,

            // =================================================
            // ITEMS
            // =================================================
            'items' =>
                $finalItems,

            // =================================================
            // PAYMENTS
            // =================================================
            'payments' =>
                $request->input(
                    'payments',
                    []
                ),

            // =================================================
            // CHECKED TYPES
            // =================================================
            'checked_types' =>
                $request->input(
                    'checked_types',
                    []
                ),

            // =================================================
            // CUSTOM HEADERS
            // =================================================
            'custom_headers' =>
                $request->input(
                    'custom_headers',
                    []
                ),
        ];

        // =====================================================
        // CREATE
        // =====================================================
        if ($mode === 'create') {

            $spk = Spk::create([

                'po_id' =>
                    $poId,

                'data' =>
                    $afterData,
                'status' => 'draft',
                'created_by' =>
                    auth()->id(),
            ]);

            // =================================================
            // TIMELINE CREATE
            // =================================================
            SpkTimeline::create([

                'spk_id' =>
                    $spk->id,

                'data' => [

                    'type' =>
                        'create',

                    'user' =>
                        auth()->user()->name,

                    'time' =>
                        now(),

                    'after' =>
                        $afterData,
                ],
            ]);

        } else {

            // =================================================
            // UPDATE
            // =================================================
            $financeRows = collect($beforeData['payments'] ?? [])->filter(fn($r) => !empty($r['finance_parent']));
            if ($financeRows->isNotEmpty()) {
                $protectedIds = $financeRows->pluck('finance_parent')->merge($financeRows->pluck('payment_id'))->all();
                $afterData['payments'] = array_values(array_filter($afterData['payments'] ?? [], fn($r) => !in_array($r['payment_id'] ?? null, $protectedIds, true)));
                foreach ($beforeData['payments'] as $r) {
                    if (in_array($r['payment_id'] ?? null, $protectedIds, true))
                        $afterData['payments'][] = $r;
                }
            }
            $changes =
                $this->diffRecursive(
                    $beforeData,
                    $afterData
                );

            /*
            |--------------------------------------------------------------------------
            | JANGAN menggunakan updated_by
            |
            | Karena tabel spk tidak memiliki kolom updated_by.
            |--------------------------------------------------------------------------
            */

            $spkModel->update([

                'data' =>
                    $afterData,
            ]);

            // =================================================
            // TIMELINE UPDATE
            // =================================================
            SpkTimeline::create([

                'spk_id' =>
                    $spkModel->id,

                'data' => [

                    'type' =>
                        'update',

                    'user' =>
                        auth()->user()->name,

                    'time' =>
                        now(),

                    'before' =>
                        $beforeData,

                    'after' =>
                        $afterData,

                    'changes' =>
                        $changes,
                ],
            ]);

            $spk =
                $spkModel;
        }

        // =====================================================
        // DATA TERSIMPAN
        // =====================================================
        $savedData =
            $spk->data ?? [];

        // =====================================================
        // RESPONSE
        // =====================================================
        return response()->json([

            'success' =>
                true,

            'message' =>
                $mode === 'edit'
                ? 'SPK berhasil diperbarui'
                : 'SPK berhasil dibuat',

            'spk_id' =>
                $spk->id,

            'no_spk' =>
                $savedData['no_spk']
                ?? $request->input(
                    'no_spk'
                ),

            // =================================================
            // PPN DEBUG
            // =================================================
            'ppn_debug' => [

                'request_enabled' =>
                    $request->input(
                        'ppn_enabled'
                    ),

                'request_rate' =>
                    $request->input(
                        'ppn_rate'
                    ),

                'saved_enabled' =>
                    $savedData[
                        'ppn_enabled'
                    ] ?? null,

                'saved_rate' =>
                    $savedData[
                        'ppn_rate'
                    ] ?? null,
            ],
        ]);
    }
    public function timeline($id)
    {
        $timelines = SpkTimeline::where('spk_id', $id)
            ->latest()
            ->get();
        return response()->json($timelines);
    }
    // helper
    private function diffRecursive($before, $after, $path = '')
    {
        $changes = [];
        foreach ($after as $key => $value) {
            $currentPath = $path ? "$path.$key" : $key;
            if (!array_key_exists($key, $before)) {
                $changes[$currentPath] = [
                    'before' => null,
                    'after' => $value,
                ];
                continue;
            }
            if (is_array($value) && is_array($before[$key])) {
                $nested = $this->diffRecursive($before[$key], $value, $currentPath);
                $changes = array_merge($changes, $nested);
            } elseif ($before[$key] != $value) {
                $changes[$currentPath] = [
                    'before' => $before[$key],
                    'after' => $value,
                ];
            }
        }
        return $changes;
    }
    // export to excel
    public function export($spkId)
    {
        //      dd([
        //     'STEP' => 'EXPORT MASUK',
        //     'SPK_ID' => $spkId,
        //     'PHP' => PHP_VERSION,
        //     'BASE_PATH' => base_path(),
        //     'STORAGE_PATH' => storage_path(),
        //     'TEMPLATE' => storage_path('app/templates/SPK-TEMPLATE.xlsx'),
        //     'TEMPLATE_EXISTS' => file_exists(
        //         storage_path('app/templates/SPK-TEMPLATE.xlsx')
        //     ),
        // ]);
        return ExportSpks::export($spkId);
    }

    public function getTotalSpkQtyByDetailPoAndKategori(
        int $detailPoId,
        string $kategori,
        ?int $excludeSpkId = null
    ) {
        return Spk::where('data->kategori', $kategori)
            ->when($excludeSpkId, function ($q) use ($excludeSpkId) {
                $q->where('id', '!=', $excludeSpkId);
            })
            ->get()
            ->sum(function ($spk) use ($detailPoId) {
                return collect($spk->data['items'] ?? [])
                    ->where('detail_po_id', $detailPoId)
                    ->sum(fn($i) => (int) ($i['qty'] ?? 0));
            });
    }
    // ItemController.php
    public function search(Request $request)
    {
        $q = trim((string) $request->q);

        if ($q === '') {
            return [];
        }

        $search = mb_strtolower($q, 'UTF-8');

        return DetailPo::where(function ($query) use ($search) {

            $query->whereRaw(
                'LOWER(JSON_UNQUOTE(JSON_EXTRACT(detail, "$.article_nr_"))) LIKE ?',
                ["%{$search}%"]
            )

                ->orWhereRaw(
                    'LOWER(JSON_UNQUOTE(JSON_EXTRACT(detail, "$.description"))) LIKE ?',
                    ["%{$search}%"]
                );

        })
            ->limit(10)
            ->get()
            ->map(function ($row) {

                $detail = $row->detail ?? [];

                $images = [];

                if (!empty($detail['photo'])) {
                    $images[] = $detail['photo'];
                }

                return [
                    'detail_id' => $row->id,

                    'kode' => data_get(
                        $detail,
                        'article_nr_'
                    ),

                    'nama' => data_get(
                        $detail,
                        'description'
                    ),

                    'p' => (float) data_get(
                        $detail,
                        'item_w'
                    ),

                    'l' => (float) data_get(
                        $detail,
                        'item_d'
                    ),

                    't' => (float) data_get(
                        $detail,
                        'item_h'
                    ),

                    'material' => data_get(
                        $detail,
                        'composition'
                    ),

                    'qty' => (int) data_get(
                        $detail,
                        'qty'
                    ),

                    'photo' => data_get(
                        $detail,
                        'photo'
                    ),

                    'images' => $images,
                ];
            });
    }
    // timeline spk

    public function tima()
    {
        $decode = function ($value) {
            for ($i = 0; $i < 2 && is_string($value); $i++) {
                $decoded = json_decode($value, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    return [];
                }

                $value = $decoded;
            }

            return is_array($value) ? $value : [];
        };

        $timeline = SpkTimeline::latest()
            ->limit(50)
            ->get();

        // Ambil SPK sekaligus agar tidak N+1 query
        $spks = Spk::whereIn(
            'id',
            $timeline->pluck('spk_id')->filter()->unique()
        )->get()->keyBy('id');

        $result = $timeline->map(function ($row) use ($decode, $spks) {
            $event = $decode($row->data);

            $before = $decode($event['before'] ?? []);
            $after = $decode($event['after'] ?? []);

            $spk = $spks->get($row->spk_id);
            $current = $decode($spk?->data);

            // Snapshot event lebih utama daripada data terbaru.
            $snapshot = !empty($after)
                ? $after
                : (!empty($before) ? $before : $current);

            $items = $snapshot['items'] ?? [];

            return [
                'id' => $row->id,
                'spk_id' => $row->spk_id,
                'type' => $event['type'] ?? 'info',
                'user' => $event['user'] ?? optional($row->user)->name,
                'time' => $event['time'] ?? $row->created_at,
                'remark' => $event['remark'] ?? null,

                'no_po' => $snapshot['no_po']
                    ?? $current['no_po']
                    ?? '-',

                'no_spk' => $snapshot['no_spk']
                    ?? $current['no_spk']
                    ?? $row->spk_id,

                'sup' => $snapshot['sup']
                    ?? $current['sup']
                    ?? '-',

                'items' => is_array($items) ? $items : [],

                // Tetap kirim data historis asli
                'before' => !empty($before) ? $before : null,
                'after' => !empty($after) ? $after : null,
                'changes' => $event['changes'] ?? null,
            ];
        });

        return response()->json($result);
    }

    public function spk(Request $request)
    {
        // AJAX khusus halaman ini; endpoint lama spk.all tetap tidak berubah.
        if ($request->query('ajax') === 'list') {
            $search = trim((string) $request->query('search', ''));
            $type = strtoupper((string) $request->query('type', 'ALL'));
            $poTable = (new Po)->getTable();
            $detailTable = (new DetailPo)->getTable();
            $spkTable = (new Spk)->getTable();
            $query = Po::query()->select('id', 'order_no', 'company_name');
            if (in_array($type, ['NW', 'NWS'], true)) {
                $query->where('order_no', 'like', $type . ' %');
            }
            if ($search !== '') {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $query->where(function ($q) use ($like, $poTable, $detailTable, $spkTable) {
                    $q->where('order_no', 'like', $like)
                        ->orWhere('company_name', 'like', $like)
                        ->orWhereExists(function ($sub) use ($like, $poTable, $detailTable, $spkTable) {
                            $sub->selectRaw('1')->from($detailTable)
                                ->whereColumn($detailTable . '.po_id', $poTable . '.id')
                                ->where(function ($detailQuery) use ($like, $detailTable) {
                                    $detailQuery->where($detailTable . '.detail', 'like', $like);
                                    foreach (['article_nr_', 'article_code', 'nw_code', 'description', 'kode', 'nama'] as $field) {
                                        $detailQuery->orWhereRaw(
                                            "LOWER(JSON_UNQUOTE(JSON_EXTRACT({$detailTable}.detail, '$.{$field}'))) LIKE LOWER(?)",
                                            [$like]
                                        );
                                    }
                                });
                        })
                        // Cari No SPK dan nama supplier dari JSON spks.data.
                        // Tetap sediakan LIKE pada data mentah untuk SPK lama / variasi struktur JSON.
                        ->orWhereExists(function ($sub) use ($like, $poTable, $spkTable) {
                            $sub->selectRaw('1')->from($spkTable)
                                ->whereColumn($spkTable . '.po_id', $poTable . '.id')
                                ->where(function ($spkQuery) use ($like, $spkTable) {
                                    $spkQuery->whereRaw(
                                        "JSON_UNQUOTE(JSON_EXTRACT({$spkTable}.data, '$.no_spk')) LIKE ?",
                                        [$like]
                                    )->orWhereRaw(
                                            "JSON_UNQUOTE(JSON_EXTRACT({$spkTable}.data, '$.sup')) LIKE ?",
                                            [$like]
                                        )->orWhere($spkTable . '.data', 'like', $like);
                                    foreach (['kode', 'article_code', 'article_nr_', 'nw_code', 'nama', 'description'] as $field) {
                                        $spkQuery->orWhereRaw(
                                            "LOWER(JSON_UNQUOTE(JSON_EXTRACT({$spkTable}.data, '$.items[*].{$field}'))) LIKE LOWER(?)",
                                            [$like]
                                        );
                                    }
                                });
                        });
                });
            }
            // Cursor menggunakan id, stabil walau jumlah PO besar.
            $page = $query->orderByDesc('id')->cursorPaginate(10);
            $rows = $page->getCollection();
            $counts = DB::table($spkTable)->select('po_id')
                ->selectRaw('COUNT(*) AS total')->whereIn('po_id', $rows->pluck('id'))
                ->groupBy('po_id')->pluck('total', 'po_id');
            return response()->json([
                'rows' => $rows->map(fn($po) => [
                    'id' => $po->id,
                    'no_po' => $po->order_no,
                    'company' => $po->company_name,
                    'spk_count' => (int) ($counts[$po->id] ?? 0),
                ])->values(),
                'next_cursor' => $page->nextCursor()?->encode(),
                'has_more' => $page->hasMorePages(),
            ]);
        }
        if ($request->query('ajax') === 'detail') {
            $po = Po::query()->select('id', 'order_no', 'company_name')
                ->findOrFail($request->integer('po_id'));
            $summaryByDetail = [];
            foreach (Spk::query()->select('id', 'data')->where('po_id', $po->id)->cursor() as $spk) {
                $data = is_array($spk->data) ? $spk->data : json_decode((string) $spk->data, true);
                if (!is_array($data))
                    continue;
                $supplier = $data['sup'] ?? '-';
                $category = $data['kategori'] ?? '-';
                foreach (($data['items'] ?? []) as $spkItem) {
                    if (!is_array($spkItem) || !isset($spkItem['detail_po_id']))
                        continue;
                    $id = (string) $spkItem['detail_po_id'];
                    if (!isset($summaryByDetail[$id][$category][$supplier])) {
                        $summaryByDetail[$id][$category][$supplier] = ['total_qty' => 0, 'spks' => []];
                    }
                    $bucket = &$summaryByDetail[$id][$category][$supplier];
                    $qty = (int) ($spkItem['qty'] ?? 0);
                    $bucket['total_qty'] += $qty;
                    $bucket['spks'][] = [
                        'spk_id' => $spk->id,
                        'no_spk' => $data['no_spk'] ?? '-',
                        'qty' => $qty,
                        'tgl_selesai' => $data['tgl_selesai'] ?? null,
                    ];
                    unset($bucket);
                }
            }
            $items = DetailPo::query()->select('id', 'po_id', 'detail')
                ->where('po_id', $po->id)->get()->map(function ($item) use ($summaryByDetail) {
                    $detail = is_array($item->detail) ? $item->detail : json_decode((string) $item->detail, true);
                    return [
                        'id' => $item->id,
                        'detail' => is_array($detail) ? $detail : [],
                        'summary' => $summaryByDetail[(string) $item->id] ?? []
                    ];
                })->values();
            return response()->json([
                'data_po' => [
                    'id' => $po->id,
                    'no_po' => $po->order_no,
                    'company' => $po->company_name,
                    'items' => $items,
                ]
            ]);
        }
        $isRndSpk = $request->spk === 'rnd_spk';
        return view('pages.spk.all', compact('isRndSpk'));
    }
    // public function spk(Request $request)
    // {
    //     // AJAX khusus halaman ini; endpoint lama spk.all tetap tidak berubah.
    //     if ($request->query('ajax') === 'list') {
    //         $search = trim((string) $request->query('search', ''));
    //         $type = strtoupper((string) $request->query('type', 'ALL'));
    //         $poTable = (new Po)->getTable();
    //         $detailTable = (new DetailPo)->getTable();
    //         $spkTable = (new Spk)->getTable();
    //         $query = Po::query()->select('id', 'order_no', 'company_name');
    //         if (in_array($type, ['NW', 'NWS'], true)) {
    //             $query->where('order_no', 'like', $type . ' %');
    //         }
    //         if ($search !== '') {
    //             $like = '%' . addcslashes($search, '%_\\') . '%';
    //             $query->where(function ($q) use ($like, $poTable, $detailTable, $spkTable) {
    //                 $q->where('order_no', 'like', $like)
    //                     ->orWhere('company_name', 'like', $like)
    //                     ->orWhereExists(function ($sub) use ($like, $poTable, $detailTable, $spkTable) {
    //                         $sub->selectRaw('1')->from($detailTable)
    //                             ->whereColumn($detailTable . '.po_id', $poTable . '.id')
    //                             ->where($detailTable . '.detail', 'like', $like);
    //                     })
    //                     // Cari No SPK dan nama supplier dari JSON spks.data.
    //                     // Tetap sediakan LIKE pada data mentah untuk SPK lama / variasi struktur JSON.
    //                     ->orWhereExists(function ($sub) use ($like, $poTable, $spkTable) {
    //                         $sub->selectRaw('1')->from($spkTable)
    //                             ->whereColumn($spkTable . '.po_id', $poTable . '.id')
    //                             ->where(function ($spkQuery) use ($like, $spkTable) {
    //                                 $spkQuery->whereRaw(
    //                                     "JSON_UNQUOTE(JSON_EXTRACT({$spkTable}.data, '$.no_spk')) LIKE ?",
    //                                     [$like]
    //                                 )->orWhereRaw(
    //                                         "JSON_UNQUOTE(JSON_EXTRACT({$spkTable}.data, '$.sup')) LIKE ?",
    //                                         [$like]
    //                                     )->orWhere($spkTable . '.data', 'like', $like);
    //                             });
    //                     });
    //             });
    //         }
    //         // Cursor menggunakan id, stabil walau jumlah PO besar.
    //         $page = $query->orderByDesc('id')->cursorPaginate(10);
    //         $rows = $page->getCollection();
    //         $counts = DB::table($spkTable)->select('po_id')
    //             ->selectRaw('COUNT(*) AS total')->whereIn('po_id', $rows->pluck('id'))
    //             ->groupBy('po_id')->pluck('total', 'po_id');
    //         return response()->json([
    //             'rows' => $rows->map(fn($po) => [
    //                 'id' => $po->id,
    //                 'no_po' => $po->order_no,
    //                 'company' => $po->company_name,
    //                 'spk_count' => (int) ($counts[$po->id] ?? 0),
    //             ])->values(),
    //             'next_cursor' => $page->nextCursor()?->encode(),
    //             'has_more' => $page->hasMorePages(),
    //         ]);
    //     }
    //     if ($request->query('ajax') === 'detail') {
    //         $po = Po::query()->select('id', 'order_no', 'company_name')
    //             ->findOrFail($request->integer('po_id'));
    //         $summaryByDetail = [];
    //         foreach (Spk::query()->select('id', 'data')->where('po_id', $po->id)->cursor() as $spk) {
    //             $data = is_array($spk->data) ? $spk->data : json_decode((string) $spk->data, true);
    //             if (!is_array($data))
    //                 continue;
    //             $supplier = $data['sup'] ?? '-';
    //             $category = $data['kategori'] ?? '-';
    //             foreach (($data['items'] ?? []) as $spkItem) {
    //                 if (!is_array($spkItem) || !isset($spkItem['detail_po_id']))
    //                     continue;
    //                 $id = (string) $spkItem['detail_po_id'];
    //                 if (!isset($summaryByDetail[$id][$category][$supplier])) {
    //                     $summaryByDetail[$id][$category][$supplier] = ['total_qty' => 0, 'spks' => []];
    //                 }
    //                 $bucket = &$summaryByDetail[$id][$category][$supplier];
    //                 $qty = (int) ($spkItem['qty'] ?? 0);
    //                 $bucket['total_qty'] += $qty;
    //                 $bucket['spks'][] = [
    //                     'spk_id' => $spk->id,
    //                     'no_spk' => $data['no_spk'] ?? '-',
    //                     'qty' => $qty,
    //                     'tgl_selesai' => $data['tgl_selesai'] ?? null,
    //                 ];
    //                 unset($bucket);
    //             }
    //         }
    //         $items = DetailPo::query()->select('id', 'po_id', 'detail')
    //             ->where('po_id', $po->id)->get()->map(function ($item) use ($summaryByDetail) {
    //                 $detail = is_array($item->detail) ? $item->detail : json_decode((string) $item->detail, true);
    //                 return [
    //                     'id' => $item->id,
    //                     'detail' => is_array($detail) ? $detail : [],
    //                     'summary' => $summaryByDetail[(string) $item->id] ?? []
    //                 ];
    //             })->values();
    //         return response()->json([
    //             'data_po' => [
    //                 'id' => $po->id,
    //                 'no_po' => $po->order_no,
    //                 'company' => $po->company_name,
    //                 'items' => $items,
    //             ]
    //         ]);
    //     }
    //     $isRndSpk = $request->spk === 'rnd_spk';
    //     return view('pages.spk.all', compact('isRndSpk'));
    // }

    public function allspk()
    {
        // Ambil kolom yang diperlukan, lalu indeks berdasarkan PO dan detail item.
        $poList = Po::select('id', 'order_no', 'company_name')->get();
        $detailsByPo = DetailPo::select('id', 'po_id', 'detail')->get()->groupBy('po_id');
        $spksByPo = Spk::select('id', 'po_id', 'data')->get()->groupBy('po_id');

        $result = $poList->map(function ($po) use ($detailsByPo, $spksByPo) {
            $summaryByDetail = [];

            foreach ($spksByPo->get($po->id, collect()) as $spk) {
                $data = $spk->data;
                if (is_string($data)) {
                    $data = json_decode($data, true);
                }
                if (!is_array($data)) {
                    $data = [];
                }

                $supplier = $data['sup'] ?? '-';
                $kategori = $data['kategori'] ?? '-';
                $noSpk = $data['no_spk'] ?? '-';

                foreach (($data['items'] ?? []) as $spkItem) {
                    if (!is_array($spkItem) || !isset($spkItem['detail_po_id'])) {
                        continue;
                    }
                    $detailId = (string) $spkItem['detail_po_id'];
                    $qty = (int) ($spkItem['qty'] ?? 0);

                    if (!isset($summaryByDetail[$detailId][$kategori][$supplier])) {
                        $summaryByDetail[$detailId][$kategori][$supplier] = [
                            'total_qty' => 0,
                            'spks' => [],
                        ];
                    }
                    $bucket = &$summaryByDetail[$detailId][$kategori][$supplier];
                    $bucket['total_qty'] += $qty;
                    $bucket['spks'][] = [
                        'spk_id' => $spk->id,
                        'no_spk' => $noSpk,
                        'qty' => $qty,
                        'tgl_selesai' => $data['tgl_selesai'] ?? null,
                    ];
                    unset($bucket);
                }
            }

            $items = $detailsByPo->get($po->id, collect())->map(function ($item) use ($summaryByDetail) {
                $detail = is_string($item->detail)
                    ? json_decode($item->detail, true)
                    : $item->detail;
                return [
                    'id' => $item->id,
                    'detail' => $detail,
                    'summary' => $summaryByDetail[(string) $item->id] ?? [],
                ];
            })->values();

            return [
                'data_po' => [
                    'id' => $po->id,
                    'no_po' => $po->order_no,
                    'company' => $po->company_name,
                    'items' => $items,
                ],
            ];
        });

        return response()->json($result);
    }


    // get spk
    public function spkEdit($id)
    {
        $spk = Spk::findOrFail($id);
        $data = $spk->data; // otomatis array kalau column json cast
        // =========================
        // Mapping ke format blade
        // =========================
        $spkView = [
            'id' => $spk->id,
            'type' => $data['kategori'] ?? '',
            'no_spk' => $data['no_spk'] ?? '',
            'no_po' => $data['no_po'] ?? '',
            'nama' => $data['sup'] ?? '',
            'tgl_terima' => $data['tgl_terima'] ?? '',
            'tgl_selesai' => $data['tgl_selesai'] ?? '',
            'items' => [],
        ];
        // =========================
        // Build item dari JSON
        // =========================
        if (isset($data['item'])) {
            $item = $data['item'];
            $spkView['items'][] = [
                'detail_id' => $item['detail_id'] ?? '',
                'kode' => $item['kode'] ?? '',
                'nama' => $item['nama'] ?? '',
                'p' => $item['p'] ?? '',
                'l' => $item['l'] ?? '',
                't' => $item['t'] ?? '',
                'material' => $item['material'] ?? '',
                'pcs' => $item['pcs'] ?? 0,
                'set' => $item['set'] ?? 0,
                'harga' => $item['harga'] ?? 0,
                'total' => $item['total'] ?? 0,
                'images' => $item['images'] ?? [],
                'catatan' => $item['catatan']['remark'] ?? '',
            ];
        }
        // dd($spkView);
        return view('pages.spk.edit', [
            'spk' => $spkView,
        ]);
    }
    public function getData(Request $request)
    {
        $poId = $request->po_id;
        $detailId = $request->detail_po_id;
        $kategori = strtolower($request->kategori);
        // 🔥 ambil semua SPK dalam PO
        $spks = Spk::where('po_id', $poId)->get();
        $supplierIds = [];
        $spkInfo = [];
        $allSpk = [];
        foreach ($spks as $spk) {
            $data = is_array($spk->data)
                ? $spk->data
                : json_decode($spk->data, true);
            $items = collect($data['items'] ?? []);
            // 🔥 filter detail_po_id
            $item = $items->firstWhere('detail_po_id', $detailId);
            if (!$item) {
                continue; // ❗ skip kalau bukan item ini
            }
            $supplier = Supplier::where('name', $data['sup'])->first();
            if (!$supplier) {
                continue;
            }
            $kategoriSpk = strtolower($data['kategori']);
            // ================= IN (kategori sekarang)
            if ($kategoriSpk === $kategori) {
                $supplierIds[] = $supplier->id;
                $spkInfo[] = [
                    'sup_id' => $supplier->id,
                    'sup' => $supplier->name,
                    'no_spk' => $data['no_spk'],
                    'qty' => $item['qty'] ?? 0,
                    'spk_id' => $spk->id,
                ];
            }
            // ================= OUT (semua kategori tapi tetap detail_po_id sama)
            $allSpk[] = [
                'spk_id' => $spk->id,
                'sup_id' => $supplier->id,
                'sup_name' => $supplier->name,
                'kategori' => $kategoriSpk,
                'no_spk' => $data['no_spk'],
                'qty' => $item['qty'] ?? 0,
            ];
        }
        // 🔥 supplier dropdown (IN)
        $suppliers = Supplier::whereIn('id', $supplierIds)
            ->select('id', 'name')
            ->get();
        // 🔥 timeline
        $timeline = ProductionTimeline::where('po_id', $poId)
            ->where('detail_po_id', $detailId)
            ->where('process', $kategori)
            ->get();
        return response()->json([
            'items' => $timeline,
            'suppliers' => $suppliers,
            'spk_info' => $spkInfo,
            'all_spk' => $allSpk,
        ]);
    }
    public function saveData(Request $request)
    {
        DB::beginTransaction();
        try {
            $poId = $request->po_id;
            $detailId = $request->detail_po_id;
            $process = strtolower($request->process);
            // 🔥 delete dulu biar tidak double
            ProductionTimeline::where('po_id', $poId)
                ->where('detail_po_id', $detailId)
                ->where('process', $process)
                ->delete();
            // ================= IN =================
            foreach ($request->in ?? [] as $row) {
                if (empty($row['qty'])) {
                    continue;
                }
                ProductionTimeline::create([
                    'po_id' => $poId,
                    'detail_po_id' => $detailId,
                    'process' => $process,
                    'type' => 'IN',
                    'sup_id' => $row['supplier'],
                    'qty' => $row['qty'],
                    'date' => $row['tgl'],
                    'remark' => $row['remark'] ?? '-',
                    'spk_id' => $row['spk_id'],
                    'next_process' => null,
                ]);
            }
            // ================= OUT =================
            foreach ($request->out ?? [] as $row) {
                if (empty($row['qty'])) {
                    continue;
                }
                ProductionTimeline::create([
                    'po_id' => $poId,
                    'detail_po_id' => $detailId,
                    'process' => $process,
                    'type' => 'OUT',
                    'sup_id' => $row['supplier'], // 🔥 tujuan supplier
                    'qty' => $row['qty'],
                    'date' => now(),
                    'remark' => $row['remark'] ?? '-',
                    'spk_id' => $row['spk_id'], // 🔥 tujuan spk
                    'next_process' => $row['next_process'],
                ]);
            }
            DB::commit();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }
    public function getDetailBarang(Request $request)
    {
        $po_id = $request->po_id;
        $detail_po_id = $request->detail_po_id;
        $spks = Spk::where('po_id', $po_id)->get();
        $result = [];
        foreach ($spks as $spk) {
            $data = $spk->data;
            foreach ($data['items'] as $item) {
                if ($item['detail_po_id'] == $detail_po_id) {
                    $supplier = Supplier::where('name', $data['sup'])->first();
                    $result[] = [
                        'spk_id' => $spk->id,
                        'supplier' => [
                            'id' => $supplier?->id,
                            'name' => $data['sup'],
                        ],
                        'kategori' => $data['kategori'],
                        'item' => $item,
                    ];
                }
            }
        }
        // =========================
        // 🔥 AMBIL LOG PRODUKSI
        // =========================
        $logs = DB::table('production_timeline as pt')
            ->leftJoin('suppliers as s', 's.id', '=', 'pt.sup_id')
            ->where('pt.po_id', $po_id)
            ->where('pt.detail_po_id', $detail_po_id)
            ->select(
                'pt.date',
                DB::raw("TIME_FORMAT(pt.created_at, '%H:%i') as time"),
                'pt.type',
                'pt.process',
                'pt.next_process',
                'pt.qty',
                's.name as supplier',
                'pt.remark'
            )
            ->orderBy('pt.created_at', 'desc')
            ->get();
        return response()->json([
            'data' => $result,
            'logs' => $logs,
        ]);
    }
    // arsip udah bener
    public function saveProcess(Request $request)
    {
        // =========================
        // VALIDASI BASIC
        // =========================
        $datetime = Carbon::parse($request->date . ' ' . $request->time);
        $request->validate([
            'po_id' => 'required',
            'detail_po_id' => 'required',
            'qty' => 'required',
            'type' => 'required',
            'process' => 'required',
        ]);
        // =========================
        // CLEAN QTY
        // =========================
        $qty = (int) str_replace(',', '', $request->qty);
        if ($qty <= 0) {
            return response()->json([
                'status' => false,
                'message' => 'Qty tidak valid',
            ], 422);
        }
        $detail_po_id = $request->detail_po_id;
        $process = $request->process;
        $type = $request->type;
        $spk_id = $request->spk_id;
        // =========================
        // 🔥 VALIDASI MAX SPK (MASUK SUPPLIER + RETURN SERVICE)
        // =========================
        if ($type === 'masuk' && $spk_id) {
            // total masuk
            $totalMasuk = DB::table('production_timeline')
                ->where('detail_po_id', $detail_po_id)
                ->where('spk_id', $spk_id)
                ->where('type', 'masuk')
                ->sum('qty');
            // 🔥 total service (lock sementara)
            $totalService = DB::table('production_timeline')
                ->where('detail_po_id', $detail_po_id)
                ->where('spk_id', $spk_id)
                ->where('type', 'service')
                ->sum('qty');
            // 🔥 effective masuk
            $effectiveMasuk = $totalMasuk - $totalService;
            // ambil data SPK
            $spk = Spk::find($spk_id);
            if (!$spk) {
                return response()->json([
                    'status' => false,
                    'message' => 'SPK tidak ditemukan',
                ], 422);
            }
            $data = $spk->data;
            $maxQty = collect($data['items'])
                ->where('detail_po_id', $detail_po_id)
                ->first()['qty'] ?? 0;
            if (($effectiveMasuk + $qty) > $maxQty) {
                $sisa = $maxQty - $effectiveMasuk;
                return response()->json([
                    'status' => false,
                    'message' => "Qty melebihi SPK. Sisa hanya {$sisa}",
                ], 422);
            }
        }
        // =========================
        // 🔥 VALIDASI STOK (KELUAR & SERVICE)
        // =========================
        if (in_array($type, ['keluar', 'service'])) {
            // total masuk
            // $totalIn = DB::table('production_timeline')
            //     ->where('detail_po_id', $detail_po_id)
            //     ->where('process', $process)
            //     ->where('type', 'masuk')
            //     ->sum('qty');
            $totalIn = DB::table('production_timeline')
                ->where('detail_po_id', $detail_po_id)
                ->where(function ($q) use ($process) {
                    // masuk langsung
                    $q->where(function ($q2) use ($process) {
                        $q2->where('process', $process)
                            ->where('type', 'masuk');
                    });
                    // 🔥 dari process lain (next_process)
                    $q->orWhere(function ($q2) use ($process) {
                        $q2->where('next_process', $process)
                            ->where('type', 'keluar');
                    });
                })
                ->sum('qty');
            // total keluar
            $totalOut = DB::table('production_timeline')
                ->where('detail_po_id', $detail_po_id)
                ->where('process', $process)
                ->where('type', 'keluar')
                ->sum('qty');
            // 🔥 total service (lock)
            $totalService = DB::table('production_timeline')
                ->where('detail_po_id', $detail_po_id)
                ->where('process', $process)
                ->where('type', 'service')
                ->sum('qty');
            $available = $totalIn - $totalOut - $totalService;
            if ($qty > $available) {
                return response()->json([
                    'status' => false,
                    'message' => "Qty melebihi stok tersedia ({$available})",
                ], 422);
            }
        }
        DB::table('production_timeline')->insert([
            'po_id' => $request->po_id,
            'spk_id' => $request->spk_id,
            'detail_po_id' => $detail_po_id,
            'qty' => $qty,
            'sup_id' => $request->supplier_id,
            'date' => $request->date,
            'type' => $type,
            'process' => $request->process,
            'next_process' => $request->next_process,
            'source_type' => $request->source_type,
            'remark' => $request->remark,
            'created_at' => $datetime,
            'updated_at' => $datetime,
        ]);
        return response()->json([
            'status' => true,
            'message' => 'Berhasil disimpan',
        ]);
    }
    public function getTimeline(Request $request)
    {
        $po_id = $request->po_id;
        $timeline = ProductionTimeline::select(
            'detail_po_id',
            'process',
            'type',
            'qty',
            'next_process'
        )
            ->where('po_id', $po_id)
            ->get();
        return response()->json($timeline);
    }
    public function getQc(Request $request)
    {
        $po_id = $request->po_id;
        $qc = \App\Models\InspectSchedule::with('kategori')
            ->where('po_id', $po_id)
            ->get()
            ->map(function ($item) {
                return [
                    'detail_po_id' => $item->detail_po_id,
                    'jumlah_inspect' => $item->jumlah_inspect,
                    'passed' => $item->passed,
                    'rejected' => $item->rejected,
                    'tanggal' => $item->tanggal_inspect,
                    // 🔥 langsung ambil dari relasi
                    'kategori' => strtolower(trim($item->kategori?->kategori ?? '')),
                ];
            });
        return response()->json($qc);
    }
    private function getService()
    {
        $client = new Client();
        $client->setAuthConfig(storage_path('app/google-calendar.json'));
        $client->addScope(Calendar::CALENDAR);
        return new Calendar($client);
    }
    /**
     * ===============================
     * TEST DUMMY EVENT
     * ===============================
     */


    public function paymentstore(Request $request)
    {
        DB::beginTransaction();

        try {

            // =====================================================
            // GET SPK
            // =====================================================

            $spk = Spk::findOrFail($request->spk_id);

            $pay = $request->payment;

            $data = $spk->data;

            $payments = collect($data['payments'] ?? []);

            // =====================================================
            // PRODUCTION CODE OTOMATIS DARI NOMOR SPK
            //
            // NW  => NW
            // NWS => NWS
            // NWD => NWS
            // NWR => NWS
            // =====================================================

            $noSpk = $data['no_spk'] ?? '';

            $productionCode = null;

            if (
                preg_match(
                    '/\/(NWS|NWD|NWR|NW)(?=\s|\/|-|$)/i',
                    $noSpk,
                    $matches
                )
            ) {

                $spkCode = strtoupper($matches[1]);

                if (
                    in_array(
                        $spkCode,
                        ['NWS', 'NWD', 'NWR']
                    )
                ) {

                    $productionCode = 'NWS';

                } else {

                    $productionCode = 'NW';

                }
            }

            // =====================================================
            // FORMAT DATE
            // =====================================================

            $paymentDate = null;

            if (!empty($pay['date'])) {

                try {

                    $paymentDate =
                        strlen($pay['date']) == 8
                        ? Carbon::createFromFormat(
                            'd/m/y',
                            $pay['date']
                        )
                        : Carbon::createFromFormat(
                            'd/m/Y',
                            $pay['date']
                        );

                } catch (\Exception $e) {

                    $paymentDate = null;

                }
            }

            // =====================================================
            // UNCHECK
            // =====================================================

            if (!$pay['is_request']) {

                // =================================================
                // FIND PR BY PAYMENT ID
                // =================================================

                $pr = PaymentRequest::where(
                    'payment_id',
                    $pay['payment_id']
                )->first();

                // =================================================
                // DELETE PAYMENT REQUEST
                // =================================================

                if ($pr) {

                    // Mengikuti behavior existing
                    $pr->delete();

                }

                // =================================================
                // UPDATE JSON SPK
                // =================================================

                $updatedPayments = $payments
                    ->map(function ($item) use ($pay) {

                        if (
                            $item['payment_id']
                            == $pay['payment_id']
                        ) {

                            $item['is_request'] = false;

                            $item['pr_id'] = null;

                        }

                        return $item;

                    })
                    ->values()
                    ->toArray();

                $data['payments'] = $updatedPayments;

                $spk->update([
                    'data' => $data,
                ]);

                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Request dibatalkan',
                ]);
            }

            // =====================================================
            // CHECKLIST
            // =====================================================

            $currentPayment = $payments->firstWhere(
                'payment_id',
                $pay['payment_id']
            );

            // =====================================================
            // CHECK EXISTING PAYMENT REQUEST
            // =====================================================

            if (!empty($currentPayment['pr_id'])) {

                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'PR sudah ada',
                    'pr_id' => $currentPayment['pr_id'],
                ]);
            }

            // =====================================================
            // CREATE PAYMENT REQUEST
            // =====================================================

            $pr = PaymentRequest::create([

                // =================================================
                // SPK INFORMATION
                // =================================================

                'spk_id' => $spk->id,

                'payment_id' => $pay['payment_id'],

                'request_no' => $this->generateRequestNo(),

                'no_spk' => $noSpk,

                // =================================================
                // PRODUCTION CODE
                // =================================================

                'production_code' => $productionCode,

                // =================================================
                // OTHER SPK INFORMATION
                // =================================================

                'no_po' => $data['no_po'] ?? null,

                'supplier' => $data['sup'] ?? null,

                'kategori' => $data['kategori'] ?? null,

                // =================================================
                // PAYMENT INFORMATION
                // =================================================

                'payment_type' => $pay['note'],

                // Total amount tetap mengikuti existing
                // 'total_amount' => (int) $pay['amount'],

                'payment_date' => $paymentDate,

                'note' => $pay['note_tambahan'] ?? null,

                // =================================================
                // REQUEST INFORMATION
                // =================================================

                'request_date' => now(),

                'status' => 'draft',

                'created_by' => auth()->id(),

                'spk_snapshot' => $data,

            ]);

            // =====================================================
            // UPDATE JSON SPK
            // =====================================================

            $updatedPayments = $payments
                ->map(function ($item) use ($pay, $pr) {

                    if (
                        $item['payment_id']
                        == $pay['payment_id']
                    ) {

                        $item['is_request'] = true;

                        $item['pr_id'] = $pr->id;

                    }

                    return $item;

                })
                ->values()
                ->toArray();

            $data['payments'] = $updatedPayments;

            $spk->update([
                'data' => $data,
            ]);

            DB::commit();

            // =====================================================
            // RESPONSE SUCCESS
            // =====================================================

            return response()->json([
                'success' => true,
                'message' => 'PR berhasil dibuat',
                'pr_id' => $pr->id,
                'production_code' => $productionCode,
            ]);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);

        }
    }


    public function saveDraftRequest(
        Request $request
    ) {
        DB::beginTransaction();
        try {
            $ids = collect($request->ids)
                ->unique()
                ->values();
            $requests =
                PaymentRequest::with([
                    'items',
                    'spk',
                ])
                    ->whereIn(
                        'id',
                        $ids
                    )
                    ->get();
            foreach ($requests as $row) {
                // =====================
                // UPDATE REQUEST
                // =====================
                $row->update([
                    'request_date' =>
                        $request->request_date,
                    'need_date' =>
                        $request->need_date,
                    // DRAFT -> PENDING
                    'status' =>
                        'pending',
                ]);
                // =====================
                // UPDATE ITEMS
                // =====================
                $row->items()->update([
                    'status' => 'waiting',
                ]);
                // =====================
                // REMOVE CHECKED TYPES
                // =====================
                $spk = $row->spk;
                if ($spk) {
                    $data = $spk->data;
                    $currentChecked =
                        $data['checked_types'] ?? [];
                    $selectedTypes =
                        $row->checked_types ?? [];
                    // hapus yg sudah diproses
                    $data['checked_types'] = array_values(
                        array_diff(
                            $currentChecked,
                            $selectedTypes
                        )
                    );
                    $spk->update([
                        'data' => $data,
                    ]);
                }
                // =====================
                // SIGNATURE DEFAULT
                // =====================
                $roles = [
                    'made_by',
                    'purchasing',
                    'prod_manager',
                    'ceo',
                    'vp_sales',
                    'finance',
                    'hrd',
                    'coo',
                ];
                foreach ($roles as $role) {
                    PaymentRequestSignature::firstOrCreate([
                        'payment_request_id' =>
                            $row->id,
                        'role' =>
                            $role,
                    ], [
                        'status' =>
                            $role == 'made_by'
                            ? 'approved'
                            : 'pending',
                        'signed_at' =>
                            $role == 'made_by'
                            ? now()
                            : null,
                        'user_id' =>
                            auth()->id(),
                    ]);
                }
            }
            DB::commit();
            return response()->json([
                'success' => true,
                'message' =>
                    'Request berhasil diajukan',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    public function draftr()
    {

        $authUser = auth()->user();

        /*

        |--------------------------------------------------------------------------

        | MASTER APPROVER

        |--------------------------------------------------------------------------

        |

        | Tetap dipertahankan karena kemungkinan masih digunakan

        | oleh bagian Blade lain.

        |

        */

        $kepalaPurchasing = Karyawan::whereHas('divisi', function ($q) {

            $q->where('nama', 'KEPALA PURCHASING');

        })->first();

        $prodManager = Karyawan::whereHas('divisi', function ($q) {

            $q->where('nama', 'PROD MANAGER');

        })->first();

        $ceo = Karyawan::whereHas('divisi', function ($q) {

            $q->where('nama', 'CEO');

        })->first();

        $vpSales = Karyawan::whereHas('divisi', function ($q) {

            $q->where('nama', 'VP SALES & MARKETING');

        })->first();

        $finance = Karyawan::whereHas('divisi', function ($q) {

            $q->where('nama', 'FINANCE ACC');

        })->first();

        $hrd = Karyawan::whereHas('divisi', function ($q) {

            $q->where('nama', 'HRD GA & SHE');

        })->first();

        $coo = Karyawan::whereHas('divisi', function ($q) {

            $q->where('nama', 'CO');

        })->first();

        /*

        |--------------------------------------------------------------------------

        | MAPPING ITEM SPK

        |--------------------------------------------------------------------------

        |

        | PENTING:

        |

        | Tidak mengubah payment_request_saveds.

        | Tidak menyimpan items baru ke saved.

        |

        | Data item diambil langsung dari tabel SPK

        | berdasarkan data.no_spk.

        |

        */

        $spkItemsMap = Spk::get()

            ->mapWithKeys(function ($spk) {

                $spkData = is_string($spk->data)

                    ? json_decode($spk->data, true)

                    : ($spk->data ?? []);

                $noSpk = trim(

                    (string) ($spkData['no_spk'] ?? '')

                );

                if ($noSpk === '') {

                    return [];

                }

                $items = collect(

                    $spkData['items'] ?? []

                )

                    ->map(function ($item) {

                        return [

                            'nama' => $item['nama'] ?? '-',

                            'kode' => $item['kode'] ?? '-',

                            'qty' => $item['qty'] ?? 0,

                            'satuan' =>

                                $item['satuan']

                                ?? $item['sat']

                                ?? '',

                        ];

                    })

                    ->values()

                    ->toArray();

                return [

                    $noSpk => $items

                ];

            });

        /*

        |--------------------------------------------------------------------------

        | REQUEST DRAFT

        |--------------------------------------------------------------------------

        */

        $requests = PaymentRequest::with('spk')

            ->where('status', 'draft')

            ->latest()

            ->get()

            ->map(function ($request) {

                if (!$request->spk) {

                    // Log::warning('SPK NOT FOUND', [
    
                    //     'payment_request_id' =>
    
                    //         $request->id,
    
                    //     'spk_id' =>
    
                    //         $request->spk_id,
    
                    // ]);
    
                    return null;

                }

                $spkData = is_string($request->spk->data)

                    ? json_decode(

                        $request->spk->data,

                        true

                    )

                    : ($request->spk->data ?? []);

                $payment = collect(

                    $spkData['payments'] ?? []

                )->firstWhere(

                        'payment_id',

                        $request->payment_id

                    );

                $items = collect(

                    $spkData['items'] ?? []

                )->map(function ($item) {

                    $mainTotal =

                        (float) ($item['total'] ?? 0);

                    $extraTotal = collect(

                        $item['custom_columns'] ?? []

                    )->sum(function ($row) {

                        return (float) (

                            $row['total'] ?? 0

                        );

                    });

                    return [

                        'nama' =>

                            $item['nama'] ?? '-',

                        'kode' =>

                            $item['kode'] ?? '-',

                        'qty' =>

                            $item['qty'] ?? 0,

                        'harga' =>

                            $item['harga'] ?? 0,

                        'total' =>

                            $mainTotal + $extraTotal,

                    ];

                });

                return [

                    'id' =>

                        $request->id,

                    'request_no' =>

                        $request->request_no,

                    'payment_id' =>

                        $request->payment_id,

                    'status' =>

                        $request->status,

                    'request_date' =>

                        $request->request_date,

                    'need_date' =>

                        $request->need_date,

                    'spk_id' =>

                        $request->spk_id,

                    'spk_no' =>

                        $spkData['no_spk'] ?? '-',

                    'production_code' => (function () use ($spkData, $request) {

                        $no = $spkData['no_spk'] ?? $request->no_spk ?? '';

                        if (preg_match('/\\/(NWS|NWD|NWR|NW)(?=\s|\\/|-|$)/i', $no, $m)) {

                            return strtoupper($m[1]) === 'NWR' ? 'NW' : strtoupper($m[1]);

                        }

                        return strtoupper($request->production_code ?? '');

                    })(),

                    'no_po' =>

                        $spkData['no_po'] ?? '-',

                    'supplier' =>

                        $spkData['sup'] ?? '-',

                    'kategori' =>

                        $spkData['kategori'] ?? '-',

                    'tgl_terima' =>

                        $spkData['tgl_terima'] ?? '-',

                    'tgl_selesai' =>

                        $spkData['tgl_selesai'] ?? '-',

                    'payment_note' =>

                        $payment['note'] ?? '-',

                    'payment_amount' =>

                        $payment['amount'] ?? 0,

                    'payment_date' =>

                        $payment['date'] ?? null,

                    'payment_is_request' =>

                        $payment['is_request'] ?? false,

                    'note_tambahan' =>

                        $payment['note_tambahan'] ?? null,

                    'items' =>

                        $items,

                    'grand_total_spk' =>

                        $items->sum('total'),

                ];

            })

            ->filter()

            ->values();

        /*

        |--------------------------------------------------------------------------

        | SAVED DRAFT

        |--------------------------------------------------------------------------

        */

        $draftRequests = PaymentRequestSaved::latest()

            ->get()

            ->map(function ($draft) use ($spkItemsMap) {

                /*

                |--------------------------------------------------------------------------

                | PAYMENT REQUEST DALAM DRAFT

                |--------------------------------------------------------------------------

                */

                $paymentRequests = PaymentRequest::with('spk')

                    ->whereIn(

                        'id',

                        $draft->payment_request_ids ?? []

                    )

                    ->get()

                    ->map(function ($request) use ($spkItemsMap) {

                        if (!$request->spk) {

                            // Log::warning(
        
                            //     'SPK NOT FOUND IN DRAFT',
        
                            //     [
        
                            //         'payment_request_id' =>
        
                            //             $request->id,
        
                            //         'spk_id' =>
        
                            //             $request->spk_id,
        
                            //     ]
        
                            // );
        
                            return null;

                        }

                        /*

                        |--------------------------------------------------------------------------

                        | DATA SPK

                        |--------------------------------------------------------------------------

                        */

                        $spkData = is_string(

                            $request->spk->data

                        )

                            ? json_decode(

                                $request->spk->data,

                                true

                            )

                            : ($request->spk->data ?? []);

                        /*

                        |--------------------------------------------------------------------------

                        | PAYMENT YANG DIPILIH

                        |--------------------------------------------------------------------------

                        */

                        $payment = collect(

                            $spkData['payments'] ?? []

                        )->firstWhere(

                                'payment_id',

                                $request->payment_id

                            );

                        /*

                        |--------------------------------------------------------------------------

                        | NO SPK

                        |--------------------------------------------------------------------------

                        */

                        $noSpk = trim(

                            (string) (

                                $spkData['no_spk'] ?? ''

                            )

                        );

                        /*

                        |--------------------------------------------------------------------------

                        | MAPPING ITEM DARI TABLE SPK

                        |--------------------------------------------------------------------------

                        |

                        | Tidak mengambil item dari saved.

                        |

                        | Cari berdasarkan:

                        |

                        | payment request

                        |       ↓

                        | spk_id

                        |       ↓

                        | spk.data.no_spk

                        |       ↓

                        | spkItemsMap

                        |

                        */

                        $spkItems = $spkItemsMap->get(

                            $noSpk,

                            []

                        );

                        /*

                        |--------------------------------------------------------------------------

                        | RETURN PAYMENT

                        |--------------------------------------------------------------------------

                        */

                        return [

                            'id' =>

                                $request->id,

                            'payment_id' =>

                                $request->payment_id,

                            'request_no' =>

                                $request->request_no,

                            'spk_no' =>

                                $noSpk !== ''

                                ? $noSpk

                                : '-',

                            'no_po' =>

                                $spkData['no_po'] ?? '-',

                            'supplier' =>

                                $spkData['sup'] ?? '-',

                            'kategori' =>

                                $spkData['kategori'] ?? '-',

                            'payment_note' =>

                                $payment['note'] ?? '-',

                            'spk_id' => $request->spk_id,
                            'finance_followup' => collect($spkData['payments'] ?? [])->where('finance_parent', $request->payment_id)->sum('amount'),
                            'finance_allocated' => collect($spkData['finance_pending_allocations'] ?? [])->where('parent', $request->payment_id)->sum('amount') + collect($spkData['payments'] ?? [])->where('finance_parent', $request->payment_id)->where('finance_status','allocated')->sum('allocated_amount'),
                            'finance_ids' => collect($spkData['finance_pending_allocations'] ?? [])->where('parent', $request->payment_id)->pluck('finance_pengajuan_id')->merge(collect($spkData['payments'] ?? [])->where('finance_parent', $request->payment_id)->pluck('finance_pengajuan_id')->filter())->merge(DB::table('finance_spk_sources')->where('spk_id', $request->spk_id)->where('payment_id', $request->payment_id)->pluck('finance_pengajuan_id'))->unique()->values()->all(),
                            'finance_breakdown' => collect($spkData['finance_pending_allocations'] ?? [])
                                ->where('parent', $request->payment_id)
                                ->map(fn($p) => ['id' => $p['finance_pengajuan_id'] ?? null, 'allocated' => (float) ($p['amount'] ?? 0), 'transferred' => 0])
                                ->concat(collect($spkData['payments'] ?? [])->where('finance_parent', $request->payment_id)
                                    ->map(fn($p) => ['id' => $p['finance_pengajuan_id'] ?? null,
                                        'allocated' => ($p['finance_status'] ?? null) === 'allocated' ? (float) ($p['allocated_amount'] ?? 0) : 0,
                                        'transferred' => ($p['finance_status'] ?? null) !== 'allocated' ? (float) ($p['amount'] ?? 0) : 0]))
                                ->filter(fn($p) => !empty($p['id']))->groupBy('id')
                                ->map(fn($rows) => ['allocated' => $rows->sum('allocated'), 'transferred' => $rows->sum('transferred')])->all(),
                            'finance_history' => collect($spkData['payments'] ?? [])->where('finance_parent', $request->payment_id)->filter(fn($p) => ($p['finance_status'] ?? null) !== 'allocated')->values()->all(),
                            'history_recon_approved' => !empty($payment['finance_approved']),
                            'history_recon_date' => $payment['finance_approved_at'] ?? null,
                            'recon_hold' => (bool) ($payment['recon_hold'] ?? false),
                            'recon_amount' => !empty($payment['recon_hold']) ? 0 : ((float) ($payment['adjustment'] ?? 0) > 0 ? (float) $payment['adjustment'] : (float) ($payment['amount'] ?? 0)),
                            'payment_amount' =>

                                (float) (

                                    $payment['amount'] ?? 0

                                ),

                            /*

                            |--------------------------------------------------------------------------

                            | ITEM SPK

                            |--------------------------------------------------------------------------

                            |

                            | INI BARU.

                            |

                            | Tidak mengubah data saved.

                            |

                            */

                            'spk_items' =>

                                $spkItems,

                        ];

                    })

                    ->filter()

                    ->values();

                /*

                |--------------------------------------------------------------------------

                | SEMUA APPROVAL MILIK DRAFT INI

                |--------------------------------------------------------------------------

                |

                | PENTING:

                |

                | Jangan mengambil approver dari:

                |

                | $kepalaPurchasing

                | $prodManager

                | $ceo

                | $finance

                | dll.

                |

                | Magic Link harus menggunakan approval yang tersimpan

                | pada payment_request_approvals untuk draft ini.

                |

                */

                // Klasifikasi saved draft lama jika production_code masih kosong.
    
                $draftCode = strtoupper(trim($draft->production_code ?? ''));

                // NWR harus masuk ke kelompok draft NW.
                if ($draftCode === 'NWR') {
                    $draftCode = 'NW';
                }

                if (!in_array($draftCode, ['NW', 'NWS', 'NWD'], true)) {

                    $firstSpk = $paymentRequests->first()['spk_no'] ?? '';

                    if (preg_match('/\\/(NWS|NWD|NWR|NW)(?=\s|\\/|-|$)/i', $firstSpk, $m)) {

                        $draftCode = strtoupper($m[1]) === 'NWR' ? 'NW' : strtoupper($m[1]);

                    }

                }

                $approvals = PaymentRequestApproval::with([

                    'user.karyawan.divisi'

                ])

                    ->where(

                        'payment_request_saved_id',

                        $draft->id

                    )

                    ->orderBy('step')

                    ->get();

                /*

                |--------------------------------------------------------------------------

                | PENDING APPROVAL

                |--------------------------------------------------------------------------

                |

                | Tetap menggunakan approval pertama berdasarkan step

                | yang statusnya Pending.

                |

                */

                if ($draftCode === 'NWS') {

                    $approvals = $approvals->reject(function ($approval) {

                        return (int) $approval->user_id === 171

                            || strcasecmp(trim((string) $approval->role), 'Head Purchasing') === 0;

                    })->values();

                }

                $pendingApproval = $approvals

                    ->filter(function ($approval) {

                        return strtolower(

                            trim(

                                (string) $approval->status

                            )

                        ) === 'pending';

                    })

                    ->sortBy('step')

                    ->first();

                /*

                |--------------------------------------------------------------------------

                | FORMAT SEMUA APPROVER

                |--------------------------------------------------------------------------

                |

                | Ambil USER langsung dari:

                |

                | payment_request_approvals.user_id

                |

                | BUKAN berdasarkan user_name.

                |

                */

                $approvalList = $approvals

                    ->map(function ($approval) {

                        $user =

                            $approval->user;

                        return [

                            /*

                            | Approval ID

                            */

                            'id' =>

                                $approval->id,

                            /*

                            | Urutan approval

                            */

                            'step' =>

                                $approval->step,

                            /*

                            | Role / Divisi approval

                            */

                            'role' =>

                                $approval->role ?? '-',

                            /*

                            | USER ID

                            |

                            | Ini yang nanti dikirim ke

                            | generateMagicApprovalLink()

                            */

                            'user_id' =>

                                $approval->user_id,

                            /*

                            | Nama user sebenarnya

                            */

                            'user_name' =>

                                $user?->name ?? '-',

                            /*

                            | Email user

                            */

                            'email' =>

                                $user?->email ?? null,

                            /*

                            | Status approval

                            */

                            'status' =>

                                $approval->status

                                ?? 'Pending',

                            /*

                            | Tanggal approval

                            */

                            'approved_at' =>

                                $approval->approved_at

                                ?? null,

                        ];

                    })

                    ->values();

                /*

                |--------------------------------------------------------------------------

                | DEBUG OPTIONAL

                |--------------------------------------------------------------------------

                |

                | Kalau sementara ingin memastikan datanya benar,

                | bisa uncomment Log berikut.

                |

                */

                // Log::info(
    
                //     'PAYMENT REQUEST DRAFT APPROVERS',
    
                //     [
    
                //         'draft_id' =>
    
                //             $draft->id,
    
                //         'request_no' =>
    
                //             $draft->request_no,
    
                //         'approvals' =>
    
                //             $approvalList->toArray(),
    
                //     ]
    
                // );
    
                /*

                |--------------------------------------------------------------------------

                | RETURN DRAFT

                |--------------------------------------------------------------------------

                */

                return [

                    /*

                    |--------------------------------------------------------------------------

                    | DRAFT

                    |--------------------------------------------------------------------------

                    */

                    'id' =>

                        $draft->id,

                    'request_no' =>

                        $draft->request_no,

                    'production_code' => $draftCode,

                    'created_by' => $draft->created_by,

                    'made_by' => (function () use ($draft) {

                        $creator = \App\Models\User::find($draft->created_by);

                        return $creator?->name ?: ($creator?->karyawan?->nama ?? '-');

                    })(),

                    'request_date' =>

                        $draft->request_date,

                    'need_date' =>

                        $draft->need_date,

                    'status' =>

                        $draft->status,

                    /*

                    |--------------------------------------------------------------------------

                    | TOTAL

                    |--------------------------------------------------------------------------

                    */

                    'grand_total' =>

                        $paymentRequests->sum(

                            'payment_amount'

                        ),

                    'total_items' =>

                        $paymentRequests->count(),

                    /*

                    |--------------------------------------------------------------------------

                    | ITEMS

                    |--------------------------------------------------------------------------

                    */

                    'items' =>

                        $paymentRequests,

                    /*

                    |--------------------------------------------------------------------------

                    | PENDING SIGN

                    |--------------------------------------------------------------------------

                    */

                    'pending_sign' =>

                        $pendingApproval?->role ?? '-',

                    /*

                    |--------------------------------------------------------------------------

                    | SEMUA APPROVER DRAFT

                    |--------------------------------------------------------------------------

                    |

                    | INI YANG DIGUNAKAN MODAL MAGIC LINK.

                    |

                    */

                    'approvals' =>

                        $approvalList,

                    /*

                    |--------------------------------------------------------------------------

                    | RECON

                    |--------------------------------------------------------------------------

                    */

                    'ainun_saved_recon' =>

                        $draft->ainun_saved_recon,

                ];

            })

            ->values();

        /*

        |--------------------------------------------------------------------------

        | VIEW

        |--------------------------------------------------------------------------

        */

        return view(

            'pages.payment_request.draft',

            compact(

                'requests',

                'draftRequests',

                'authUser',

                /*

                | Master approver tetap dikirim agar

                | Blade lama tidak error.

                */

                'kepalaPurchasing',

                'prodManager',

                'ceo',

                'vpSales',

                'finance',

                'hrd',

                'coo'

            )

        );

    }

    // magic
    public function magicApproval(string $token)
    {
        $magic = ApprovalMagicLink::where(
            'token_hash',
            hash('sha256', $token)
        )->first();

        if (!$magic) {
            abort(404, 'Magic approval link tidak valid.');
        }

        if (
            $magic->expires_at &&
            now()->greaterThan($magic->expires_at)
        ) {
            abort(403, 'Magic approval link sudah expired.');
        }

        $user = User::find($magic->user_id);

        if (!$user) {
            abort(404, 'User approver tidak ditemukan.');
        }

        // LOGIN OTOMATIS
        Auth::login($user);

        // Masuk ke halaman approval yang sama
        return redirect()->route('spk.draft', [
            'request' => $magic->no_req,
        ]);
    }
    public function generateMagicApprovalLink(Request $request)
    {
        $request->validate([
            'no_req' => 'required|string',
            'user_id' => 'required|integer',
        ]);

        $noReq = trim($request->no_req);

        /*
        |--------------------------------------------------------------------------
        | Pastikan user memang ada
        |--------------------------------------------------------------------------
        */

        $user = User::findOrFail($request->user_id);

        /*
        |--------------------------------------------------------------------------
        | Token random
        |--------------------------------------------------------------------------
        */

        $token = Str::random(64);

        /*
        |--------------------------------------------------------------------------
        | Simpan magic approval
        |--------------------------------------------------------------------------
        */

        ApprovalMagicLink::create([
            'no_req' => $noReq,
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),

            // misalnya berlaku 30 menit
            // 'expires_at' => now()->addMinutes(30),
            'expires_at' => now()->addHours(24),

            'created_by' => auth()->id(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        /*
        |--------------------------------------------------------------------------
        | URL Magic
        |--------------------------------------------------------------------------
        */

        $url = url('/approval/bypass_config/' . $token);

        return response()->json([
            'success' => true,
            'url' => $url,
            'message' => 'Magic approval link berhasil dibuat.',
            'user' => $user->name,
            'no_req' => $noReq,
        ]);
    }
    //   public function draftr()
//     {
//         $authUser = auth()->user();

    //         $kepalaPurchasing = Karyawan::whereHas('divisi', function ($q) {
//             $q->where('nama', 'KEPALA PURCHASING');
//         })->first();

    //         $prodManager = Karyawan::whereHas('divisi', function ($q) {
//             $q->where('nama', 'PROD MANAGER');
//         })->first();

    //         $ceo = Karyawan::whereHas('divisi', function ($q) {
//             $q->where('nama', 'CEO');
//         })->first();

    //         $vpSales = Karyawan::whereHas('divisi', function ($q) {
//             $q->where('nama', 'VP SALES & MARKETING');
//         })->first();

    //         $finance = Karyawan::whereHas('divisi', function ($q) {
//             $q->where('nama', 'FINANCE ACC');
//         })->first();

    //         $hrd = Karyawan::whereHas('divisi', function ($q) {
//             $q->where('nama', 'HRD GA & SHE');
//         })->first();

    //         $coo = Karyawan::whereHas('divisi', function ($q) {
//             $q->where('nama', 'CO');
//         })->first();

    //         /*
//         |--------------------------------------------------------------------------
//         | REQUEST DRAFT
//         |--------------------------------------------------------------------------
//         */
//         $requests = PaymentRequest::with('spk')
//             ->where('status', 'draft')
//             ->latest()
//             ->get()
//             ->map(function ($request) {

    //                 if (!$request->spk) {

    //                     Log::warning('SPK NOT FOUND', [
//                         'payment_request_id' => $request->id,
//                         'spk_id' => $request->spk_id,
//                     ]);

    //                     return null;
//                 }

    //                 $spkData = is_string($request->spk->data)
//                     ? json_decode($request->spk->data, true)
//                     : ($request->spk->data ?? []);

    //                 $payment = collect(
//                     $spkData['payments'] ?? []
//                 )->firstWhere(
//                         'payment_id',
//                         $request->payment_id
//                     );

    //                 $items = collect(
//                     $spkData['items'] ?? []
//                 )->map(function ($item) {

    //                     $mainTotal = (float) ($item['total'] ?? 0);

    //                     $extraTotal = collect(
//                         $item['custom_columns'] ?? []
//                     )->sum(function ($row) {
//                         return (float) ($row['total'] ?? 0);
//                     });

    //                     return [
//                         'nama' => $item['nama'] ?? '-',
//                         'kode' => $item['kode'] ?? '-',
//                         'qty' => $item['qty'] ?? 0,
//                         'harga' => $item['harga'] ?? 0,
//                         'total' => $mainTotal + $extraTotal,
//                     ];
//                 });

    //                 return [
//                     'id' => $request->id,
//                     'request_no' => $request->request_no,
//                     'payment_id' => $request->payment_id,
//                     'status' => $request->status,
//                     'request_date' => $request->request_date,
//                     'need_date' => $request->need_date,

    //                     'spk_id' => $request->spk_id,
//                     'spk_no' => $spkData['no_spk'] ?? '-',
//                     'no_po' => $spkData['no_po'] ?? '-',
//                     'supplier' => $spkData['sup'] ?? '-',
//                     'kategori' => $spkData['kategori'] ?? '-',
//                     'tgl_terima' => $spkData['tgl_terima'] ?? '-',
//                     'tgl_selesai' => $spkData['tgl_selesai'] ?? '-',

    //                     'payment_note' => $payment['note'] ?? '-',
//                     'payment_amount' => $payment['amount'] ?? 0,
//                     'payment_date' => $payment['date'] ?? null,
//                     'payment_is_request' => $payment['is_request'] ?? false,
//                     'note_tambahan' => $payment['note_tambahan'] ?? null,

    //                     'items' => $items,
//                     'grand_total_spk' => $items->sum('total'),
//                 ];
//             })
//             ->filter()
//             ->values();

    //         /*
//         |--------------------------------------------------------------------------
//         | SAVED DRAFT
//         |--------------------------------------------------------------------------
//         */
//         $draftRequests = PaymentRequestSaved::latest()
//             ->get()
//             ->map(function ($draft) {

    //                 $paymentRequests = PaymentRequest::with('spk')
//                     ->whereIn(
//                         'id',
//                         $draft->payment_request_ids ?? []
//                     )
//                     ->get()
//                     ->map(function ($request) {

    //                         if (!$request->spk) {

    //                             Log::warning('SPK NOT FOUND IN DRAFT', [
//                                 'payment_request_id' => $request->id,
//                                 'spk_id' => $request->spk_id,
//                             ]);

    //                             return null;
//                         }

    //                         $spkData = is_string($request->spk->data)
//                             ? json_decode($request->spk->data, true)
//                             : ($request->spk->data ?? []);

    //                         $payment = collect(
//                             $spkData['payments'] ?? []
//                         )->firstWhere(
//                                 'payment_id',
//                                 $request->payment_id
//                             );

    //                         return [
//                             'id' => $request->id,
//                             'payment_id' => $request->payment_id,
//                             'request_no' => $request->request_no,
//                             'spk_no' => $spkData['no_spk'] ?? '-',
//                             'no_po' => $spkData['no_po'] ?? '-',
//                             'supplier' => $spkData['sup'] ?? '-',
//                             'kategori' => $spkData['kategori'] ?? '-',
//                             'payment_note' => $payment['note'] ?? '-',
//                             'payment_amount' => (float) ($payment['amount'] ?? 0),
//                         ];
//                     })
//                     ->filter()
//                     ->values();
//                 $approval = PaymentRequestApproval::where(
//                     'payment_request_saved_id',
//                     $draft->id
//                 )
//                     ->where('status', 'Pending')
//                     ->orderBy('step')
//                     ->first();

    //                 return [
//                     'id' => $draft->id,
//                     'request_no' => $draft->request_no,
//                     'request_date' => $draft->request_date,
//                     'need_date' => $draft->need_date,
//                     'status' => $draft->status,
//                     'grand_total' => $paymentRequests->sum('payment_amount'),
//                     'total_items' => $paymentRequests->count(),
//                     'items' => $paymentRequests,
//                     'pending_sign' => $approval->role ?? '-',
//                     'ainun_saved_recon' => $draft->ainun_saved_recon,

    //                 ];
//             });

    //         return view(
//             'pages.payment_request.draft',
//             compact(
//                 'requests',
//                 'draftRequests',
//                 'authUser',
//                 'kepalaPurchasing',
//                 'prodManager',
//                 'ceo',
//                 'vpSales',
//                 'finance',
//                 'hrd',
//                 'coo'
//             )
//         );
//     }
    public function changeStatus(
        Request $request,
        Spk $spk
    ) {
        try {
            $status = $request->status;
            // =========================
            // VALIDASI
            // =========================
            if (
                !in_array($status, [
                    'draft',
                    'progress',
                    'finished',
                    'closed',
                ])
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Status tidak valid',
                ], 422);
            }
            // =========================
            // UPDATE STATUS
            // =========================
            $spk->status = $status;
            // FINISH
            if ($status == 'finished') {
                $spk->finished_at = now();
                $spk->finished_by = auth()->id();
            }
            // CLOSED
            if ($status == 'closed') {
                $spk->finished_at =
                    $spk->finished_at ?? now();
                $spk->finished_by =
                    $spk->finished_by ?? auth()->id();
            }
            $spk->save();
            return response()->json([
                'success' => true,
                'message' =>
                    'Status berhasil diubah',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }


    public function saveDraftGroup(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|distinct',
            'request_date' => 'required|date',
            'need_date' => 'required|date',
        ]);

        return DB::transaction(function () use ($validated) {

            $ids = array_map('intval', $validated['ids']);

            $paymentRequests = PaymentRequest::with('spk')
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->get();

            // Pastikan semua Payment Request ditemukan
            if ($paymentRequests->count() !== count($ids)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment Request tidak lengkap.'
                ], 422);
            }

            // Pastikan semua masih berstatus draft
            if ($paymentRequests->contains(fn($pr) => $pr->status !== 'draft')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ada Payment Request yang sudah diproses.'
                ], 422);
            }

            /*
            |--------------------------------------------------------------------------
            | DETEKSI PRODUCTION CODE
            |--------------------------------------------------------------------------
            | NW  = NW
            | NWR = NW
            | NWS = NWS
            | NWD = NWS
            */

            $codes = $paymentRequests->map(function ($pr) {

                $data = $pr->spk?->data ?? [];

                if (is_string($data)) {
                    $data = json_decode($data, true) ?: [];
                }

                $noSpk = trim((string) (
                    $data['no_spk']
                    ?? $pr->no_spk
                    ?? ''
                ));

                // Prioritaskan kode dari nomor SPK
                if (preg_match('/\/(NWS|NWD|NWR|NW)(?=\s|\/|-|$)/i', $noSpk, $match)) {

                    $spkCode = strtoupper($match[1]);

                    return match ($spkCode) {
                        'NW', 'NWR' => 'NW',
                        'NWS', 'NWD' => 'NWS',
                    };
                }

                // Jika nomor SPK tidak ditemukan, gunakan production_code
                $code = strtoupper(trim((string) ($pr->production_code ?? '')));

                return match ($code) {
                    'NW', 'NWR' => 'NW',
                    'NWS', 'NWD' => 'NWS',
                    default => null,
                };

            })->unique()->values();

            // Validasi agar NW dan NWS tidak tercampur
            if (
                $codes->count() !== 1 ||
                !in_array($codes->first(), ['NW', 'NWS'], true)
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'NW dan NWS tidak boleh dicampur atau kode SPK tidak dikenali.'
                ], 422);
            }

            $productionCode = $codes->first();

            /*
            |--------------------------------------------------------------------------
            | HITUNG GRAND TOTAL
            |--------------------------------------------------------------------------
            */

            $grandTotal = 0;

            foreach ($paymentRequests as $pr) {

                if (!$pr->spk) {
                    return response()->json([
                        'success' => false,
                        'message' => 'SPK tidak ditemukan.'
                    ], 422);
                }

                $spkData = $pr->spk->data;

                if (is_string($spkData)) {
                    $spkData = json_decode($spkData, true) ?: [];
                }

                $payment = collect($spkData['payments'] ?? [])
                    ->firstWhere('payment_id', $pr->payment_id);

                if (!$payment) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Payment ID tidak ditemukan pada SPK.'
                    ], 422);
                }

                $grandTotal += (float) ($payment['amount'] ?? 0);
            }

            /*
            |--------------------------------------------------------------------------
            | SIMPAN DRAFT GROUP
            |--------------------------------------------------------------------------
            */

            $saved = PaymentRequestSaved::create([
                'request_no' => 'DR-' . now()->format('ymdHis')
                    . str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT),

                'request_date' => $validated['request_date'],
                'need_date' => $validated['need_date'],
                'payment_request_ids' => $ids,
                'grand_total' => $grandTotal,
                'production_code' => $productionCode,
                'status' => 'Diajukan',
                'created_by' => auth()->id(),
            ]);

            /*
            |--------------------------------------------------------------------------
            | APPROVAL
            |--------------------------------------------------------------------------
            */

            $approvers = [
                ['user_id' => 171, 'role' => 'Head Purchasing'],
                ['user_id' => 178, 'role' => 'Production Manager'],
                ['user_id' => 191, 'role' => 'Director'],
                ['user_id' => 141, 'role' => 'General Manager'],
                ['user_id' => 215, 'role' => 'Record by Finance'],
                ['user_id' => 190, 'role' => 'CEO'],
            ];

            // Khusus NWS, Head Purchasing tidak diperlukan
            if ($productionCode === 'NWS') {
                $approvers = array_values(array_filter(
                    $approvers,
                    fn($a) => (int) $a['user_id'] !== 171
                ));
            }

            foreach ($approvers as $index => $approval) {

                PaymentRequestApproval::create([
                    'payment_request_saved_id' => $saved->id,
                    'user_id' => $approval['user_id'],
                    'step' => $index + 1,
                    'role' => $approval['role'],
                    'status' => 'Pending',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | UPDATE STATUS PAYMENT REQUEST
            |--------------------------------------------------------------------------
            */

            PaymentRequest::whereIn('id', $ids)->update([
                'status' => 'saved',
                'production_code' => $productionCode,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Draft berhasil dibuat',
                'id' => $saved->id,
                'production_code' => $productionCode,
            ]);

        });
    }

    public function detailDraft($id)
    {
        $draft = PaymentRequestSaved::findOrFail($id);

        /*
        |--------------------------------------------------------------------------
        | APPROVAL
        |--------------------------------------------------------------------------
        | Existing approval logic is kept exactly as before.
        */
        $approvals = PaymentRequestApproval::with('user')
            ->where('payment_request_saved_id', $draft->id)
            ->orderBy('step')
            ->get();

        $draftProductionCode = strtoupper(trim((string) $draft->production_code));
        if (!in_array($draftProductionCode, ['NW', 'NWS'], true)) {
            $firstPr = PaymentRequest::with('spk')
                ->whereIn('id', $draft->payment_request_ids ?? [])->first();
            $spkData = $firstPr?->spk?->data ?? [];
            if (is_string($spkData))
                $spkData = json_decode($spkData, true) ?: [];
            $spkNo = $firstPr?->no_spk ?: ($spkData['no_spk'] ?? '');
            if (preg_match('/\/(NWS|NWD|NWR|NW)(?=\s|\/|-|$)/i', $spkNo, $match)) {
                $draftProductionCode = strtoupper($match[1]) === 'NW' ? 'NW' : 'NWS';
            }
        }
        if ($draftProductionCode === 'NWS') {
            $approvals = $approvals->reject(fn($a) => (int) $a->user_id === 171
                || strcasecmp(trim((string) $a->role), 'Head Purchasing') === 0)->values();
        }

        /*
        |--------------------------------------------------------------------------
        | PAYMENT REQUEST
        |--------------------------------------------------------------------------
        |
        | Item tetap diambil LIVE dari SPK.
        | Tidak mengubah payment_request_saveds.
        |
        */
        $items = PaymentRequest::with('spk')
            ->whereIn(
                'id',
                $draft->payment_request_ids ?? []
            )
            ->get()
            ->map(function ($request) {

                /*
                |--------------------------------------------------------------------------
                | SPK TIDAK ADA
                |--------------------------------------------------------------------------
                */
                if (!$request->spk) {
                    return [
                        'supplier' => '-',
                        'spk_id' => $request->spk_id,
                        'no_po' => '-',
                        'spk_no' => '-',
                        'payment_note' => '-',
                        'payment_id' => $request->payment_id,
                        'adjustment' => 0,
                        'payment_amount' => 0,
                        'payment_request_amount' => 0,
                        'spk_items' => [],
                    ];
                }

                /*
                |--------------------------------------------------------------------------
                | DATA SPK
                |--------------------------------------------------------------------------
                */
                $spkData = is_string($request->spk->data)
                    ? json_decode($request->spk->data, true)
                    : ($request->spk->data ?? []);

                if (!is_array($spkData)) {
                    $spkData = [];
                }

                /*
                |--------------------------------------------------------------------------
                | PAYMENT YANG DIPILIH
                |--------------------------------------------------------------------------
                */
                $payment = collect($spkData['payments'] ?? [])
                    ->firstWhere(
                        'payment_id',
                        $request->payment_id
                    );

                /*
                |--------------------------------------------------------------------------
                | SPK ID DITANGKAP SEBELUM NESTED CLOSURE
                |--------------------------------------------------------------------------
                |
                | Penting: jangan menggunakan $request di dalam closure item
                | tanpa use(), karena $request pada map luar tidak otomatis
                | tersedia di map dalam.
                |--------------------------------------------------------------------------
                */
                $spkId = $request->spk_id;

                /*
                |--------------------------------------------------------------------------
                | ITEM DARI TABEL SPK
                |--------------------------------------------------------------------------
                |
                | QTY       = QTY asli SPK.
                | QTY IN    = balancing ProductionTimeline berdasarkan komponen.
                | INSPECT   = InspectSchedule berdasarkan spk_id + detail_po_id.
                |
                */
                $spkItems = collect($spkData['items'] ?? [])
                    ->filter(function ($item) {
                        return is_array($item);
                    })
                    ->map(function ($item) use ($spkId) {

                        $detailPoId =
                            $item['detail_po_id']
                            ?? $item['detail_id']
                            ?? null;

                        $qtySpk = (float) ($item['qty'] ?? 0);

                        /*
                        |--------------------------------------------------------------------------
                        | TIMELINE PRODUCTION
                        |--------------------------------------------------------------------------
                        | Sama dengan balancing pada Modal Mutasi:
                        | spk_id + detail_po_id
                        */
                        $timeline = $detailPoId !== null
                            ? ProductionTimeline::query()
                                ->where('spk_id', $spkId)
                                ->where('detail_po_id', $detailPoId)
                                ->orderBy('id')
                                ->get()
                            : collect();

                        /*
                        |--------------------------------------------------------------------------
                        | INSPECT SCHEDULE
                        |--------------------------------------------------------------------------
                        | Ini khusus untuk tabel TIMELINE BARANG MASUK di PDF.
                        |
                        | Tidak dipakai untuk menghitung QTY IN utama.
                        | QTY IN utama tetap dari ProductionTimeline + component
                        | balancing supaya logic yang sudah benar tidak berubah.
                        */
                        $inspectSchedules = $detailPoId !== null
                            ? \App\Models\InspectSchedule::query()
                                ->where('spk_id', $spkId)
                                ->where('detail_po_id', $detailPoId)
                                ->orderBy('batch')
                                ->orderBy('tanggal_inspect')
                                ->orderBy('id')
                                ->get()
                                ->map(function ($inspect) {
                                    return [
                                        'id' => $inspect->id,
                                        'batch' => $inspect->batch,
                                        'tanggal_inspect' => $inspect->tanggal_inspect
                                            ? \Carbon\Carbon::parse($inspect->tanggal_inspect)->format('d/m/Y')
                                            : '',
                                        'qty' => (float) ($inspect->jumlah_inspect ?? 0),
                                        'passed' => (float) ($inspect->passed ?? 0),
                                        'rejected' => (float) ($inspect->rejected ?? 0),
                                        'user_id' => $inspect->user_id,
                                        'kategori_id' => $inspect->kategori_id,
                                        'is_service' => (bool) ($inspect->is_service ?? false),
                                        'nw_service' => (bool) ($inspect->nw_service ?? false),
                                        'is_reinspect' => (bool) ($inspect->is_reinspect ?? false),
                                    ];
                                })
                                ->values()
                                ->toArray()
                            : [];

                        /*
                        |--------------------------------------------------------------------------
                        | CUSTOM COMPONENT
                        |--------------------------------------------------------------------------
                        */
                        $customColumns = $item['custom_columns'] ?? [];

                        if (is_string($customColumns)) {
                            $customColumns = json_decode($customColumns, true) ?? [];
                        }

                        if (!is_array($customColumns)) {
                            $customColumns = [];
                        }

                        $components = [];

                        foreach ($customColumns as $componentIndex => $component) {

                            if (!is_array($component)) {
                                continue;
                            }

                            /*
                            |--------------------------------------------------------------------------
                            | CARI NAMA KOMPONEN
                            | Sama dengan logic Modal Mutasi.
                            |--------------------------------------------------------------------------
                            */
                            $componentName = '';

                            $preferredNameKeys = [
                                'nama',
                                'name',
                                'nama_material',
                                'nama_bahan',
                                'bahan',
                                'triplek',
                                'finishing',
                                'komponen',
                                'component',
                                'description',
                            ];

                            foreach ($preferredNameKeys as $key) {
                                $value = $component[$key] ?? null;

                                if (
                                    is_string($value)
                                    && trim($value) !== ''
                                    && !in_array(
                                        strtolower(trim($value)),
                                        ['-', 'null', 'undefined', 'n/a', 'na'],
                                        true
                                    )
                                ) {
                                    $componentName = trim($value);
                                    break;
                                }
                            }

                            /*
                            |--------------------------------------------------------------------------
                            | FALLBACK NAMA KOMPONEN
                            |--------------------------------------------------------------------------
                            */
                            if ($componentName === '') {
                                foreach ($component as $key => $value) {
                                    $keyLower = strtolower((string) $key);

                                    if (!is_string($value) || trim($value) === '') {
                                        continue;
                                    }

                                    $cleanValue = strtolower(trim($value));

                                    if (
                                        in_array(
                                            $keyLower,
                                            [
                                                'harga',
                                                'material',
                                                'pcs',
                                                'set',
                                                'total',
                                                'p',
                                                'l',
                                                't',
                                                'qty',
                                                'kode',
                                                'id',
                                            ],
                                            true
                                        )
                                    ) {
                                        continue;
                                    }

                                    if (
                                        in_array(
                                            $cleanValue,
                                            ['-', 'null', 'undefined', 'n/a', 'na'],
                                            true
                                        )
                                    ) {
                                        continue;
                                    }

                                    $componentName = trim($value);
                                    break;
                                }
                            }

                            if ($componentName === '') {
                                $componentName = 'Komponen ' . ($componentIndex + 1);
                            }

                            /*
                            |--------------------------------------------------------------------------
                            | QTY SPK KOMPONEN
                            |--------------------------------------------------------------------------
                            */
                            $componentQtySpk =
                                isset($component['pcs'])
                                && $component['pcs'] !== ''
                                && is_numeric($component['pcs'])
                                ? (float) $component['pcs']
                                : $qtySpk;

                            /*
                            |--------------------------------------------------------------------------
                            | NORMALISASI NAMA
                            |--------------------------------------------------------------------------
                            */
                            $normalizeText = function ($value) {
                                return trim(
                                    preg_replace(
                                        '/\s+/',
                                        ' ',
                                        preg_replace(
                                            '/[^a-z0-9]+/i',
                                            ' ',
                                            strtolower((string) ($value ?? ''))
                                        )
                                    )
                                );
                            };

                            $targetName = $normalizeText($componentName);

                            /*
                            |--------------------------------------------------------------------------
                            | QTY IN KOMPONEN
                            |--------------------------------------------------------------------------
                            |
                            | IN + SERVICE_MASUK dihitung.
                            | Remark kosong -> component pertama.
                            | Remark berisi -> EXACT MATCH dengan nama component.
                            |--------------------------------------------------------------------------
                            */
                            $componentQtyIn = 0;

                            foreach ($timeline as $timelineRow) {
                                $type = strtolower(trim((string) ($timelineRow->type ?? '')));

                                if ($type !== 'in' && $type !== 'service_masuk') {
                                    continue;
                                }

                                $qty = (float) ($timelineRow->qty ?? 0);

                                if ($qty == 0) {
                                    continue;
                                }

                                $remark = $normalizeText($timelineRow->remark ?? '');

                                if ($remark === '') {
                                    if ((int) $componentIndex === 0) {
                                        $componentQtyIn += $qty;
                                    }
                                    continue;
                                }

                                if ($remark === $targetName) {
                                    $componentQtyIn += $qty;
                                }
                            }

                            $components[] = [
                                'name' => $componentName,
                                'qty_spk' => $componentQtySpk,
                                'qty_in' => $componentQtyIn,
                                'balance' => $componentQtySpk - $componentQtyIn,
                            ];
                        }

                        /*
                        |--------------------------------------------------------------------------
                        | BALANCING QTY IN ITEM
                        |--------------------------------------------------------------------------
                        |
                        | Tidak menjumlahkan Qty In antar component.
                        | Ambil progress component paling rendah.
                        |--------------------------------------------------------------------------
                        */
                        $balancedQtyIn = 0;

                        if (count($components) > 0 && $qtySpk > 0) {
                            $progressValues = [];

                            foreach ($components as $componentRow) {
                                $componentQty = (float) ($componentRow['qty_spk'] ?? 0);
                                $componentIn = (float) ($componentRow['qty_in'] ?? 0);

                                if ($componentQty <= 0) {
                                    continue;
                                }

                                $progressValues[] = max(0, $componentIn / $componentQty);
                            }

                            if (count($progressValues) > 0) {
                                $minimumProgress = min($progressValues);

                                $balancedQtyIn = min(
                                    $qtySpk,
                                    $qtySpk * $minimumProgress
                                );
                            }
                        } else {
                            /*
                            |--------------------------------------------------------------------------
                            | FALLBACK ITEM TANPA COMPONENT
                            |--------------------------------------------------------------------------
                            */
                            foreach ($timeline as $timelineRow) {
                                $type = strtolower(trim((string) ($timelineRow->type ?? '')));

                                if ($type === 'in' || $type === 'service_masuk') {
                                    $balancedQtyIn += (float) ($timelineRow->qty ?? 0);
                                }
                            }

                            $balancedQtyIn = min($qtySpk, $balancedQtyIn);
                        }

                        return [
                            'kode' => $item['kode'] ?? '-',
                            'nama' => $item['nama'] ?? '-',

                            // QTY HEADER = QTY ASLI SPK
                            'qty' => $qtySpk,

                            // QTY IN = BALANCED PRODUCTION TIMELINE
                            'qty_in' => $balancedQtyIn,

                            'satuan' => $item['satuan'] ?? $item['sat'] ?? 'pcs',
                            'detail_po_id' => $detailPoId,

                            // Struktur component asli SPK.
                            // PDF memakai ini untuk menjalankan logic
                            // yang sama persis dengan Modal Mutasi.
                            'custom_columns' => $customColumns,

                            'components' => $components,

                            /*
                            |--------------------------------------------------------------------------
                            | RAW PRODUCTION TIMELINE
                            |--------------------------------------------------------------------------
                            | Dikirim mentah dari query yang sama dengan Modal Mutasi:
                            | spk_id + detail_po_id.
                            |
                            | PDF akan memakai data ini untuk menghitung QTY IN
                            | dengan logic component/remark yang sama persis.
                            |--------------------------------------------------------------------------
                            */
                            'production_timeline' => $timeline
                                ->map(function ($timelineRow) {
                                    return [
                                        'id' => $timelineRow->id,
                                        'spk_id' => $timelineRow->spk_id,
                                        'detail_po_id' => $timelineRow->detail_po_id,
                                        'type' => $timelineRow->type,
                                        'qty' => (float) ($timelineRow->qty ?? 0),
                                        'remark' => $timelineRow->remark,
                                        'date' => $timelineRow->date,
                                        'process' => $timelineRow->process,
                                        'next_process' => $timelineRow->next_process,
                                    ];
                                })
                                ->values()
                                ->toArray(),

                            // Data tambahan untuk tabel TIMELINE BARANG MASUK.
                            'inspect_timeline' => $inspectSchedules,
                        ];
                    })
                    ->values()
                    ->toArray();

                return [
                    'supplier' => $spkData['sup'] ?? '-',
                    'spk_id' => $request->spk_id,
                    'no_po' => $spkData['no_po'] ?? '-',
                    'spk_no' => $spkData['no_spk'] ?? '-',
                    'payment_note' => $payment['note'] ?? '-',
                    'payment_id' => $request->payment_id,
                    'adjustment' => $payment['adjustment'] ?? 0,
                    'finance_followup' => collect($spkData['payments'] ?? [])->where('finance_parent', $request->payment_id)->sum('amount'),
                            'finance_allocated' => collect($spkData['finance_pending_allocations'] ?? [])->where('parent', $request->payment_id)->sum('amount') + collect($spkData['payments'] ?? [])->where('finance_parent', $request->payment_id)->where('finance_status','allocated')->sum('allocated_amount'),
                            'finance_ids' => collect($spkData['finance_pending_allocations'] ?? [])->where('parent', $request->payment_id)->pluck('finance_pengajuan_id')->merge(collect($spkData['payments'] ?? [])->where('finance_parent', $request->payment_id)->pluck('finance_pengajuan_id')->filter())->merge(DB::table('finance_spk_sources')->where('spk_id', $request->spk_id)->where('payment_id', $request->payment_id)->pluck('finance_pengajuan_id'))->unique()->values()->all(),
                    'payment_amount' => (float) ($payment['amount'] ?? 0),
                    'recon_hold' => (bool) ($payment['recon_hold'] ?? false),
                    'payment_request_amount' => !empty($payment['recon_hold']) ? 0 : (!empty($payment['adjustment'])
                        ? (float) ($payment['adjustment'])
                        : (float) ($payment['amount'] ?? 0)),
                    'spk_items' => $spkItems,
                ];
            })
            ->values();

        /*
        |--------------------------------------------------------------------------
        | RESPONSE
        |--------------------------------------------------------------------------
        */
        return response()->json([
            'id' => $draft->id,
            'request_no' => $draft->request_no,
            'production_code' => (function () use ($draft, $items) {
                $code = strtoupper(trim($draft->production_code ?? ''));
                if (in_array($code, ['NW', 'NWS'], true))
                    return $code;
                $no = $items->first()['spk_no'] ?? '';
                if (preg_match('/\/(NWS|NWD|NWR|NW)(?=\s|\/|-|$)/i', $no, $m)) {
                    return strtoupper($m[1]) === 'NW' ? 'NW' : 'NWS';
                }
                return '';
            })(),
            'department' => $draftProductionCode === 'NWS' ? 'RND Engineering' : 'Purchasing',
            'request_date' => $draft->request_date,
            'need_date' => $draft->need_date,
            'grand_total' => $draft->grand_total,
            'items' => $items,
            'is_finance' => in_array((int) auth()->id(), [215, 211, 134], true),

            'approvals' => $approvals->map(function ($row) {
                return [
                    'id' => $row->id,
                    'user_id' => $row->user_id,
                    'name' => optional($row->user)->name,
                    'role' => $row->role,
                    'signature' => optional($row->user)->signature,
                    'status' => $row->status,
                    'approved_at' => $row->approved_at
                        ? $row->approved_at->format('d/m/Y H:i')
                        : null,
                    'can_approve' => auth()->id() == $row->user_id
                        && $row->status == 'Pending',
                ];
            }),
        ]);
    }
    // payment request draft


    // payment request draft
    private function generateRequestNo()
    {
        $now = now();
        $year = $now->format('y'); // 26
        // =========================
        // AMBIL REQUEST TERAKHIR
        // =========================
        $last = PaymentRequest::where(
            'request_no',
            'like',
            "PR/NW/{$year}/%"
        )
            ->latest('id')
            ->first();
        $nextNumber = 1;
        if ($last) {
            preg_match(
                '/PR\/NW\/\d{2}\/(\d{4})/',
                $last->request_no,
                $match
            );
            if (isset($match[1])) {
                $nextNumber =
                    ((int) $match[1]) + 1;
            }
        }
        // =========================
        // FORMAT 0001
        // =========================
        $urut = str_pad(
            $nextNumber,
            4,
            '0',
            STR_PAD_LEFT
        );
        // =========================
        // RESULT
        // =========================
        return "PR/NW/{$year}/{$urut}";
    }
    public function calendar()
    {
        $service = $this->getService();
        // ✅ pakai calendar ID kamu yang sudah benar
        $calendarId = '824e23d84ab88f2e4279aba16457256aca6caddd108e8b1118a6756f3dd0920b@group.calendar.google.com';
        // waktu dummy
        $start = now()->addMinutes(2);
        $end = now()->addHour();
        $event = new Event([
            'summary' => '🔥 SPK - Waya',
            'description' => 'Deadline produksi',
            'start' => [
                'dateTime' => $start->format('Y-m-d\TH:i:s'),
                'timeZone' => 'Asia/Jakarta',
            ],
            'end' => [
                'dateTime' => $end->format('Y-m-d\TH:i:s'),
                'timeZone' => 'Asia/Jakarta',
            ],
            'reminders' => [
                'useDefault' => false,
                'overrides' => [
                    ['method' => 'popup', 'minutes' => 0], // langsung notif
                ],
            ],
        ]);
        $created = $service->events->insert($calendarId, $event);
        return response()->json([
            'status' => 'success',
            'event_id' => $created->getId(),
            'link' => $created->htmlLink,
        ]);
    }
    public function addCalendar()
    {
        $service = $this->getService();
        $calendarId = '824e23d84ab88f2e4279aba16457256aca6caddd108e8b1118a6756f3dd0920b@group.calendar.google.com';
        $entry = new \Google\Service\Calendar\CalendarListEntry();
        $entry->setId($calendarId);
        $service->calendarList->insert($entry);
        return 'Calendar berhasil ditambahkan';
    }
    public function preview($id)
    {
        $spk = Spk::findOrFail($id);

        return view(
            'pages.spk.preview',
            compact('spk')
        );
    }
    public function submitSignature(Request $request, $id)
    {
        $spk = Spk::findOrFail($id);

        $data = is_string($spk->data)
            ? json_decode($spk->data, true)
            : $spk->data;

        $supplier = Supplier::where(
            'name',
            $data['sup'] ?? ''
        )->first();

        SignatureSpk::updateOrCreate(

            [
                'spk_id' => $spk->id
            ],

            [
                'supplier_id' => $supplier?->id,

                'made_by' => auth()->id(),
                'made_at' => now(),
                'made_remark' => $request->remark,

                'checked_by' => 171,
                'checked_by_2' => 178,
                'checked_at' => null,
                'checked_at_2' => null,
                'checked_remark' => null,
                'checked_2_remark' => null,
                'approved_by' => 191,
                'approved_at' => null,
                'approved_remark' => null,
            ]
        );

        $spk->update([
            'status' => 'diajukan'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'jalan jalan kebekasi, Rouf ganteng bgt si'
        ]);
    }
    // approve sign in pengajuan spk
    public function approve($id)
    {
        $urutan = false;

        $approval =
            PaymentRequestApproval::findOrFail($id);

        // hanya user yang berhak
        if (
            $approval->user_id != auth()->id()
        ) {

            return response()->json([

                'success' => false,

                'message' =>
                    'Anda tidak memiliki hak approval'

            ], 403);
        }

        // sudah approve
        if (
            $approval->status == 'Approved'
        ) {

            return response()->json([

                'success' => false,

                'message' =>
                    'Data sudah di approve'

            ], 422);
        }
        if ($urutan) {

            $previous = PaymentRequestApproval::where(
                'payment_request_saved_id',
                $approval->payment_request_saved_id
            )
                ->where('step', $approval->step - 1)
                ->first();

            if ($previous && $previous->status != 'Approved') {

                return response()->json([
                    'success' => false,
                    'message' => 'Menunggu approval sebelumnya'
                ], 422);
            }
        }

        // approve
        $approval->update([

            'status' => 'Approved',

            'approved_at' => now()

        ]);
        // finn
        // FINANCE APPROVAL
        if ($approval->user_id == 174) {

            $draft = PaymentRequestSaved::find(
                $approval->payment_request_saved_id
            );

            $paymentRequests = PaymentRequest::whereIn(
                'id',
                $draft->payment_request_ids ?? []
            )->get();

            foreach ($paymentRequests as $pr) {

                $spk = Spk::find($pr->spk_id);

                if (!$spk) {
                    continue;
                }

                $data = is_string($spk->data)
                    ? json_decode($spk->data, true)
                    : $spk->data;

                foreach ($data['payments'] as &$payment) {

                    if (
                        ($payment['payment_id'] ?? null)
                        == $pr->payment_id
                    ) {

                        $payment['finance_approved'] = true;
                        $payment['finance_approved_at'] = now()
                            ->format('Y-m-d H:i:s');
                    }
                }

                $spk->update([
                    'data' => $data
                ]);
            }
        }

        // cek apakah semua sudah approve
        $draft =
            PaymentRequestSaved::find(
                $approval->payment_request_saved_id
            );

        $pendingCount =
            PaymentRequestApproval::where(
                'payment_request_saved_id',
                $draft->id
            )
                ->where(
                    'status',
                    'Pending'
                )
                ->count();

        if ($pendingCount == 0) {

            $draft->update([

                'status' => 'Approved'

            ]);

            PaymentRequest::whereIn(
                'id',
                $draft->payment_request_ids ?? []
            )->update([

                        'status' => 'Approved'

                    ]);
        }

        return response()->json([

            'success' => true,

            'message' =>
                'Approval berhasil disimpan'

        ]);
    }
    //   public function approve($id)
// {
//     $approval =
//         PaymentRequestApproval::findOrFail($id);

    //     // hanya user yang berhak
//     if (
//         $approval->user_id != auth()->id()
//     ) {

    //         return response()->json([

    //             'success' => false,

    //             'message' =>
//                 'Anda tidak memiliki hak approval'

    //         ], 403);
//     }

    //     // sudah approve
//     if (
//         $approval->status == 'Approved'
//     ) {

    //         return response()->json([

    //             'success' => false,

    //             'message' =>
//                 'Data sudah di approve'

    //         ], 422);
//     }

    //     // cek approval sebelumnya
//     $previous =
//         PaymentRequestApproval::where(
//             'payment_request_saved_id',
//             $approval->payment_request_saved_id
//         )
//         ->where(
//             'step',
//             $approval->step - 1
//         )
//         ->first();

    //     if (
//         $previous &&
//         $previous->status != 'Approved'
//     ) {

    //         return response()->json([

    //             'success' => false,

    //             'message' =>
//                 'Menunggu approval sebelumnya'

    //         ], 422);
//     }

    //     // approve
//     $approval->update([

    //         'status' => 'Approved',

    //         'approved_at' => now()

    //     ]);
//     // finn
//     // FINANCE APPROVAL
// if ($approval->user_id == 174) {

    //     $draft = PaymentRequestSaved::find(
//         $approval->payment_request_saved_id
//     );

    //     $paymentRequests = PaymentRequest::whereIn(
//         'id',
//         $draft->payment_request_ids ?? []
//     )->get();

    //     foreach ($paymentRequests as $pr) {

    //         $spk = Spk::find($pr->spk_id);

    //         if (!$spk) {
//             continue;
//         }

    //         $data = is_string($spk->data)
//             ? json_decode($spk->data, true)
//             : $spk->data;

    //         foreach ($data['payments'] as &$payment) {

    //             if (
//                 ($payment['payment_id'] ?? null)
//                 == $pr->payment_id
//             ) {

    //                 $payment['finance_approved'] = true;
//                 $payment['finance_approved_at'] = now()
//                     ->format('Y-m-d H:i:s');
//             }
//         }

    //         $spk->update([
//             'data' => $data
//         ]);
//     }
// }

    //     // cek apakah semua sudah approve
//     $draft =
//         PaymentRequestSaved::find(
//             $approval->payment_request_saved_id
//         );

    //     $pendingCount =
//         PaymentRequestApproval::where(
//             'payment_request_saved_id',
//             $draft->id
//         )
//         ->where(
//             'status',
//             'Pending'
//         )
//         ->count();

    //     if ($pendingCount == 0) {

    //         $draft->update([

    //             'status' => 'Approved'

    //         ]);

    //         PaymentRequest::whereIn(
//             'id',
//             $draft->payment_request_ids ?? []
//         )->update([

    //             'status' => 'Approved'

    //         ]);
//     }

    //     return response()->json([

    //         'success' => true,

    //         'message' =>
//             'Approval berhasil disimpan'

    //     ]);
// }
// finance adusment
    private function pendingFinanceTransfer(Request $request)
    {
        $v = $request->validate([
            'spk_id' => 'required|integer',
            'payment_id' => 'required|string',
            'draft_id' => 'required|integer',
            'transfer_amount' => 'required|integer|min:1',
            'transfer_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'transfer_key' => 'required|uuid',
        ]);
        return DB::transaction(function () use ($v) {
            $draft = PaymentRequestSaved::findOrFail($v['draft_id']);
            $pr = PaymentRequest::whereIn('id', $draft->payment_request_ids ?? [])
                ->where('spk_id', $v['spk_id'])->where('payment_id', $v['payment_id'])->firstOrFail();
            $spk = Spk::lockForUpdate()->findOrFail($v['spk_id']);
            $data = $spk->data;
            if (is_string($data))
                $data = json_decode($data, true);
            $payments = $data['payments'] ?? [];
            $parent = collect($payments)->firstWhere('payment_id', $v['payment_id']);
            abort_unless($parent, 404, 'Payment tidak ditemukan.');
            $id = 'fin_' . $v['transfer_key'];
            foreach ($payments as $row) {
                if (($row['payment_id'] ?? '') === $id) {
                    abort_unless(($row['finance_parent'] ?? '') === $v['payment_id'] && (float) $row['amount'] === (float) $v['transfer_amount'], 409);
                    return response()->json(['success' => true]);
                }
            }
            $original = (float) ($parent['amount'] ?? 0);
            $recon = !empty($parent['recon_hold']) ? 0 : ((float) ($parent['adjustment'] ?? 0) > 0 ? (float) $parent['adjustment'] : $original);
            $follow = collect($payments)->where('finance_parent', $v['payment_id'])->sum('amount');
            abort_if($v['transfer_amount'] > max(0, $original - $recon - $follow - collect($data['finance_pending_allocations'] ?? [])->where('parent', $v['payment_id'])->sum('amount') - collect($payments)->where('finance_parent', $v['payment_id'])->where('finance_status','allocated')->sum('allocated_amount')), 422, 'Nominal melebihi sisa pengajuan.');
            $payments[] = [
                'payment_id' => $id,
                'finance_parent' => $v['payment_id'],
                'finance_draft_id' => $draft->id,
                'amount' => $v['transfer_amount'],
                'adjustment' => $v['transfer_amount'],
                'recon_hold' => false,
                'date' => Carbon::createFromFormat('Y-m-d', $v['transfer_date'])->format('d/m/Y'),
                'note' => $parent['note'] ?? '',
                'note_tambahan' => 'By Finance',
                'is_request' => true,
                'pr_id' => null,
                'finance_approved' => true,
                'adjustment_by' => auth()->id(),
                'adjustment_at' => now()->toDateTimeString(),
            ];
            $data['payments'] = array_values($payments);
            $spk->update(['data' => $data]);
            return response()->json(['success' => true]);
        });
    }

    public function financeAdjustment(Request $request)
    {
        abort_unless(in_array((int) auth()->id(), [215, 211, 134], true), 403);
        if ($request->input('mode') === 'pending_transfer')
            return $this->pendingFinanceTransfer($request);
        $validated = $request->validate([
            'spk_id' => 'required|integer',
            'payment_id' => 'required',
            'adjustment' => 'nullable|numeric|min:0',
        ]);
        return DB::transaction(function () use ($validated) {
            $spk = Spk::lockForUpdate()->findOrFail($validated['spk_id']);
            abort_if(DB::table('finance_spk_sources')->where('spk_id',$spk->id)->where('payment_id',$validated['payment_id'])->exists(),409,'SPK sudah disubmit ke Finance; adjustment dikunci.');
            $data = is_string($spk->data) ? json_decode($spk->data, true) : $spk->data;
            $value = $validated['adjustment'] ?? null;
            foreach ($data['payments'] ?? [] as $key => $payment) {
                if ((string) ($payment['payment_id'] ?? '') !== (string) $validated['payment_id'])
                    continue;
                abort_if(collect($data['payments'])->contains('finance_parent', $validated['payment_id']), 409, 'Sudah ada transfer By Finance. Recon awal dikunci.');
                $original = (float) ($payment['amount'] ?? 0);
                abort_if($value !== null && (float) $value > $original, 422, 'Recon melebihi nominal awal.');
                $payment['adjustment'] = $value === null ? 0 : (float) $value;
                $payment['recon_hold'] = $value !== null && (float) $value === 0.0;
                $payment['adjustment_by'] = auth()->id();
                $payment['adjustment_at'] = now()->format('Y-m-d H:i:s');
                $data['payments'][$key] = $payment;
                $spk->update(['data' => $data]);
                return response()->json(['success' => true, 'amount' => $value === null ? $original : (float) $value, 'hold' => $payment['recon_hold']]);
            }
            abort(404, 'Payment tidak ditemukan.');
        });
    }
    // approve
    public function signSignature(Request $request, $id)
    {
        $signature = SignatureSpk::findOrFail($id);
        $spk = Spk::findOrFail($signature->spk_id);

        /*
        |--------------------------------------------------------------------------
        | CHECKER 1 (VIVI)
        |--------------------------------------------------------------------------
        */
        if ($request->type === 'checked') {

            if (auth()->id() != $signature->checked_by) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda bukan Checker 1'
                ], 403);
            }

            $signature->update([
                'checked_at' => now(),
                'checked_remark' => $request->remark,
            ]);

            SpkTimeline::create([
                'spk_id' => $spk->id,
                'data' => json_encode([
                    'time' => now()->format('d M Y H:i'),
                    'type' => 'checked',
                    'user' => auth()->user()->name,
                    'remark' => $request->remark,
                ])
            ]);

            return response()->json([
                'success' => true,
                'message' => 'SPK berhasil di-check oleh Checker 1'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | CHECKER 2 (DIDIN)
        |--------------------------------------------------------------------------
        */
        if ($request->type === 'checked_2') {

            if (auth()->id() != $signature->checked_by_2) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda bukan Checker 2'
                ], 403);
            }

            $signature->update([
                'checked_at_2' => now(),
                'checked_2_remark' => $request->remark,
            ]);

            SpkTimeline::create([
                'spk_id' => $spk->id,
                'data' => json_encode([
                    'time' => now()->format('d M Y H:i'),
                    'type' => 'checked_2',
                    'user' => auth()->user()->name,
                    'remark' => $request->remark,
                ])
            ]);

            return response()->json([
                'success' => true,
                'message' => 'SPK berhasil di-check oleh Checker 2'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | APPROVED (MR STANLEY)
        |--------------------------------------------------------------------------
        */
        if ($request->type === 'approved') {

            if (auth()->id() != 191) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya Mr Stanley yang dapat melakukan approval ini'
                ], 403);
            }

            $signature->update([
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'approved_remark' => $request->remark,
            ]);

            $spk->update([
                'status' => 'approved'
            ]);

            SpkTimeline::create([
                'spk_id' => $spk->id,
                'data' => json_encode([
                    'time' => now()->format('d M Y H:i'),
                    'type' => 'approved',
                    'user' => auth()->user()->name,
                    'remark' => $request->remark,
                ])
            ]);

            return response()->json([
                'success' => true,
                'message' => 'SPK berhasil di-approve'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Invalid request'
        ], 400);
    }

    public function notifications()
    {
        $pfis = Po::query()
            ->whereDate(
                'created_at',
                '>=',
                now()->subDays(7)
            )
            ->latest('created_at')
            ->get()
            ->map(function ($pfi) {

                $shipmentDate =
                    $this->parseShipmentDate(
                        $pfi->shipment_date
                    );

                return [
                    'id' => $pfi->id,
                    'order_no' => $pfi->order_no,

                    'shipment_date' => $shipmentDate
                        ? $shipmentDate->format('d/m/Y')
                        : ($pfi->shipment_date ?: '-'),

                    'created_at' => $pfi->created_at
                        ->format('d/m/Y H:i'),
                ];
            });

        return response()->json($pfis);
    }

    /*
    |--------------------------------------------------------------------------
    | FLEXIBLE DATE PARSER
    |--------------------------------------------------------------------------
    */
    private function parseShipmentDate($value)
    {
        if (blank($value)) {
            return null;
        }

        $value = trim($value);

        /*
        |--------------------------------------------------------------------------
        | HAPUS KETERANGAN DALAM KURUNG
        |--------------------------------------------------------------------------
        */

        $value = preg_replace(
            '/\(.*?\)/',
            '',
            $value
        );

        $value = trim($value);

        /*
        |--------------------------------------------------------------------------
        | NORMALISASI BULAN INDONESIA
        |--------------------------------------------------------------------------
        */

        $months = [
            'JANUARI' => 'JANUARY',
            'FEBRUARI' => 'FEBRUARY',
            'MARET' => 'MARCH',
            'APRIL' => 'APRIL',
            'MEI' => 'MAY',
            'JUNI' => 'JUNE',
            'JULI' => 'JULY',
            'AGUSTUS' => 'AUGUST',
            'SEPTEMBER' => 'SEPTEMBER',
            'OKTOBER' => 'OCTOBER',
            'NOVEMBER' => 'NOVEMBER',
            'DESEMBER' => 'DECEMBER',
        ];

        $upper = strtoupper($value);

        foreach ($months as $id => $en) {
            $upper = str_replace(
                $id,
                $en,
                $upper
            );
        }

        $value = $upper;

        /*
        |--------------------------------------------------------------------------
        | COBA PARSE OTOMATIS
        |--------------------------------------------------------------------------
        */

        try {
            return Carbon::parse($value);
        } catch (\Exception $e) {
            //
        }

        /*
        |--------------------------------------------------------------------------
        | FORMAT MANUAL
        |--------------------------------------------------------------------------
        */

        $formats = [
            'd/m/Y',
            'd-m-Y',
            'Y-m-d',
            'd/n/Y',
            'd-n-Y',
            'j/n/Y',
            'j-n-Y',
        ];

        foreach ($formats as $format) {

            try {

                return Carbon::createFromFormat(
                    $format,
                    $value
                );

            } catch (\Exception $e) {
                //
            }
        }

        return null;
    }

    // new
    // finance export 
    public function exportPengajuanSpk($id)
    {
        $saved = PaymentRequestSaved::findOrFail($id);

        return ExportPengajuanSpk::export(
            $saved
        );
    }
    public function exportAllPaymentRequest()
    {
        // dd()
        return ExportAllPaymentRequest::export();
    }
    public function updateBahanBakuKeterangan(Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $transaksi = TransaksiStok::where('id', $request->id)
            ->where('tipe', 'out')
            ->whereNotNull('spk_id')
            ->firstOrFail();

        $transaksi->keterangan = $request->keterangan;
        $transaksi->save();

        return response()->json([
            'success' => true,
            'id' => $transaksi->id,
            'spk_id' => $transaksi->spk_id,
            'keterangan' => $transaksi->keterangan,
        ]);
    }
    public function exportte(int $id): StreamedResponse
    {
        $spreadsheet = PaymentRequestExcelExportHelper::build($id);

        $fileName = 'Payment-Request-' . $id . '-2UP.xlsx';

        return response()->streamDownload(
            function () use ($spreadsheet) {
                try {
                    $writer = new Xlsx($spreadsheet);
                    $writer->save('php://output');
                } finally {
                    $spreadsheet->disconnectWorksheets();
                }
            },
            $fileName,
            [
                'Content-Type' =>
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' =>
                    'max-age=0, no-cache, no-store, must-revalidate',
                'Pragma' => 'public',
            ]
        );
    }
    private function getProductionCode(?string $noSpk): ?string
    {
        if (preg_match('/\/(NWS|NW)(?=\s|\/|-|$)/i', $noSpk ?? '', $match)) {
            return strtoupper($match[1]);
        }

        return null;
    }

    private function authorizeSpkMagicGenerator($spkId): SignatureSpk
    {
        abort_unless(auth()->check(), 401, 'Silakan login terlebih dahulu.');
        Spk::findOrFail($spkId);
        $signature = SignatureSpk::where('spk_id', $spkId)->first();
        abort_unless($signature, 422, 'SPK belum mempunyai data approval.');
        abort_unless(
            (int) $signature->made_by === (int) auth()->id(),
            403,
            'Hanya pembuat SPK (Made By) yang dapat membuat Magic Link.'
        );
        return $signature;
    }

    private function spkMagicRoles(SignatureSpk $signature): array
    {
        $spk = Spk::findOrFail($signature->spk_id);
        $data = is_array($spk->data) ? $spk->data : (json_decode((string) $spk->data, true) ?: []);
        $no = (string) (($data['no_po'] ?? '') . ' ' . ($data['no_spk'] ?? ''));
        $isSpecial = (bool) preg_match('/\bNWS\b|\bNWD\b/i', $no);

        $roles = [
            'made_by' => [
                'label' => 'Made By',
                'user_id' => $signature->made_by,
                'at' => $signature->made_at,
                'type' => null,
            ],
            'checked_by' => [
                'label' => 'Checked By',
                'user_id' => $signature->checked_by,
                'at' => $signature->checked_at,
                'type' => 'checked',
            ],
            'checked_by_2' => [
                'label' => 'Checked By 2',
                'user_id' => $signature->checked_by_2,
                'at' => $signature->checked_at_2,
                'type' => 'checked_2',
            ],
            'approved_by' => [
                'label' => 'Approved By',
                'user_id' => $signature->approved_by ?: 191,
                'at' => $signature->approved_at,
                'type' => 'approved',
            ],
        ];

        if ($isSpecial) {
            unset($roles['checked_by']);
        }
        return $roles;
    }

    public function getSpkMagicApprovers($spk)
    {
        $signature = $this->authorizeSpkMagicGenerator($spk);

        $roles = $this->spkMagicRoles($signature);
        $users = User::whereIn('id', array_values(array_filter(array_column($roles, 'user_id'))))
            ->pluck('name', 'id');
        $approvers = [];

        foreach ($roles as $key => $slot) {
            $id = $slot['user_id'];
            $can = $slot['type'] !== null && !empty($id) && empty($slot['at']);
            // Existing signSignature() restricts final approval to user ID 191.
            if ($slot['type'] === 'approved' && (int) $id !== 191) {
                $can = false;
            }
            $approvers[] = [
                'role' => $key,
                'label' => $slot['label'],
                'user_id' => $id,
                'name' => $id ? ($users[$id] ?? 'User tidak ditemukan') : '-',
                'signed' => !empty($slot['at']),
                'can_generate' => $can && $users->has($id),
            ];
        }

        return response()->json(['success' => true, 'approvers' => $approvers]);
    }

    public function generateSpkMagicLink(Request $request, $spk)
    {
        $signature = $this->authorizeSpkMagicGenerator($spk);
        $input = $request->validate([
            'approval_role' => 'required|in:checked_by,checked_by_2,approved_by',
        ]);

        $roles = $this->spkMagicRoles($signature);
        $role = $input['approval_role'];
        $slot = $roles[$role] ?? null;
        abort_unless($slot && $slot['type'], 422, 'Tahap approval tidak tersedia.');
        abort_unless($slot['user_id'] && !$slot['at'], 422, 'Approver tidak tersedia atau sudah tanda tangan.');
        abort_unless(User::whereKey($slot['user_id'])->exists(), 422, 'Akun approver tidak ditemukan.');
        if ($role === 'approved') {
            abort_unless(
                (int) $slot['user_id'] === 191,
                422,
                'Approver tidak sesuai dengan aturan signSignature() existing.'
            );
        }

        $token = Str::random(64);
        ApprovalMagicLink::create([
            'no_req' => 'SPK-' . $spk,
            'document_type' => 'spk',
            'spk_id' => $spk,
            'approval_role' => $role,
            'user_id' => $slot['user_id'],
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addHours(24),
            'used_at' => null,
            'created_by' => auth()->id(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Magic Link berhasil dibuat.',
            'url' => route('spk.magic.show', ['token' => $token]),
        ]);
    }

    private function resolveSpkMagic(string $token): array
    {
        $magic = ApprovalMagicLink::where('token_hash', hash('sha256', $token))
            ->where('document_type', 'spk')->firstOrFail();
        abort_if(
            $magic->used_at || !$magic->expires_at || now()->greaterThan($magic->expires_at),
            403,
            'Magic Link sudah digunakan atau kedaluwarsa.'
        );

        $signature = SignatureSpk::where('spk_id', $magic->spk_id)->firstOrFail();
        $slot = $this->spkMagicRoles($signature)[$magic->approval_role] ?? null;
        abort_unless(
            $slot && $slot['type'] && !$slot['at']
            && (int) $slot['user_id'] === (int) $magic->user_id,
            403,
            'Approver atau status approval tidak sesuai.'
        );
        return [$magic, $signature, $slot];
    }

    public function showSpkMagicApproval(string $token)
    {
        [$magic, $signature, $slot] = $this->resolveSpkMagic($token);
        $spk = Spk::findOrFail($magic->spk_id);
        $approver = User::findOrFail($magic->user_id);
        $expiredAt = $magic->expires_at;

        return redirect()->route('spk.edit', ['id' => $magic->spk_id, 'approval_token' => $token]);
    }

    public function approveSpkMagic(Request $request, string $token)
    {
        $input = $request->validate(['remark' => 'nullable|string|max:2000']);

        $spkId = DB::transaction(function () use ($token, $input) {
            $magic = ApprovalMagicLink::where('token_hash', hash('sha256', $token))
                ->where('document_type', 'spk')->lockForUpdate()->firstOrFail();

            abort_if(
                $magic->used_at || !$magic->expires_at || now()->greaterThan($magic->expires_at),
                403,
                'Magic Link sudah digunakan atau kedaluwarsa.'
            );

            $signature = SignatureSpk::where('spk_id', $magic->spk_id)
                ->lockForUpdate()->firstOrFail();
            $slot = $this->spkMagicRoles($signature)[$magic->approval_role] ?? null;

            abort_unless(
                $slot && $slot['type'] && empty($slot['at'])
                && (int) $slot['user_id'] === (int) $magic->user_id,
                403,
                'Tahap approval tidak valid atau sudah ditandatangani.'
            );

            $approver = User::findOrFail($magic->user_id);
            $spk = Spk::findOrFail($magic->spk_id);
            $type = $slot['type'];
            $remark = $input['remark'] ?? null;

            // Mengikuti field dan timeline signSignature() existing, tanpa auth session.
            if ($type === 'checked') {
                abort_unless(
                    (int) $signature->checked_by === (int) $approver->id,
                    403,
                    'Checker 1 tidak sesuai.'
                );
                $signature->update(['checked_at' => now(), 'checked_remark' => $remark]);
            } elseif ($type === 'checked_2') {
                abort_unless(
                    (int) $signature->checked_by_2 === (int) $approver->id,
                    403,
                    'Checker 2 tidak sesuai.'
                );
                $signature->update(['checked_at_2' => now(), 'checked_2_remark' => $remark]);
            } elseif ($type === 'approved') {
                // Aturan existing: approval final hanya akun 191.
                abort_unless((int) $approver->id === 191, 403, 'Approver final tidak sesuai.');
                $signature->update([
                    'approved_by' => $approver->id,
                    'approved_at' => now(),
                    'approved_remark' => $remark,
                ]);
                $spk->update(['status' => 'approved']);
            } else {
                abort(422, 'Tipe approval tidak dikenal.');
            }

            SpkTimeline::create([
                'spk_id' => $spk->id,
                'data' => json_encode([
                    'time' => now()->format('d M Y H:i'),
                    'type' => $type,
                    'user' => $approver->name,
                    'remark' => $remark,
                ]),
            ]);

            $magic->update(['used_at' => now()]);
            return $spk->id;
        });

        // URL sesuai permintaan. Route spk.edit masih dilindungi auth:
        // browser tanpa sesi login akan diarahkan ke halaman login.
        return response()->json([
            'success' => true,
            'message' => 'SPK berhasil ditandatangani.',
            'spk_id' => $spkId,
        ], 200);
    }
    public function scanNoSpk(Request $request)
    {
        abort_unless(auth()->check(), 401);
        $scan = $this->scanSpkSequence();
        return response()->json(['success' => true] + $scan);
    }
    private function scanSpkSequence(?int $year = null): array
    {
        $year = $year ?? (int) now()->format('y');
        $prefix = str_pad((string) $year, 2, '0', STR_PAD_LEFT);

        $highest = 0;
        $latestNumber = null;

        Spk::query()
            ->select(['id', 'data'])
            ->chunkById(500, function ($rows) use ($prefix, &$highest, &$latestNumber) {
                foreach ($rows as $row) {
                    $data = is_array($row->data)
                        ? $row->data
                        : json_decode($row->data ?? '{}', true);

                    if (!is_array($data)) {
                        continue;
                    }

                    $number = trim((string) ($data['no_spk'] ?? ''));

                    if (
                        preg_match(
                            '/^' . preg_quote($prefix, '/') . '-(\d+)(?=\/|$)/',
                            $number,
                            $matches
                        )
                    ) {
                        $sequence = (int) $matches[1];

                        if ($sequence > $highest) {
                            $highest = $sequence;
                            $latestNumber = $number;
                        }
                    }
                }
            });

        return [
            'year' => $prefix,
            'last_sequence' => $highest,
            'last_no_spk' => $latestNumber,
            'next_sequence' => $highest + 1,
        ];
    }
    public function pengajuanTomo(Request $request)
    {
        if (!$request->routeIs('png.finishing')) {
            return redirect()->route('png.finishing', ['tab' => $request->routeIs('png.subandi') ? 'subandi' : 'tomo']);
        }
        $tab = $request->query('tab', 'tomo');
        $type = $tab === 'subandi' ? 'SUBANDI' : 'TOMO';
        return view('pages.spk.tomo', compact('type'));
    }

    public function pengajuanTomoData(Request $request)
    {
        return response()->json(DB::table('tomo_submissions')
            ->where('submission_type', $request->routeIs('png.subandi*') ? 'SUBANDI' : 'TOMO')
            ->orderByDesc('id')->limit(2000)->get()->map(function ($row) {
                $row->rows = json_decode($row->points_json ?: '[]', true) ?: [];
                unset($row->points_json);
                return $row;
            }));
    }

    public function pengajuanTomoStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'action' => ['required', 'in:confirm,approve,reject'],
            'review_notes' => ['nullable', 'string', 'max:3000'],
        ]);
        if ($data['action'] === 'reject' && blank($data['review_notes'] ?? null)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['review_notes' => 'Alasan penolakan wajib diisi.']);
        }
        $transitions = [
            'confirm' => ['from' => 'pending', 'to' => 'diproses'],
            'approve' => ['from' => 'diproses', 'to' => 'disetujui'],
            'reject' => ['from' => 'diproses', 'to' => 'ditolak'],
        ];
        $transition = $transitions[$data['action']];
        $affected = DB::table('tomo_submissions')
            ->where('submission_type', $request->routeIs('png.subandi*') ? 'SUBANDI' : 'TOMO')
            ->where('id', $id)->where('status', $transition['from'])
            ->update([
                'status' => $transition['to'],
                'reviewed_at' => now(),
                'review_notes' => $data['review_notes'] ?? null,
                'updated_at' => now(),
            ]);
        if (!$affected) {
            return response()->json(['message' => 'Status sudah berubah atau pengajuan tidak ditemukan. Refresh halaman.'], 409);
        }
        return response()->json(['message' => 'Status berhasil diperbarui.', 'status' => $transition['to']]);
    }

    public function pengajuanTomoPoints()
    {
        return response()->json(DB::table('tomo_points')
            ->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'sort_order', 'is_active']));
    }

    public function pengajuanTomoPointStore(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
        ]);
        $id = DB::table('tomo_points')->insertGetId([
            'name' => trim($data['name']),
            'sort_order' => ((int) DB::table('tomo_points')->max('sort_order')) + 1,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return response()->json(['message' => 'Point ditambahkan.', 'id' => $id], 201);
    }

    public function pengajuanTomoPointUpdate(Request $request, int $id)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999999'],
            'is_active' => ['required', 'boolean'],
        ]);
        $affected = DB::table('tomo_points')->where('id', $id)->update([
            'name' => trim($data['name']),
            'sort_order' => $data['sort_order'],
            'is_active' => $data['is_active'],
            'updated_at' => now(),
        ]);
        if (!$affected)
            return response()->json(['message' => 'Point tidak ditemukan atau tidak berubah.'], 404);
        return response()->json(['message' => 'Point diperbarui.']);
    }
}
