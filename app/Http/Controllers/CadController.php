<?php
namespace App\Http\Controllers;

use App\Models\Bom;
use App\Models\CadModel;
use App\Models\ChatMessage;
use App\Models\ChatRoom;
use App\Models\DetailPo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class CadController extends Controller
{
    //
    public function all()
    {
        $latestIds = CadModel::select(
            DB::raw('MAX(version) as version'),
            'article_code'
        )
            ->groupBy('article_code')
            ->get();

        // Mapping Article Code => Nama Item
        $detailMap = DetailPo::all()
            ->mapWithKeys(function ($row) {

                $detail = $row->detail ?? [];

                $name = $detail['description'] ?? $detail['nw_description'] ?? '-';
                $map = [];
                foreach (['article_nr_', 'article_nr_nw', 'nw_code'] as $key) {
                    $code = trim((string) ($detail[$key] ?? ''));
                    if ($code !== '' && $code !== '-') $map[$code] = $name;
                }
                return $map;

            });

        $cads = CadModel::with('user')
            ->get()
            ->groupBy('article_code')
            ->map(function ($items) use ($detailMap) {

                $cad = $items
                    ->sortByDesc('version')
                    ->first();

                // Tambahkan nama item
                $cad->item_name =
                    $detailMap[$cad->article_code]
                    ?? '-';

                return $cad;

            })
            ->values();

        return view(
            'pages.rnd.cad.index',
            compact('cads', 'latestIds')
        );
    }
    public function history($article)
    {
        $histories = CadModel::with('user')
            ->where('article_code', $article)
            ->orderByDesc('version')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'version' => $item->version,
                    'status' => $item->status,
                    'file_path' => $item->file_path,
                    'master_sample' => $item->master_sample,
                    'uploaded_by' => $item->user->name ?? '-',
                    'created_at' => $item->created_at?->format('d M Y H:i'),
                ];
            });

        return response()->json($histories);
    }
    public function index($id)
    {
        /*
        |--------------------------------------------------------------------------
        | NORMALISASI ARTICLE CODE
        |--------------------------------------------------------------------------
        */

        $normalizedId = trim(
            preg_replace('/\s+/u', ' ', $id)
        );

        // Normalisasi whitespace pada MySQL
        $normalizeSql = function ($column) {
            return "TRIM(
            REPLACE(
                REPLACE(
                    REPLACE(
                        REPLACE($column, CHAR(13, 10), ' '),
                        CHAR(13), ' '
                    ),
                    CHAR(10), ' '
                ),
                CHAR(9), ' '
            )
        )";
        };

        /*
        |--------------------------------------------------------------------------
        | CARI DETAIL PO
        |--------------------------------------------------------------------------
        */

        $find = DetailPo::where(function ($q) use ($id, $normalizedId, $normalizeSql) {

            $q->where('detail->article_nr_', $id)
                ->orWhere('detail->article_nr_nw', $id)
                ->orWhere('detail->nw_code', $id);

            foreach ([
                'article_nr_',
                'article_nr_nw',
                'nw_code'
            ] as $key) {

                $column = "JSON_UNQUOTE(
                JSON_EXTRACT(detail, '$.$key')
            )";

                $q->orWhereRaw(
                    $normalizeSql($column) . ' = ?',
                    [$normalizedId]
                );
            }

        })
            // Prioritaskan NW Code; Article NR tetap menjadi fallback link lama.
            ->orderByRaw(
                'CASE WHEN ' . $normalizeSql("JSON_UNQUOTE(JSON_EXTRACT(detail, '$.nw_code'))") . ' = ? THEN 0 ELSE 1 END',
                [$normalizedId]
            )
            ->latest()
            ->first();

        /*
        |--------------------------------------------------------------------------
        | CARI CAD FILES
        |--------------------------------------------------------------------------
        */

        $cads = CadModel::with('user')
            ->where(function ($q) use ($id, $normalizedId, $normalizeSql) {

                $q->where('article_code', $id)
                    ->orWhereRaw(
                        $normalizeSql('article_code') . ' = ?',
                        [$normalizedId]
                    );

            })
            ->orderByDesc('version')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | AMBIL BOM + GROUP + ITEM
        |--------------------------------------------------------------------------
        */

        $bom = Bom::with('groups.items')
            ->where(function ($q) use ($id, $normalizedId, $normalizeSql) {

                $q->where('article_number', $id)
                    ->orWhereRaw(
                        $normalizeSql('article_number') . ' = ?',
                        [$normalizedId]
                    );

            })
            ->latest()
            ->first();

        /*
        |--------------------------------------------------------------------------
        | FALLBACK DESCRIPTION
        |--------------------------------------------------------------------------
        */

        if ($find) {

            $detail = $find->detail ?? [];

            if (empty($detail['description'])) {
                $detail['description'] =
                    $detail['nw_description'] ?? '-';
            }

            $find->detail = $detail;
        }

        return view('pages.rnd.index', compact(
            'find',
            'cads',
            'id',
            'bom'
        ));
    }
    public function searchArticles(Request $request)
    {
        $request->validate(['q' => 'required|string|max:150']);
        $q = mb_strtolower(trim($request->q));
        if ($q === '') return response()->json([]);
        return response()->json(DetailPo::query()->where(function ($query) use ($q) {
            foreach (['nw_code', 'article_nr_', 'article_nr_nw', 'description'] as $key) {
                $query->orWhereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(detail, '$.$key'))) LIKE ?", ["%{$q}%"]);
            }
        })->orderByRaw("CASE WHEN LOWER(TRIM(JSON_UNQUOTE(JSON_EXTRACT(detail, '$.nw_code')))) = ? THEN 0 ELSE 1 END", [$q])
          ->orderByDesc('id')->limit(100)->get()->map(function ($row) {
            $d = $row->detail ?? [];
            return ['nw_code' => trim((string) ($d['nw_code'] ?? '')), 'article' => $d['article_nr_'] ?? $d['article_nr_nw'] ?? '', 'name' => $d['description'] ?? $d['nw_description'] ?? '-'];
        })->filter(fn ($row) => !in_array($row['nw_code'], ['', '-'], true))->unique('nw_code')->take(10)->values());
    }

    public function updateArticle(Request $request)
    {
        $data = $request->validate(['old_code' => 'required|string|max:150', 'nw_code' => 'required|string|max:150|not_in:-']);
        $old = trim($data['old_code']); $new = trim($data['nw_code']);
        abort_unless(DetailPo::whereRaw("TRIM(JSON_UNQUOTE(JSON_EXTRACT(detail, '$.nw_code'))) = ?", [$new])->exists(), 422, 'NW Code tidak ditemukan.');
        return DB::transaction(function () use ($old, $new) {
            $rows = CadModel::where('article_code', $old)->lockForUpdate()->get();
            abort_if($rows->isEmpty(), 404, 'Article tidak ditemukan.');
            if ($old !== $new) {
                abort_if(CadModel::where('article_code', $new)->exists(), 409, 'NW Code sudah memiliki CAD. Penggabungan history tidak diizinkan.');
                CadModel::where('article_code', $old)->update(['article_code' => $new]);
            }
            return response()->json(['success' => true]);
        });
    }

    public function upload(Request $request)
    {
        $request->merge(['article_code' => is_string($request->article_code) ? trim($request->article_code) : $request->article_code]);
        $request->validate([
            'file' => 'required|file|max:10240',
            'article_code' => 'required|string|not_in:-',
        ]);

        $file = $request->file('file');
        $path = $file->store('cad_files', 'public');

        // ambil version terakhir
        $latest = CadModel::where('article_code', $request->article_code)
            ->max('version');

        $version = $latest ? $latest + 1 : 1;
        // dd($request->all());
        CadModel::create([
            'article_code' => $request->article_code,
            'file_path' => $path,
            'version' => $version,
            'uploaded_by' => auth()->id(),
            'status' => 'draft',
            'master_sample' => $request->master_sample,

        ]);

        return response()->json([
            'success' => true,
        ]);
    }
    public function send(Request $request)
    {
        $msg = ChatMessage::create([
            'chat_room_id' => $request->room_id,
            'user_id' => auth()->id(),
            'message' => $request->message,
        ]);

        return response()->json($msg);
    }
    public function getRoom($itemId)
    {
        $room = ChatRoom::firstOrCreate([
            'po_item_id' => $itemId,
        ]);

        return response()->json([
            'room_id' => $room->id,
        ]);
    }
    public function messages($roomId)
    {
        return ChatMessage::with('user')
            ->where('chat_room_id', $roomId)
            ->orderBy('id', 'asc')
            ->get();
    }
}
