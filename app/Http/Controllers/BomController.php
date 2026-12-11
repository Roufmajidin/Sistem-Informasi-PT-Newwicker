<?php



namespace App\Http\Controllers;



use App\Exports\BomExport;

use App\Imports\BomImport;

use App\Models\Bom;

use App\Models\BomGroup;

use App\Models\BomGroupSubPrice;

use App\Models\BomItem;

use App\Models\BomSummary;

use App\Models\DetailPo;

use App\Models\MaterialFinishing;

use App\Models\MaterialPrice;

use App\Models\Spk;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Log;

use Illuminate\Support\Facades\Storage;

use Illuminate\Support\Str;

use Maatwebsite\Excel\Facades\Excel;

use PhpOffice\PhpSpreadsheet\Writer\Xlsx;



class BomController extends Controller
{

    public function import(Request $request)
    {

        $request->validate([

            'file' => 'required|mimes:xlsx,xls',

        ]);



        Excel::import(new BomImport, $request->file('file'));



        return back()->with('success', 'Import berhasil!');

    }



    public function index()
    {

        $materialPrices = MaterialPrice::latest()->get();



        $materialFinishings = MaterialFinishing::latest()->get();

        // Belum release

        $boms = Bom::whereNull('released_date')

            ->latest()

            ->get();



        // Sudah release

        $boms_released = Bom::whereNotNull('released_date')

            ->latest()

            ->get();



        $materials =

            MaterialPrice::select(

                'id',

                'nama_material as nama',

                'harga'

            )

                ->get()

                ->map(function ($row) {



                    $row->jenis = 'Material';

                    $row->type = 'material_price';



                    return $row;

                });



        $finishings =

            MaterialFinishing::select(

                'id',

                'nama'

            )

                ->get()

                ->map(function ($row) {



                    $row->jenis = 'Finishing';

                    $row->type = 'material_finishing';



                    return $row;

                });



        $masterMaterials =

            collect()

                ->concat($materials)

                ->concat($finishings)

                ->values();



        // dd(

        //      count($masterMaterials),

        //     //  count($masterMaterials)

        // );

        return view(

            'pages.bom.index',

            compact(

                'materialPrices',

                'materialFinishings',

                'masterMaterials',

                'boms',

                'boms_released'

            )

        );

    }



    public function bulkStore(Request $request)
    {

        $rows = explode("\n", trim($request->materials));



        foreach ($rows as $row) {



            $row = trim($row);



            if (empty($row)) {

                continue;

            }



            $cols = array_map('trim', explode(',', $row));



            MaterialPrice::create([

                'nama_material' => $cols[0] ?? '',

                'harga' => $cols[1] ?? 0,

                'satuan' => $cols[2] ?? null,

            ]);

        }



        return response()->json([

            'success' => true,

            'message' => 'Material berhasil disimpan',

        ]);

    }



    public function destroy($id)
    {

        MaterialPrice::findOrFail($id)->delete();



        return response()->json([

            'success' => true,

        ]);

    }



    public function update(Request $request, $id)
    {

        $material = MaterialPrice::findOrFail($id);



        $material->update([

            'nama_material' => $request->nama_material,

            'harga' => $request->harga,

            'satuan' => $request->satuan,

        ]);



        return response()->json([

            'success' => true,

        ]);

    }

    public function bulkStored(Request $request)
    {

        $rows = explode("\n", trim($request->materials));



        $lastMaterial = null;



        foreach ($rows as $row) {



            $row = trim($row);



            if (empty($row)) {

                continue;

            }



            $cols = array_map('trim', explode(',', $row));



            $lastMaterial = MaterialPrice::create([

                'nama_material' => $cols[0] ?? '',

                'harga' => $cols[1] ?? 0,

                'satuan' => $cols[2] ?? null,

            ]);

        }



        return response()->json([

            'success' => true,

            'message' => 'Material berhasil disimpan',

            'material' => $lastMaterial

        ]);

    }

    // finishsing

    public function bulkStoreFinishing(Request $request)
    {

        $rows = explode("\n", trim($request->materials));



        foreach ($rows as $row) {



            $cols = array_map(

                'trim',

                explode(',', $row)

            );



            MaterialFinishing::create([



                'nama' => $cols[0] ?? '',



                'jenis_propan' => $cols[1] ?? 0,



                'jenis_diva' => $cols[2] ?? 0,



                'jenis_warna_prima' => $cols[3] ?? 0,



                'jenis_legenda' => $cols[4] ?? 0,



            ]);

        }



        return response()->json([

            'success' => true,

        ]);

    }



    public function updateFinishing(Request $request, $id)
    {

        $finishing = MaterialFinishing::findOrFail($id);



        $column = $request->column;



        $allowed = [

            'nama',

            'jenis_propan',

            'jenis_diva',

            'jenis_warna_prima',

            'jenis_legenda',

        ];



        if (!in_array($column, $allowed)) {

            return response()->json([

                'success' => false,

                'message' => 'Column tidak valid',

            ], 422);

        }



        $finishing->$column = $request->value;

        $finishing->save();



        return response()->json([

            'success' => true,

            'message' => 'Data berhasil diupdate',

        ]);

    }



    public function destroyFinishing($id)
    {

        $finishing = MaterialFinishing::findOrFail($id);



        $finishing->delete();



        return response()->json([

            'success' => true,

            'message' => 'Data berhasil dihapus',

        ]);

    }



    // save bom

    public function store(Request $request)
    {

        $request->validate(\App\Models\BomTimbangan::rules());
        $timbanganNew = [];
        $timbanganOld = [];
        DB::beginTransaction();



        try {



            $data = json_decode(

                $request->bom,

                true

            );



            $image = null;



            if ($request->hasFile('image')) {



                $image = $request

                    ->file('image')

                    ->store(

                        'bom',

                        'public'

                    );

            }

            $bom =

                Bom::create([



                    'name' => $data['name'],



                    'article_number' => $data['article_number'],

                    'panjang' => $data['panjang'] ?? null,



                    'lebar' => $data['lebar'] ?? null,



                    'tinggi' => $data['tinggi'] ?? null,



                    'carton_panjang' => $data['carton_panjang'] ?? null,



                    'carton_lebar' => $data['carton_lebar'] ?? null,



                    'carton_tinggi' => $data['carton_tinggi'] ?? null,



                    'loadability_pcs' => $data['loadability_pcs'] ?? null,



                    'loadability_cbm' => $data['loadability_cbm'] ?? null,

                    'image' => $image,



                ]);



            foreach (

                $data['groups'] as $groupData

            ) {

                $subPrices = $groupData['sub_prices'] ?? [];



                // ==========================

                // SUB HARGA UTAMA

                // ==========================

                $mainSub = $subPrices[0] ?? null;



                $group = BomGroup::create([



                    'bom_id' => $bom->id,



                    'name' => $groupData['name'],



                    'name_sub' => $mainSub['name'] ?? null,



                    'harga_sub' => $mainSub['price'] ?? 0,



                ]);



                // ==========================

                // SUB HARGA TAMBAHAN

                // ==========================

                foreach (array_slice($subPrices, 1) as $i => $subPrice) {



                    BomGroupSubPrice::create([



                        'group_id' => $group->id,



                        'name' => $subPrice['name'] ?? '',



                        'price' => $subPrice['price'] ?? 0,



                        'sort' => $i,



                    ]);



                }



                foreach (

                    $groupData['items'] as $item

                ) {



                    BomItem::create([



                        'group_id' => $group->id,



                        'name' => $item['name'],



                        'qty' => $item['qty'],



                        'unit' => $item['unit'],



                        'notes' => $item['notes'],

                        'harga' => $item['price'] ?? null,



                        'parent_id' => null,



                        'level' => 1,



                    ]);



                }



            }

            foreach ($data['summaries'] ?? [] as $summary) {



                BomSummary::create([



                    'bom_id' => $bom->id,



                    'name' => $summary['name'] ?? '',



                    'remark' => $summary['remark'] ?? '',



                    'qty' => $summary['qty'] ?? 0,



                    'price' => $summary['price'] ?? 0,



                    'total' => $summary['total'] ?? 0,



                ]);



            }

            \App\Models\BomTimbangan::syncPhotos($bom, $request, $timbanganNew, $timbanganOld);
            DB::commit();
            \App\Models\BomTimbangan::cleanup($timbanganOld);



            return response()->json([

                'success' => true,

            ]);



        } catch (\Exception $e) {



            DB::rollBack();
            \App\Models\BomTimbangan::cleanup($timbanganNew);



            return response()->json([

                'success' => false,

                'message' => $e->getMessage(),

            ], 500);



        }

    }



    public function show($id)
    {

        // dd($id);

        $start = microtime(true);



        // Log::info("========== BOM SHOW START : {$id} ==========");



        // ======================================================

        // Load BOM

        // ======================================================

        $timer = microtime(true);



        $bom = Bom::with([

            'groups.items',

            'summaries',

            'groups.subPrices',

        ])->findOrFail($id);

        //         dd(

        //     $bom->groups->map(function ($g) {

        //         return [

        //             'group_id' => $g->id,

        //             'group_name' => $g->name,

        //             'subPrices' => $g->subPrices,

        //         ];

        //     })

        // );

        // Log::info('1. Load BOM : ' . round((microtime(true) - $timer) * 1000, 2) . ' ms');



        // ======================================================

        // Material Price

        // ======================================================

        $timer = microtime(true);



        $materialPrices = MaterialPrice::all();



        // Log::info('2. MaterialPrice::all() : ' . round((microtime(true) - $timer) * 1000, 2) . ' ms');



        // ======================================================

        // Material List

        // ======================================================

        $timer = microtime(true);



        $materials = MaterialPrice::select(

            'id',

            'nama_material as nama'

        )

            ->get()

            ->map(function ($row) {



                $row->jenis = 'Material';

                $row->type = 'material_price';



                return $row;

            });



        // Log::info('3. Load Materials : ' . round((microtime(true) - $timer) * 1000, 2) . ' ms');



        // ======================================================

        // Finishing

        // ======================================================

        $timer = microtime(true);



        $finishings = MaterialFinishing::select(

            'id',

            'nama'

        )

            ->get()

            ->map(function ($row) {



                $row->jenis = 'Finishing';

                $row->type = 'material_finishing';



                return $row;

            });



        // Log::info('4. Load Finishings : ' . round((microtime(true) - $timer) * 1000, 2) . ' ms');



        // ======================================================

        // Merge Material

        // ======================================================

        $timer = microtime(true);



        $masterMaterials = $materials

            ->concat($finishings)

            ->values();



        // Log::info('5. Merge Materials : ' . round((microtime(true) - $timer) * 1000, 2) . ' ms');



        // ======================================================

        // Build BOM Data

        // ======================================================

        $timer = microtime(true);



        $bomData = [



            'name' => $bom->name,



            'article_number' => $bom->article_number,



            'panjang' => $bom->panjang,

            'lebar' => $bom->lebar,

            'tinggi' => $bom->tinggi,



            'carton_panjang' => $bom->carton_panjang,

            'carton_lebar' => $bom->carton_lebar,

            'carton_tinggi' => $bom->carton_tinggi,



            'loadability_pcs' => $bom->loadability_pcs,

            'loadability_cbm' => $bom->loadability_cbm,



            'image' => $bom->image,



            'groups' => [],

            'summaries' => [],



        ];



        foreach ($bom->groups as $group) {



            $groupData = [

                'name' => $group->name,

                'items' => [],

                'sub_prices' => [],

            ];



            foreach ($group->items as $item) {



                $groupData['items'][] = [



                    'sub_prices' => [],



                    'material_id' => $item->material_id,



                    'material_type' => $item->material_type,



                    'price' => $item->harga,



                    'name' => $item->name,



                    'qty' => $item->qty,



                    'unit' => $item->unit,



                    'notes' => $item->notes,



                    'total' => (float) $item->qty * (float) $item->harga,



                ];

            }

            // =======================================

            // Tabel lama (bom_groups)

            // =======================================

            if ($group->name_sub || $group->harga_sub) {



                $groupData['sub_prices'][] = [



                    'name' => $group->name_sub,

                    'price' => $group->harga_sub,



                ];



            }



            // =======================================

            // Tabel baru (bom_group_sub_prices)

            // =======================================

            foreach ($group->subPrices as $subPrice) {



                $groupData['sub_prices'][] = [



                    'name' => $subPrice->name,

                    'price' => $subPrice->price,



                ];



            }

            $bomData['groups'][] = $groupData;

        }



        foreach ($bom->summaries as $summary) {



            $bomData['summaries'][] = [



                'name' => $summary->name,



                'remark' => $summary->remark,



                'qty' => $summary->qty,



                'price' => $summary->price,



                'total' => $summary->total,



            ];

        }



        // Log::info('6. Build BOM Data : ' . round((microtime(true) - $timer) * 1000, 2) . ' ms');



        // ======================================================

        // Render View

        // ======================================================

        $timer = microtime(true);



        $isEdit = request()->routeIs('bom.edit');



        $view = view(

            'pages.bom.edit',

            compact(

                'isEdit',

                'bom',

                'bomData',

                'masterMaterials',

                'materialPrices'

            )

        );



        // Log::info('7. Build View : ' . round((microtime(true) - $timer) * 1000, 2) . ' ms');



        // Log::info('========== TOTAL SHOW : ' . round((microtime(true) - $start) * 1000, 2) . ' ms ==========');



        return $view;

    }



    public function updateBom(

        Request $request,

        $id

    ) {

        $request->validate(\App\Models\BomTimbangan::rules());
        $timbanganNew = [];
        $timbanganOld = [];
        DB::beginTransaction();



        try {



            $bom =

                Bom::query()->lockForUpdate()->findOrFail($id);

            if ($request->hasFile('image')) {



                $image = $request

                    ->file('image')

                    ->store(

                        'bom',

                        'public'

                    );



                $bom->image = $image;

            }

            // dd(

            //     $request->all(),

            //     $request->file('image'),

            //     $request->bom

            // );



            $data =

                json_decode($request->bom, true);



            // UPDATE HEADER BOM



            $bom->update([



                'name' => $data['name'] ?? '',



                'article_number' => $data['article_number'] ?? '',



                'panjang' => $data['panjang'] ?? null,



                'lebar' => $data['lebar'] ?? null,



                'tinggi' => $data['tinggi'] ?? null,



                'carton_panjang' => $data['carton_panjang'] ?? null,



                'carton_lebar' => $data['carton_lebar'] ?? null,



                'carton_tinggi' => $data['carton_tinggi'] ?? null,



                'loadability_pcs' => $data['loadability_pcs'] ?? null,



                'loadability_cbm' => $data['loadability_cbm'] ?? null,



            ]);



            // HAPUS ITEM LAMA



            $groupIds =

                BomGroup::where(

                    'bom_id',

                    $bom->id

                )

                    ->pluck('id');



            BomItem::whereIn(

                'group_id',

                $groupIds

            )->delete();



            BomGroup::where(

                'bom_id',

                $bom->id

            )->delete();

            BomSummary::where(

                'bom_id',

                $bom->id

            )->delete();

            // INSERT ULANG



            foreach (

                $data['groups'] as $groupData

            ) {

                $sub = $groupData['sub_prices'][0] ?? null;



                $group = BomGroup::create([



                    'bom_id' => $bom->id,



                    'name' => $groupData['name'],



                    'name_sub' => $sub['name'] ?? null,



                    'harga_sub' => $sub['price'] ?? null,



                ]);



                // SIMPAN HANYA SUB HARGA TAMBAHAN

                foreach (array_slice($groupData['sub_prices'] ?? [], 1) as $i => $subPrice) {



                    BomGroupSubPrice::create([



                        'group_id' => $group->id,



                        'name' => $subPrice['name'] ?? '',



                        'price' => $subPrice['price'] ?? 0,



                        'sort' => $i,



                    ]);



                }

                foreach (

                    $groupData['items'] as $item

                ) {



                    BomItem::create([



                        'group_id' => $group->id,



                        'material_id' => $item['material_id']

                            ?? null,

                        'harga' => $item['price'] ?? null,



                        'material_type' => $item['material_type']

                            ?? null,



                        'name' => $item['name']

                            ?? '',



                        'qty' => $item['qty']

                            ?? 0,



                        'unit' => $item['unit']

                            ?? '',



                        'notes' => $item['notes']

                            ?? '',



                        'parent_id' => null,



                        'level' => 1,



                    ]);

                    // Log::info('ITEM SAVE', [

                    //     'harga' => $item['price'] ?? null,

                    //     'harga_type' => gettype($item['price'] ?? null),

                    //     'material_type' => $item['material_type'] ?? null,

                    // ]);

                }



            }

            foreach ($data['summaries'] ?? [] as $summary) {



                BomSummary::create([



                    'bom_id' => $bom->id,



                    'name' => $summary['name'] ?? '',



                    'remark' => $summary['remark'] ?? '',



                    'qty' => $summary['qty'] ?? 0,



                    'price' => $summary['price'] ?? 0,



                    'total' => $summary['total'] ?? 0,



                ]);



            }

            \App\Models\BomTimbangan::syncPhotos($bom, $request, $timbanganNew, $timbanganOld);
            DB::commit();
            \App\Models\BomTimbangan::cleanup($timbanganOld);



            return response()->json([



                'success' => true,



                'message' => 'BOM berhasil diupdate',



            ]);



        } catch (\Exception $e) {



            DB::rollBack();
            \App\Models\BomTimbangan::cleanup($timbanganNew);



            return response()->json([



                'success' => false,



                'message' => $e->getMessage(),



            ], 500);



        }

    }

    // copy bom



    public function exportExcel($id)
    {

        $bom = Bom::with([

            'groups.items',

            'summaries',

            'groups.subPrices',

        ])->findOrFail($id);



        $bomData = $this->buildBomData($bom);

        // Nama file

        // $filename = $bom->article_number

        //     ? 'BOM_'.$bom->article_number.'.xlsx'

        //     : 'BOM_'.Str::slug($bom->name, '_').'.xlsx';

        $filename = 'BOM_'

            . Str::slug($bom->name, ' ')

            . ' - '

            . $bom->article_number

            . '.xlsx';



        $bomData['timbangan'] = $bom->timbangan()->get(['image'])->toArray();

        return Excel::download(new BomExport($bomData), $filename);

    }



    private function buildBomData(Bom $bom)
    {

        $bomData = [



            'name' => $bom->name,



            'article_number' => $bom->article_number,



            'panjang' => $bom->panjang,

            'lebar' => $bom->lebar,

            'tinggi' => $bom->tinggi,



            'carton_panjang' => $bom->carton_panjang,

            'carton_lebar' => $bom->carton_lebar,

            'carton_tinggi' => $bom->carton_tinggi,



            'loadability_pcs' => $bom->loadability_pcs,

            'loadability_cbm' => $bom->loadability_cbm,

            'date' => $bom->created_at,

            'image' => $bom->image,



            'groups' => [],



            'summaries' => [],



        ];



        foreach ($bom->groups as $group) {



            $groupData = [



                'name' => $group->name,



                'items' => [],



                'sub_prices' => [],



            ];



            foreach ($group->items as $item) {



                $groupData['items'][] = [



                    'material_id' => $item->material_id,



                    'material_type' => $item->material_type,



                    'price' => $item->harga,



                    'name' => $item->name,



                    'qty' => $item->qty,



                    'unit' => $item->unit,



                    'notes' => $item->notes,



                    'total' => (float) str_replace('.', '', $item->qty ?? 0)

                        * (float) str_replace('.', '', $item->harga ?? 0),



                ];



            }



            // Main labour (bom_groups)

            if ($group->name_sub || $group->harga_sub) {



                $groupData['sub_prices'][] = [



                    'name' => $group->name_sub,



                    'price' => $group->harga_sub,



                ];



            }



            // Additional labour (bom_group_sub_prices)

            foreach ($group->subPrices as $subPrice) {



                $groupData['sub_prices'][] = [



                    'name' => $subPrice->name,



                    'price' => $subPrice->price,



                ];



            }



            $bomData['groups'][] = $groupData;



        }



        foreach ($bom->summaries as $summary) {



            $bomData['summaries'][] = [



                'name' => $summary->name,



                'remark' => $summary->remark,



                'qty' => $summary->qty,



                'price' => $summary->price,



                'total' => $summary->total,



            ];



        }



        return $bomData;

    }



    public function toggleRelease(Request $request, Bom $bom)
    {

        $released = $request->boolean('released');



        if ($released) {



            $bom->update([

                'released' => 1,

                'released_date' => now(),

            ]);



            return response()->json([

                'released' => true,

                'released_date' => $bom->released_date->format('d M Y H:i'),

                'message' => 'BOM berhasil direlease.',

            ]);

        }



        $bom->update([

            'released' => 0,

            'released_date' => null,

        ]);



        return response()->json([

            'released' => false,

            'released_date' => null,

            'message' => 'Release berhasil dibatalkan.',

        ]);

    }



    // get

    public function search(Request $request)
    {

        $keyword = strtolower(trim($request->keyword));



        $detailPos = DetailPo::with('po')->get();

        $allSpks = Spk::all();



        $matchedDetailPos = collect();



        // ===========================

        // Cari semua Detail PO yang cocok

        // ===========================

        foreach ($detailPos as $detailPo) {



            $detail = $detailPo->detail;



            if (!is_array($detail)) {

                continue;

            }



            $articleNr = trim($detail['article_nr_'] ?? '');

            $nwCode = trim($detail['nw_code'] ?? '');

            $description = trim($detail['description'] ?? '');



            if (

                str_contains(strtolower($articleNr), $keyword) ||

                str_contains(strtolower($nwCode), $keyword) ||

                str_contains(strtolower($description), $keyword)

            ) {

                $matchedDetailPos->push($detailPo);

            }

        }



        if ($matchedDetailPos->isEmpty()) {

            return response()->json([]);

        }



        // ===========================

        // Ambil semua Article & NW Code

        // ===========================

        $articleNumbers = $matchedDetailPos

            ->pluck('detail')

            ->map(fn($d) => $d['article_nr_'] ?? null)

            ->filter()

            ->unique();



        $nwCodes = $matchedDetailPos

            ->pluck('detail')

            ->map(fn($d) => $d['nw_code'] ?? null)

            ->filter()

            ->unique();



        // ===========================

        // Cari Repeat Order

        // ===========================

        $repeatOrders = $detailPos->filter(function ($detailPo) use ($articleNumbers, $nwCodes) {



            $detail = $detailPo->detail;



            if (!is_array($detail)) {

                return false;

            }



            return

                $articleNumbers->contains($detail['article_nr_'] ?? '') ||

                $nwCodes->contains($detail['nw_code'] ?? '');



        })->values();



        $orders = [];



        foreach ($repeatOrders as $detailPo) {



            $detail = $detailPo->detail;



            $articleNr = $detail['article_nr_'] ?? '';

            $nwCode = $detail['nw_code'] ?? '';



            // BOM

            $bom = Bom::with(['groups.items', 'summaries'])

                ->where(function ($q) use ($articleNr, $nwCode) {



                    if ($articleNr != '') {

                        $q->orWhere('article_number', $articleNr);

                    }



                    if ($nwCode != '') {

                        $q->orWhere('article_number', $nwCode);

                    }



                })

                ->first();



            // SPK

            $spks = $allSpks->filter(function ($spk) use ($detailPo) {



                $data = $spk->data;



                if (!is_array($data)) {

                    return false;

                }



                foreach (($data['items'] ?? []) as $item) {



                    if (($item['detail_po_id'] ?? null) == $detailPo->id) {

                        return true;

                    }

                }



                return false;



            })->values();



            $orders[] = [

                'po' => $detailPo->po,



                'detail_po' => [

                    'id' => $detailPo->id,

                    'detail' => $detail,

                ],



                'bom' => $bom,



                'spks' => $spks,

            ];

        }



        return response()->json([

            'keyword' => $keyword,

            'total_repeat_order' => count($orders),

            'orders' => $orders,

        ]);

    }



    public function copyBom(Request $request)
    {

        DB::beginTransaction();



        try {



            $data = json_decode($request->bom, true);



            // =========================

            // COPY IMAGE

            // =========================

            $image = null;



            if ($request->hasFile('image')) {



                $image = $request

                    ->file('image')

                    ->store('bom', 'public');



            }



            // =========================

            // CREATE HEADER BOM

            // =========================

            $bom = Bom::create([



                'name' => $data['name'] ?? '',



                'article_number' => $data['article_number'] ?? '',



                'panjang' => $data['panjang'] ?? null,



                'lebar' => $data['lebar'] ?? null,



                'tinggi' => $data['tinggi'] ?? null,



                'carton_panjang' => $data['carton_panjang'] ?? null,



                'carton_lebar' => $data['carton_lebar'] ?? null,



                'carton_tinggi' => $data['carton_tinggi'] ?? null,



                'loadability_pcs' => $data['loadability_pcs'] ?? null,



                'loadability_cbm' => $data['loadability_cbm'] ?? null,



                'image' => $image,



                'released_date' => null,



            ]);



            // =========================

            // GROUP

            // =========================



            foreach ($data['groups'] as $groupData) {



                $sub = $groupData['sub_prices'][0] ?? null;

                // Log::info('SUB PRICES', [

                //     'header' => $groupData['name'],

                //     'count' => count($groupData['sub_prices'] ?? []),

                //     'data' => $groupData['sub_prices'] ?? [],

                // ]);

                $group = BomGroup::create([



                    'bom_id' => $bom->id,



                    'name' => $groupData['name'],



                    'name_sub' => $sub['name'] ?? null,



                    'harga_sub' => $sub['price'] ?? null,



                ]);



                // =========================

                // ITEM

                // =========================



                foreach ($groupData['items'] as $item) {



                    BomItem::create([



                        'group_id' => $group->id,



                        'material_id' => $item['material_id'] ?? null,



                        'material_type' => $item['material_type'] ?? null,



                        'name' => $item['name'] ?? '',



                        'qty' => $item['qty'] ?? 0,



                        'unit' => $item['unit'] ?? '',



                        'harga' => $item['price'] ?? 0,



                        'notes' => $item['notes'] ?? '',



                        'parent_id' => null,



                        'level' => 1,



                    ]);



                }



            }



            // =========================

            // SUMMARY

            // =========================



            foreach ($data['summaries'] ?? [] as $summary) {



                BomSummary::create([



                    'bom_id' => $bom->id,



                    'name' => $summary['name'] ?? '',



                    'remark' => $summary['remark'] ?? '',



                    'qty' => $summary['qty'] ?? 0,



                    'price' => $summary['price'] ?? 0,



                    'total' => $summary['total'] ?? 0,



                ]);



            }



            DB::commit();



            return response()->json([



                'success' => true,



                'message' => 'BOM berhasil dicopy',



                'id' => $bom->id,



            ]);



        } catch (\Exception $e) {



            DB::rollBack();



            return response()->json([



                'success' => false,



                'message' => $e->getMessage(),



            ], 500);



        }



    }



    public function destroyBom($id)
    {

        $timbanganOld = [];
        DB::beginTransaction();



        try {



            $bom = Bom::query()->lockForUpdate()->findOrFail($id);



            $groupIds = BomGroup::where('bom_id', $bom->id)

                ->pluck('id');



            BomItem::whereIn('group_id', $groupIds)->delete();



            BomGroup::where('bom_id', $bom->id)->delete();



            BomSummary::where('bom_id', $bom->id)->delete();



            if ($bom->image && Storage::disk('public')->exists($bom->image)) {



                Storage::disk('public')->delete($bom->image);



            }



            $timbanganOld = $bom->timbangan()->pluck('image')->all();
            $bom->timbangan()->delete();
            $bom->delete();



            DB::commit();
            \App\Models\BomTimbangan::cleanup($timbanganOld);



            return response()->json([

                'success' => true,

                'message' => 'BOM berhasil dihapus.',

            ]);



        } catch (\Exception $e) {



            DB::rollBack();



            return response()->json([

                'success' => false,

                'message' => $e->getMessage(),

            ], 500);



        }

    }



    // partials

    public function createPartial()
    {

        $materialPrices = MaterialPrice::latest()->get();



        $materialFinishings = MaterialFinishing::latest()->get();



        $materials = MaterialPrice::select(

            'id',

            'nama_material as nama'

        )->get()->map(function ($row) {



            $row->jenis = 'Material';

            $row->type = 'material_price';



            return $row;

        });



        $finishings = MaterialFinishing::select(

            'id',

            'nama'

        )->get()->map(function ($row) {



            $row->jenis = 'Finishing';

            $row->type = 'material_finishing';



            return $row;

        });



        $masterMaterials = collect()

            ->concat($materials)

            ->concat($finishings)

            ->values();



        return view(

            'pages.bom.partials.create_bom',

            compact(

                'materialPrices',

                'materialFinishings',

                'masterMaterials'

            )

        );

    }



    public function hargaPartial()
    {

        $materialPrices = MaterialPrice::latest()->get();



        return view(

            'pages.bom.partials.list_harga',

            compact('materialPrices')

        );

    }



    public function finishingPartial()
    {

        $materialFinishings = MaterialFinishing::latest()->get();



        return view(

            'pages.bom.partials.material_finishing',

            compact('materialFinishings')

        );

    }



    public function releasedPartial()
    {

        $boms_released = Bom::select(

            'id',

            'name',

            'image',
            'article_number',

            'released',

            'released_date'

        )

            ->whereNotNull('released_date')

            ->latest()

            ->get();



        return view(

            'pages.bom.partials.released_bom',

            compact('boms_released')

        );

    }

    public function ajaxMaterialPrice(Request $request)
    {

        $keyword = $request->keyword;



        // Material

        $materials = MaterialPrice::query()

            ->when($keyword, function ($q) use ($keyword) {

                $q->where('nama_material', 'like', "%{$keyword}%");

            })

            ->latest() // sama dengan orderByDesc('created_at')

            // atau ->orderByDesc('id')

            ->get([

                'id',

                'nama_material',

                'harga',

                'satuan'

            ])

            ->map(function ($item) {



                return [

                    'id' => $item->id,

                    'name' => $item->nama_material,

                    'type' => 'material_price',

                    'jenis' => 'Material',

                    'price' => $item->harga,

                    'unit' => $item->satuan,

                ];



            });



        // Finishing

        $finishings = MaterialFinishing::query()

            ->when($keyword, function ($q) use ($keyword) {

                $q->where('nama', 'like', "%{$keyword}%");

            })

            ->latest() // atau ->orderByDesc('id')

            ->get()

            ->map(function ($item) {



                return [

                    'id' => $item->id,

                    'name' => $item->nama,

                    'type' => 'material_finishing',

                    'jenis' => 'Finishing',

                    'price' => $item->jenis_propan,

                    'unit' => '',

                ];



            });



        return response()->json(

            $materials->concat($finishings)->values()

        );

    }

}
