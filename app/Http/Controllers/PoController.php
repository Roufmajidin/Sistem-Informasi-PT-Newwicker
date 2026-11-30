<?php
namespace App\Http\Controllers;

namespace App\Http\Controllers;

use App\Models\Checkpoint;
use App\Models\DetailPo;
use App\Models\InspectSchedule;
use App\Models\Kategori;
use App\Models\Po;
use App\Models\QcReport;
use App\Models\ReportPhoto;
use App\Models\Timeline;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;

class PoController extends Controller
{
    public function index()
    {
        //
        return view('pages.qc.index');
    }
    public function marketing()
    {
        //
        return view('pages.marketing.index');
    }
    public function deletePo($id)
    {
        DB::beginTransaction();

        try {

            $po = Po::findOrFail($id);

            // =========================
            // DELETE DETAIL
            // =========================
            DetailPo::where('po_id', $po->id)
                ->delete();

            // =========================
            // DELETE PO
            // =========================
            $po->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'PO berhasil dihapus',
            ]);

        } catch (\Throwable $e) {

            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);

        }
    }
    /**
     * Show the form for creating a new resource.
     */

    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */

    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */

    public function show(string $id)
    {
        //
        $data = Po::find($id);
        $detailP = DetailPo::where('po_id', $data->id)->get();
        // dd( $detailP );
        $jenis = Kategori::all();

        return view('pages.qc.detail', compact('data', 'detailP', 'jenis'));
    }

    public function convert(Request $request)
    {
        $raw = trim($request->excel_data);
        $raw = str_replace('Ã‚', '', $raw);

        /*
    =====================================
    CSV STYLE PARSER (TAB DELIMITER)
    SUPPORT MULTILINE CELL
    =====================================
    */
        $rows = [];
        $row = [];
        $cell = '';
        $inQuotes = false;

        $len = strlen($raw);

        for ($i = 0; $i < $len; $i++) {

            $char = $raw[$i];

            if ($char === '"') {
                $inQuotes = !$inQuotes;
                continue;
            }

            if ($char === "\t" && !$inQuotes) {
                $row[] = trim($cell);
                $cell = '';
                continue;
            }

            if (($char === "\n" || $char === "\r") && !$inQuotes) {

                if ($cell !== '' || !empty($row)) {
                    $row[] = trim($cell);
                    $rows[] = $row;
                }

                $row = [];
                $cell = '';
                continue;
            }

            $cell .= $char;
        }

        if ($cell !== '') {
            $row[] = trim($cell);
            $rows[] = $row;
        }

        $rows = array_values(array_filter($rows));

        /*
    =====================================
    HEADER 3 LEVEL
    =====================================
    */

        $header1 = $rows[0] ?? [];
        $header2 = $rows[1] ?? [];
        $header3 = $rows[2] ?? [];

        $headers = [];
        $wdhCounter = 0;

        foreach ($header1 as $i => $col1) {

            $h3 = strtolower(trim($header3[$i] ?? ''));

            if (in_array($h3, ['w', 'd', 'h'])) {

                $wdhCounter++;

                if ($wdhCounter <= 3) {
                    $headers[] = "item_$h3";
                } else {
                    $headers[] = "packing_$h3";
                }

                continue;
            }

            $key = strtolower(str_replace([' ', '.', "\n"], '_', $col1));
            $headers[] = $key;
        }

        /*
    =====================================
    DATA
    =====================================
    */

        $items = [];

        for ($r = 3; $r < count($rows); $r++) {

            $cols = $rows[$r];

            // skip bukan item
            if (!isset($cols[0]) || !is_numeric($cols[0])) {
                continue;
            }

            $rowData = [];

            foreach ($headers as $idx => $key) {
                $rowData[$key] = $cols[$idx] ?? null;
            }

            $items[] = $rowData;
        }

        return response()->json([
            'items' => $items,
            'items' => $items,
        ]);
    }
    //  contro
    public function uploadExcel(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xls,xlsx',
        ]);

        $file = $request->file('excel_file');

        // Load spreadsheet
        $spreadsheet = IOFactory::load($file->getPathname());
        $sheet = $spreadsheet->getActiveSheet();

        $rows = [];
        $imagesData = [];

        // --- Ambil gambar embedded ---
        foreach ($sheet->getDrawingCollection() as $drawing) {
            $coords = $drawing->getCoordinates();            // misal B12
            $row = preg_replace('/\D/', '', $coords) - 1; // 0-based index
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(preg_replace('/\d/', '', $coords)) - 1;

            $filename = uniqid('excel_img_') . '.png';
            $path = storage_path('app/public/' . $filename);

            if ($drawing instanceof MemoryDrawing) {
                // Gambar dibuat di memory
                ob_start();
                $renderingFunction = $drawing->getRenderingFunction();
                $renderingFunction($drawing->getImageResource());
                $imageContents = ob_get_contents();
                ob_end_clean();

                file_put_contents($path, $imageContents);

            } elseif ($drawing instanceof Drawing) {
                // Gambar dari file
                $source = $drawing->getPath();
                copy($source, $path);
            }

            // Mapping row-col â†’ URL publik
            $imagesData["$row-$col"] = asset('storage/' . $filename);
        }

        // --- Ambil semua text dari Excel ---
        $highestRow = $sheet->getHighestRow();
        $highestCol = $sheet->getHighestColumn();
        $highestColIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestCol);

        for ($r = 1; $r <= $highestRow; $r++) {
            $rowData = [];
            for ($c = 1; $c <= $highestColIndex; $c++) {
                $cell = $sheet->getCellByColumnAndRow($c, $r);
                $rowData[] = $cell ? $cell->getCalculatedValue() : null;
            }
            $rows[] = $rowData;
        }

        return response()->json([
            'rows' => $rows,
            'images' => $imagesData,
        ]);
    }

    public function saveExcelData(Request $request)
    {
        $company = $request->company;
        $items = $request->items;
        // dd($request->all());

        // Log::info('Start import Excel PO', [
        //     'user_id' => auth()->id(),
        //     'company' => $company,
        // ]);

        if (empty($items)) {
            // Log::warning('Import gagal: items kosong');
            return response()->json(['items' => []]);
        }

        $orderNo = $company['order_no_'] ?? null;
        $companyName = $company['company_name'] ?? null;

        // âœ… VALIDASI DUPLIKAT PO
        $exists = Po::where('order_no', $orderNo)
            ->where('company_name', $companyName)
            ->exists();

        if ($exists) {
            // Log::warning('Duplicate PO detected', [
            //     'order_no' => $orderNo,
            //     'company' => $companyName,
            // ]);

            return response()->json([
                'status' => 'error',
                'message' => 'PO dengan Order No atau Company Profile sudah ada',
            ], 422);
        }

        // ======================
        // SIMPAN PO
        // ======================
        $po = Po::create([
            'order_no' => $orderNo ?? "-",
            'company_name' => $companyName ?? "-",
            'country' => $company['country'] ?? "-",
            'shipment_date' => $company['shipment_date'] ?? "-",
            'packing' => $company['packing'] ?? "-",
            'contact_person' => $company['contact_person'] ?? "-",
        ]);

        // Log::info('PO created', [
        //     'po_id' => $po->id,
        //     'order_no' => $orderNo,
        // ]);

        // ======================
        // NORMALIZE KEY ITEMS
        // ======================
        $normalizeKeys = function ($array) use (&$normalizeKeys) {
            $result = [];
            foreach ($array as $key => $value) {
                $key = preg_replace('/[\s\.\-\/]+/', '_', $key);
                $key = strtolower(preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));
                $result[$key] = is_array($value) ? $normalizeKeys($value) : $value;
            }
            return $result;
        };

        // $items = array_slice($items, 1);

        foreach ($items as $item) {
            DetailPo::create([
                'po_id' => $po->id,
                'detail' => $normalizeKeys($item),
            ]);
        }

        // Log::info('Detail PO inserted', [
        //     'po_id' => $po->id,
        //     'total_items' => count($items),
        // ]);

        // ======================
        // SIMPAN TIMELINE
        // ======================
        Timeline::create([
            'isi' => [
                'remark' => 'Add PFI NW ' . $orderNo,
                'id_po' => $po->id,
                'user_id' => auth()->id() ?? null,
                'timestamp' => now()->toDateTimeString(),
            ],
            'jenis' => 'pfi',
        ]);

        // Log::info('Timeline created', [
        //     'po_id' => $po->id,
        // ]);

        return response()->json([
            'status' => 'success',
            'po_id' => $po->id,
        ]);
    }
    // public function getPoDetail($id)
    // {
    //     $po = Po::findOrFail($id);

    //     $items = DetailPo::where('po_id', $id)->get();

    //     return response()->json([
    //         'po'    => $po,
    //         'items' => $items,
    //     ]);
    // }
    public function getPoDetail($id)
    {
        $po = Po::findOrFail($id);

        $items = DetailPo::where('po_id', $id)
            ->get()
            ->map(function ($item) {

                $detail = $item->detail ?? [];

                /*
                |--------------------------------------------------------------------------
                | NORMALISASI DIMENSION ITEM
                |--------------------------------------------------------------------------
                */

                // -------------------------------------------------
                // W
                // DIMENTION / DIMENSION (CM) → item_w
                // -------------------------------------------------
    
                $dimensionKeys = [
                    'dimention_(cm)',
                    'dimension_(cm)',
                    'dimention',
                    'dimension',
                    'dimention_cm',
                    'dimension_cm',
                ];

                foreach ($dimensionKeys as $key) {

                    if (
                        array_key_exists($key, $detail) &&
                        !array_key_exists('item_w', $detail)
                    ) {
                        $detail['item_w'] = $detail[$key];
                        break;
                    }
                }

                // -------------------------------------------------
                // D → item_d
                // -------------------------------------------------
    
                if (
                    array_key_exists('d', $detail) &&
                    !array_key_exists('item_d', $detail)
                ) {
                    $detail['item_d'] = $detail['d'];
                }

                // -------------------------------------------------
                // H → item_h
                // -------------------------------------------------
    
                if (
                    array_key_exists('h', $detail) &&
                    !array_key_exists('item_h', $detail)
                ) {
                    $detail['item_h'] = $detail['h'];
                }

                /*
                |--------------------------------------------------------------------------
                | HAPUS KEY LAMA
                |--------------------------------------------------------------------------
                */

                foreach ($dimensionKeys as $key) {
                    unset($detail[$key]);
                }

                unset(
                    $detail['d'],
                    $detail['h']
                );

                /*
                |--------------------------------------------------------------------------
                | SET DETAIL HASIL NORMALISASI
                |--------------------------------------------------------------------------
                */

                $item->detail = $detail;

                return $item;
            });

        return response()->json([
            'po' => $po,
            'items' => $items,
        ]);
    }

    public function searchReleaseOrder(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'type' => ['nullable', 'in:NW,NWS'],
        ]);

        $keyword = trim((string) $request->query('q', ''));

        if ($keyword === '') {
            return response()->json([
                'success' => true,
                'total_po' => 0,
                'data' => [],
            ]);
        }

        // Partial search, case-insensitive.
        // Contoh: "alina" cocok dengan "Alina Bench".
        $like = '%' . addcslashes(
            mb_strtolower($keyword, 'UTF-8'),
            '%_\\'
        ) . '%';

        // Key JSON yang akan dicari.
        $searchFields = [
            'nw_description',
            "buyer's_description",
            'description',
            'article_code',
            'article_nr_',
            'nw_code',
        ];

        /*
        |--------------------------------------------------------------------------
        | MATCH DETAIL PO
        |--------------------------------------------------------------------------
        | Cari keyword pada keenam key JSON.
        | Menggunakan JSON_EXTRACT agar key dengan apostrof
        | seperti buyer's_description tetap terbaca.
        */
        $match = function ($query) use ($like, $searchFields) {
            $query->where(function ($subQuery) use ($like, $searchFields) {

                foreach ($searchFields as $field) {
                    $jsonPath = '$."' . $field . '"';

                    $subQuery->orWhereRaw(
                        "LOWER(JSON_UNQUOTE(JSON_EXTRACT(`detail`, ?))) LIKE ?",
                        [$jsonPath, $like]
                    );
                }

            });
        };

        /*
        |--------------------------------------------------------------------------
        | FIND MATCHED PO
        |--------------------------------------------------------------------------
        */
        $pos = \App\Models\Po::query()
            ->whereHas('details', $match)
            ->orderByDesc('id')
            ->get(['id']);

        $ids = $pos->pluck('id');

        if ($ids->isEmpty()) {
            return response()->json([
                'success' => true,
                'total_po' => 0,
                'data' => [],
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | GET MATCHED DETAIL
        |--------------------------------------------------------------------------
        */
        $details = \App\Models\DetailPo::query()
            ->whereIn('po_id', $ids)
            ->where($match)
            ->get(['id', 'po_id', 'detail'])
            ->groupBy('po_id');

        /*
        |--------------------------------------------------------------------------
        | FORMAT RESPONSE
        |--------------------------------------------------------------------------
        */
        $data = $pos->map(function ($po) use ($details) {

            $items = $details->get($po->id, collect());

            return [
                'id' => $po->id,
                'matched_count' => $items->count(),

                'matched_items' => $items->map(function ($item) {

                    $d = $item->detail ?? [];

                    return [
                        'id' => $item->id,

                        'description' =>
                            $d['description'] ?? '-',

                        'nw_description' =>
                            $d['nw_description'] ?? '-',

                        'buyers_description' =>
                            $d["buyer's_description"] ?? '-',

                        'article_code' =>
                            $d['article_code']
                            ?? $d['article_nr_']
                            ?? $d['nw_code']
                            ?? '-',

                        'article_nr_' =>
                            $d['article_nr_'] ?? '-',

                        'nw_code' =>
                            $d['nw_code'] ?? '-',

                        'qty' =>
                            $d['qty'] ?? '-',
                    ];

                })->values(),
            ];

        })->values();

        return response()->json([
            'success' => true,
            'total_po' => $data->count(),
            'data' => $data,
        ]);
    }



    public function addDetailItem(Request $request)
    {
        $user = auth()->user();

        if (!$user || strtolower((string) $user->name) !== 'rodiyah') {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada akses',
            ], 403);
        }

        $request->validate([
            'po_id' => ['required', 'integer', 'exists:po,id'],
            'detail' => ['required', 'array'],
        ]);

        $normalizeKeys = function ($array) use (&$normalizeKeys) {
            $result = [];

            foreach ($array as $key => $value) {
                $key = preg_replace('/[\s\.\-\/]+/', '_', $key);
                $key = strtolower(preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));

                if ($key === 'act') {
                    continue;
                }

                $result[$key] = is_array($value)
                    ? $normalizeKeys($value)
                    : $value;
            }

            return $result;
        };

        $detail = $normalizeKeys($request->input('detail', []));

        if (empty($detail)) {
            return response()->json([
                'success' => false,
                'message' => 'Detail item kosong',
            ], 422);
        }

        DB::beginTransaction();

        try {
            $item = DetailPo::create([
                'po_id' => $request->integer('po_id'),
                'detail' => $detail,
                'updated_by' => [
                    [
                        'user_id' => Auth::id(),
                        'timestamp' => now()->toDateTimeString(),
                        'remark' => 'Add PFI item',
                    ]
                ],
            ]);

            Timeline::create([
                'isi' => [
                    'remark' => 'Add PFI Item: ' . ($detail['description'] ?? ($detail['article_nr_'] ?? 'New Item')),
                    'user_id' => Auth::id(),
                    'timestamp' => now()->toDateTimeString(),
                    'po_id' => $item->po_id,
                    'article_nr' => $detail['article_nr_'] ?? null,
                    'detail_id' => $item->id,
                ],
                'jenis' => 'add pfi item',
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Item berhasil ditambahkan',
                'item' => $item,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            // Log::error('Gagal menambah PFI item', [
            //     'user_id' => Auth::id(),
            //     'po_id' => $request->input('po_id'),
            //     'error' => $e->getMessage(),
            // ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menambah item: ' . $e->getMessage(),
            ], 500);
        }
    }
    public function uploadDetailImage(Request $request)
    {
        $user = auth()->user();

        if (!$user || strtolower((string) $user->name) !== 'rodiyah') {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada akses',
            ], 403);
        }

        $request->validate([
            'image' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,gif,webp',
                'max:10240',
            ],
        ]);

        try {
            $file = $request->file('image');

            $extension = strtolower(
                $file->getClientOriginalExtension() ?: 'png'
            );

            $filename = uniqid('excel_img_') . '.' . $extension;

            // storage/app/public/
            $file->move(
                storage_path('app/public'),
                $filename
            );

            return response()->json([
                'success' => true,

                // Contoh:
                // https://newwicker.id/storage/excel_img_6a4627ecb0909.png
                'url' => asset('storage/' . $filename),

                'path' => $filename,
            ]);

        } catch (\Throwable $e) {

            // Log::error('Gagal upload foto PFI item', [
            //     'user_id' => Auth::id(),
            //     'error' => $e->getMessage(),
            // ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal upload gambar: ' . $e->getMessage(),
            ], 500);
        }
    }

    // updaye row
    public function updateItemBulk(Request $request)
    {
        $items = $request->input('items', []);

        if (!is_array($items)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid payload',
            ], 422);
        }

        foreach ($items as $row) {
            if (!isset($row['id'])) {
                continue;
            }

            $item = DetailPo::find($row['id']);
            if (!$item) {
                continue;
            }

            $oldDetail = $item->detail ?? [];
            $newDetail = $row['detail'] ?? [];

            $changedFields = [];

            // ================= DETECT CHANGE =================
            foreach ($newDetail as $key => $value) {
                if ($value === '') {
                    $value = null;
                }

                if (in_array($key, ['qty', 'cbm', 'total_cbm', 'value_in_usd', 'fob_jakarta_in_usd'])) {
                    $value = is_numeric($value) ? (float) $value : 0;
                }

                $oldValue = $oldDetail[$key] ?? null;
                if ($oldValue != $value) {
                    $changedFields[] = "$key ($oldValue â†’ $value)";
                }

                $newDetail[$key] = $value;
            }

            // ================= MERGE =================
            $merged = array_merge($oldDetail, $newDetail);

            if (empty($changedFields)) {
                continue;
            }

            // ================= HISTORY UPDATED_BY =================
            $history = $item->updated_by ?? [];

            if (!is_array($history) || isset($history['user_id'])) {
                $history = [$history];
            }

            $history[] = [
                'user_id' => Auth::id(),
                'timestamp' => now()->toDateTimeString(),
                'remark' => 'change: ' . implode(', ', $changedFields),
            ];

            // ================= UPDATE =================
            $item->update([
                'detail' => $merged,
                'updated_by' => $history,
            ]);

            // ================= SIMPAN TIMELINE =================
            Timeline::create([
                'isi' => [
                    'remark' => 'Edit PFI: ' . implode(', ', $changedFields),
                    'user_id' => Auth::id(),
                    'timestamp' => now()->toDateTimeString(),
                    'po_id' => $item->po_id,
                    'article_nr' => $item->detail['article_nr_'] ?? null,
                ],
                'jenis' => 'edit pfi',
            ]);
        }

        return response()->json([
            'success' => true,
        ]);
    }

    public function poList()
    {
        $pos = Po::latest()->get();
        // dd( $pos );
        return response()->json($pos);
    }


    public function ajaxPoList(\Illuminate\Http\Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $type = strtoupper(trim((string) $request->query('type', '')));
        $sort = $request->query('sort') === 'asc' ? 'asc' : 'desc';
        $tab = $request->query('tab', 'release_order');

        $applyType = static function ($builder) use ($type) {
            if ($type === 'NWS') {
                $builder->where('order_no', 'LIKE', 'NWS%');
            } elseif ($type === 'NW') {
                $builder->where('order_no', 'LIKE', 'NW%')
                    ->where('order_no', 'NOT LIKE', 'NWS%');
            }
            return $builder;
        };

        $applySearch = static function ($builder) use ($q) {
            if ($q !== '') {
                $builder->where(function ($sub) use ($q) {
                    $sub->where('order_no', 'LIKE', '%' . $q . '%')
                        ->orWhere('company_name', 'LIKE', '%' . $q . '%');
                });
            }
            return $builder;
        };

        $applyShipped = static function ($builder) {
            return $builder->whereNotNull('act_ship')
                ->whereRaw("CAST(act_ship AS CHAR) NOT LIKE '0000-00-00%'");
        };

        if ($request->boolean('counts')) {
            $base = $applySearch($applyType(\App\Models\Po::query()));
            return response()->json([
                'release_order' => (clone $base)->count(),
                'has_shipment' => $applyShipped(clone $base)->count(),
            ]);
        }

        // Tidak memilih remark: kolom tersebut tidak ada di tabel po.
        $columns = [
            'id',
            'order_no',
            'company_name',
            'country',
            'release_date',
            'shipment_date',
            'act_ship',
            'status',
            'value',
            'cont_numb',
            'do_released',
        ];
        $email = strtolower(trim((string) (auth()->user()->email ?? '')));
        $localPart = explode('@', $email)[0];
        if (in_array($localPart, ['office', 'info', 'sales'], true)) {
            $columns[] = 'agreement_buyers_date';
        }

        $query = $applySearch($applyType(\App\Models\Po::query()->select($columns)));
        if ($tab === 'has_shipment') {
            $applyShipped($query);
        }

        $pos = $query->orderBy('order_no', $sort)->limit(100)->get();
        // Frontend lama mengharapkan property remark; kosongkan tanpa SQL SELECT.
        $pos->each(function ($po) {
            $po->setAttribute('remark', '');
        });
        return response()->json($pos);
    }



    public function ajaxPo(Request $request)
    {
        $q = $request->q;

        $pos = Po::query()
            ->when($q, function ($query) use ($q) {
                $query->where('order_no', 'like', "%{$q}%")
                    ->orWhere('company_name', 'like', "%{$q}%");
            })
            ->latest()
            ->limit(50)
            ->get();

        return response()->json($pos);
    }

    // public function cek($id)
    // {
    //     $report = QcReport::create([
    //         'check_point_id' => 1,
    //         'remark'         => 'OK',
    //         'po_id'          => $id,
    //         'detail_po_id'   => 7,
    //     ]);

    //     $report->photos()->create([
    //         'keterangan' => 'Foto rangka depan',
    //         'path'       => 'uploads/qc/photo1.jpg',
    //     ]);

    // }
    // for api

    public function getPo()
    {
        $userId = auth()->id();

        $pos = Po::with('details')->get();

        $detailPoIds = $pos->pluck('details')->flatten()->pluck('id');

        $inspectionSchedules = InspectSchedule::with('kategori')
            ->whereIn('detail_po_id', $detailPoIds)
            ->where('user_id', $userId)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $pos,
            'inspection_schedules' => $inspectionSchedules,
        ]);
    }
    //
    public function getTimeline()
    {
        $timeline = Timeline::orderBy('created_at', 'desc')->get();

        // Ambil semua user_id dari isi
        $userIds = $timeline
            ->pluck('isi.user_id')
            ->filter()
            ->unique()
            ->values();

        // Ambil user sekaligus (hindari N+1)
        $users = \App\Models\User::whereIn('id', $userIds)->get()->keyBy('id');

        // Inject user ke tiap timeline
        $timeline->transform(function ($item) use ($users) {
            $userId = $item->isi['user_id'] ?? null;
            $item->user = $userId && isset($users[$userId])
                ? $users[$userId]
                : null;

            return $item;
        });

        return response()->json($timeline);
    }

    public function getInspect()
    {

    }

    public function getData(string $kategoriName, string $detailPoId, string $poId)
    {
        // $poId = 7;

        /* ===============================
       KATEGORI
    =============================== */
        $kategori = Kategori::where('kategori', $kategoriName)->firstOrFail();

        /* ===============================
       CHECKPOINT SESUAI KATEGORI
    =============================== */
        $checkpoints = Checkpoint::where('kategori_id', $kategori->id)->get();
        $checkpointIds = $checkpoints->pluck('id');

        /* ===============================
       QC REPORT + RELASI
    =============================== */
        $qcReports = QcReport::with([
            'inspectSchedule:id,po_id,detail_po_id,batch,jumlah_inspect,tanggal_inspect,user_id',
            'photos:id,qc_report_id,keterangan,path',
            'checkpoint:id,name',
        ])
            ->where('po_id', $poId)
            ->where('detail_po_id', $detailPoId)
            ->whereIn('check_point_id', $checkpointIds)
            ->get();

        /* ===============================
       GROUP PER BATCH
    =============================== */
        $batches = [];

        foreach ($qcReports as $report) {

            $schedule = $report->inspectSchedule;
            if (!$schedule) {
                continue;
            }

            $batchKey = 'Batch ' . $schedule->batch;

            if (!isset($batches[$batchKey])) {

                $batches[$batchKey] = [
                    'batch_ke' => $schedule->batch,
                    'tanggal' => $schedule->tanggal_inspect,
                    'jumlah_inspect' => $schedule->jumlah_inspect,
                    'jenis' => $kategori->kategori,
                    'inspector' => User::find($schedule->user_id)->name ?? 'N/A',
                    'checkpoints' => [],
                ];
            }

            $batches[$batchKey]['checkpoints'][$report->checkpoint->name] = [
                'size' => $report->size,
                'remark' => $report->remark,
                'photos' => $report->photos->map(function ($p) {
                    return [
                        'keterangan' => $p->keterangan,
                        'path' => $p->path,
                    ];
                })->values(),
            ];
        }

        return response()->json([
            'kategori' => $kategori->kategori,
            'po_id' => $poId,
            'detail_po_id' => $detailPoId,
            'batches' => $batches,
        ]);
    }

    public function insertDummy(string $kategoriName)
    {
        $po_id = 7;
        $detail_po_id = 23;

        /* ===============================
       AMBIL KATEGORI
    =============================== */
        $kategori = Kategori::where('kategori', $kategoriName)->firstOrFail();

        /* ===============================
       CHECKPOINT SESUAI KATEGORI
    =============================== */
        $checkpoints = Checkpoint::where('kategori_id', $kategori->id)->pluck('id');

        if ($checkpoints->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Checkpoint untuk kategori ini belum ada',
            ], 400);
        }

        /* ===============================
       AMBIL QTY PO
    =============================== */
        $detailPo = DetailPo::findOrFail($detail_po_id);
        $detail = $detailPo->detail;

        $qtyDetail = (int) ($detail['qty'] ?? 0);

        if ($qtyDetail <= 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Qty pada detail_po tidak valid',
            ], 400);
        }

        /* ===============================
       HITUNG TOTAL INSPECT PER KATEGORI ðŸ”¥
    =============================== */
        $totalInspect = InspectSchedule::where('detail_po_id', $detail_po_id)
            ->where('kategori_id', $kategori->id)
            ->sum('jumlah_inspect');

        if ($totalInspect >= $qtyDetail) {
            return response()->json([
                'status' => 'error',
                'message' => "Inspect kategori {$kategoriName} sudah memenuhi qty PO",
            ], 400);
        }

        $sisaQty = $qtyDetail - $totalInspect;
        $jumlahInspectBatch = min(10, $sisaQty); // simulasi

        DB::beginTransaction();

        try {

            /* ===============================
           BATCH KE (PER KATEGORI ðŸ”¥)
        =============================== */
            $batchKe = InspectSchedule::where('detail_po_id', $detail_po_id)
                ->where('kategori_id', $kategori->id)
                ->count() + 1;

            /* ===============================
           INSPECT SCHEDULE
        =============================== */
            $inspectSchedule = InspectSchedule::create([
                'po_id' => $po_id,
                'detail_po_id' => $detail_po_id,
                'kategori_id' => $kategori->id,
                'batch' => $batchKe,
                'jumlah_inspect' => $jumlahInspectBatch,
                'tanggal_inspect' => now()->toDateString(),
                'user_id' => 1,
            ]);

            /* ===============================
           QC REPORT + PHOTO
        =============================== */
            $remarks = [
                'OK',
                'Minor defect',
                'Aktual lebih 2 cm',
                'Tidak sesuai drawing',
                'Perlu koreksi',
            ];

            foreach ($checkpoints as $checkpointId) {

                $qcReport = QcReport::create([
                    'inspect_schedule_id' => $inspectSchedule->id,
                    'check_point_id' => $checkpointId,
                    'po_id' => $po_id,
                    'detail_po_id' => $detail_po_id,
                    'size' => rand(30, 120),
                    'remark' => $remarks[array_rand($remarks)],
                ]);

                foreach (range(1, rand(1, 3)) as $i) {
                    ReportPhoto::create([
                        'qc_report_id' => $qcReport->id,
                        'keterangan' => "Foto {$kategoriName} batch {$batchKe}",
                        'path' => 'uploads/qc/' . Str::random(12) . '.jpg',
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'kategori' => $kategoriName,
                'batch' => $batchKe,
                'inspect_batch' => $jumlahInspectBatch,
                'total_inspect' => $totalInspect + $jumlahInspectBatch,
                'qty_po' => $qtyDetail,
                'message' => 'Batch inspect berhasil ditambahkan',
            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    public function getCheckpointData(string $kategoriName)
    {
        $kategori = Kategori::where('kategori', $kategoriName)->firstOrFail();

        $checkpoints = Checkpoint::where('kategori_id', $kategori->id)->get();

        return response()->json([
            'status' => 'success',
            'kategori' => $kategoriName,
            'checkpoints' => $checkpoints,
        ]);
    }
    public function insertInspection(string $kategoriName, Request $request)
    {
        $po_id = $request->po_id;
        $detail_po_id = $request->detail_po_id;
        $qty_inspection = $request->qty_inspction;

        /* ===============================
       AMBIL KATEGORI
    =============================== */
        $kategori = Kategori::where('kategori', $kategoriName)->firstOrFail();

        /* ===============================
       CHECKPOINT SESUAI KATEGORI
    =============================== */
        $checkpoints = Checkpoint::where('kategori_id', $kategori->id)->pluck('id');

        if ($checkpoints->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Checkpoint untuk kategori ini belum ada',
            ], 400);
        }

        /* ===============================
       AMBIL QTY PO
    =============================== */
        $detailPo = DetailPo::findOrFail($detail_po_id);
        $detail = $detailPo->detail;

        $qtyDetail = (int) ($detail['qty'] ?? 0);

        if ($qtyDetail <= 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Qty pada detail_po tidak valid',
            ], 400);
        }

        /* ===============================
       HITUNG TOTAL INSPECT
    =============================== */
        $totalInspect = InspectSchedule::where('detail_po_id', $detail_po_id)
            ->where('kategori_id', $kategori->id)
            ->sum('jumlah_inspect');

        if ($totalInspect >= $qtyDetail) {
            return response()->json([
                'status' => 'error',
                'message' => "Inspect kategori {$kategoriName} sudah memenuhi qty PO",
            ], 400);
        }

        $sisaQty = $qtyDetail - $totalInspect;
        $jumlahInspectBatch = min($qty_inspection, $sisaQty);

        DB::beginTransaction();

        try {

            /* ===============================
           BATCH KE
        =============================== */
            $batchKe = InspectSchedule::where('detail_po_id', $detail_po_id)
                ->where('kategori_id', $kategori->id)
                ->count() + 1;

            /* ===============================
           INSPECT SCHEDULE
        =============================== */
            $inspectSchedule = InspectSchedule::create([
                'po_id' => $po_id,
                'detail_po_id' => $detail_po_id,
                'kategori_id' => $kategori->id,
                'batch' => $batchKe,
                'jumlah_inspect' => $jumlahInspectBatch,
                'tanggal_inspect' => now()->toDateString(),
                'user_id' => auth()->id() ?? 1,
            ]);

            /* ===============================
           QC REPORT + PHOTO
        =============================== */
            $remarks = [
                'OK',
                'Minor defect',
                'Aktual lebih 2 cm',
                'Tidak sesuai drawing',
                'Perlu koreksi',
            ];

            foreach ($checkpoints as $checkpointId) {

                $qcReport = QcReport::create([
                    'inspect_schedule_id' => $inspectSchedule->id,
                    'check_point_id' => $checkpointId,
                    'po_id' => $po_id,
                    'detail_po_id' => $detail_po_id,
                    'size' => rand(30, 120),
                    'remark' => $remarks[array_rand($remarks)],
                ]);

                /* ===============================
               UPLOAD FOTO (SERVICE)
            =============================== */
                if ($request->hasFile("photos.$checkpointId")) {

                    foreach ($request->file("photos.$checkpointId") as $file) {

                        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();

                        $path = $file->storeAs(
                            'uploads/qc',
                            $filename,
                            'public'
                        );

                        ReportPhoto::create([
                            'qc_report_id' => $qcReport->id,
                            'keterangan' => "Foto {$kategoriName} batch {$batchKe}",
                            'path' => $path,
                        ]);
                    }
                }
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'kategori' => $kategoriName,
                'batch' => $batchKe,
                'inspect_batch' => $jumlahInspectBatch,
                'total_inspect' => $totalInspect + $jumlahInspectBatch,
                'qty_po' => $qtyDetail,
                'message' => 'Batch inspect berhasil ditambahkan',
            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    // update
    public function updatePoField(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:po,id',
            'field' => 'required|string',
            'value' => 'nullable',
        ]);

        // Daftar field lama tetap dipertahankan.
        $allowed = [
            'order_no',
            'company_name',
            'country',
            'release_date',
            'shipment_date',
            'act_ship',
            'value',
            'cont_numb',
            'do_released',
            'remark',
            'category',
            'agreement_buyers_date',
        ];

        $field = (string) $request->input('field');

        if (!in_array($field, $allowed, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Field tidak diizinkan',
            ], 422);
        }

        // Pembatasan akses field Agreement Buyers Date di sisi server.
        $email = strtolower(trim((string) optional($request->user())->email));
        $emailLocal = explode('@', $email)[0];
        $canAccessAgreement = in_array($emailLocal, ['office', 'info', 'sales'], true);

        if ($field === 'agreement_buyers_date' && !$canAccessAgreement) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak memiliki akses ke Agreement Buyers Date',
            ], 403);
        }

        if (in_array($field, ['release_date', 'shipment_date', 'act_ship', 'agreement_buyers_date'], true)) {
            $request->validate([
                'value' => 'nullable|date_format:Y-m-d',
            ]);
        }

        $po = Po::findOrFail($request->input('id'));
        $value = $request->input('value');

        // Untuk input date kosong, simpan NULL agar status dan filter konsisten.
        if (
            in_array($field, ['release_date', 'shipment_date', 'act_ship', 'agreement_buyers_date'], true)
            && ($value === '' || $value === null)
        ) {
            $value = null;
        }

        $po->{$field} = $value;

        // Status diturunkan otomatis dari Actual Shipment; tidak perlu diedit manual.
        // Sinkronkan juga ketika field lain diperbarui agar data lama tetap konsisten.
        $actualShip = trim((string) $po->act_ship);
        $hasShipped = $actualShip !== '' && $actualShip !== '-' && !str_starts_with($actualShip, '0000-00-00');
        $po->status = $hasShipped ? 'SHIPPED' : 'OUTSTANDING';

        $po->save();

        return response()->json([
            'success' => true,
            'message' => 'Data berhasil disimpan',
            'status' => $po->status,
            'act_ship' => $po->act_ship,
        ]);
    }


}
