<?php
namespace App\Http\Controllers;
use App\Models\{Pps, Po, DetailPo, PpsAttachment};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\{PageSetup, MemoryDrawing};
use PhpOffice\PhpSpreadsheet\Style\Border;
class PpsController extends Controller
{
    public function index(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $rows = Pps::query()->with('creator:id,name')->select(['id', 'article_code', 'product_name', 'pfi_code', 'pps_date', 'created_by', 'updated_at'])->when($q !== '', fn($b) => $b->where(fn($x) => $x->where('article_code', 'like', '%' . $q . '%')->orWhere('product_name', 'like', '%' . $q . '%')->orWhere('pfi_code', 'like', '%' . $q . '%')))->latest('id')->paginate(25)->withQueryString();
        return view('pages.pps.index', compact('rows', 'q'));
    }
    private function payload(Request $r): array
    {
        $v = $r->validate(['article_code' => 'required|string|max:100', 'product_name' => 'required|string|max:255', 'pfi_code' => 'required|string|max:100', 'pps_date' => 'required|date_format:Y-m-d', 'data' => 'required|array:size,photo,points,notes,row_ids', 'data.size' => 'nullable|string|max:1000', 'data.photo' => 'nullable|string|max:2800000', 'data.points' => 'present|array|max:100', 'data.points.*' => 'array:name,values', 'data.points.*.name' => 'required|string|max:150', 'data.points.*.values' => 'required|array|max:100', 'data.points.*.values.*' => 'nullable|string|max:3000', 'data.notes' => 'present|array|max:100', 'data.notes.*' => 'nullable|string|max:3000', 'data.row_ids' => 'sometimes|array:material,notes', 'data.row_ids.material' => 'present_with:data.row_ids|array', 'data.row_ids.material.*' => 'array', 'data.row_ids.material.*.*' => 'required|uuid', 'data.row_ids.notes' => 'present_with:data.row_ids|array', 'data.row_ids.notes.*' => 'required|uuid', 'signature' => 'required|array|size:7', 'signature.*' => 'array:department,name', 'signature.*.department' => 'required|string|max:50', 'signature.*.name' => 'nullable|string|max:100']);
        if (!empty($v['data']['photo']))
            $this->decode($v['data']['photo']);
        return $v;
    }
    private function decode($photo)
    {
        if (!preg_match('~^data:image/(png|jpeg|webp);base64,(.+)$~D', $photo, $m) || !($raw = base64_decode($m[2], true)) || strlen($raw) > 2000000 || !($info = @getimagesizefromstring($raw)) || !in_array($info['mime'], ['image/png', 'image/jpeg', 'image/webp'], true) || $info[0] * $info[1] > 16000000)
            throw ValidationException::withMessages(['photo' => 'Foto tidak valid atau terlalu besar.']);
        return [$raw, $info['mime']];
    }
    public function store(Request $r)
    {
        return $this->persist($r, null);
    }
    public function update(Request $r, Pps $pps)
    {
        abort_unless((int) $pps->created_by === (int) $r->user()->id, 403);
        return $this->persist($r, $pps);
    }
    private function persist(Request $r, ?Pps $pps)
    {
        $v = $this->payload($r);
        $new = !$pps;
        $written = [];
        $removed = [];
        $a = $r->validate(['attachments' => 'sometimes|array|max:60', 'attachments.*' => 'array:id,row_uuid,name,src', 'attachments.*.id' => 'nullable|integer', 'attachments.*.row_uuid' => 'required|uuid', 'attachments.*.name' => 'nullable|string|max:255', 'attachments.*.src' => 'nullable|string|max:2800000']);
        $ids = $v['data']['row_ids'] ?? null;
        $map = [];
        if ($ids !== null) {
            foreach ($v['data']['points'] as $i => $point) {
                $keys = $ids['material'][$i] ?? [];
                if (count($keys) !== count($point['values']))
                    throw ValidationException::withMessages(['row_ids' => 'Baris tidak cocok']);
                foreach ($keys as $key) {
                    if (isset($map[$key]))
                        throw ValidationException::withMessages(['row_ids' => 'UUID duplikat']);
                    $map[$key] = 'material';
                }
            }
            if (count($ids['notes'] ?? []) !== count($v['data']['notes']))
                throw ValidationException::withMessages(['row_ids' => 'Notes tidak cocok']);
            foreach ($ids['notes'] as $key) {
                if (isset($map[$key]))
                    throw ValidationException::withMessages(['row_ids' => 'UUID duplikat']);
                $map[$key] = 'notes';
            }
        }
        $disk = Storage::disk('local');
        try {
            $p = DB::transaction(function () use ($r, $pps, $v, $a, $map, $disk, &$written, &$removed) {
                if ($pps) {
                    $p = Pps::query()->lockForUpdate()->findOrFail($pps->id);
                    $p->update($v);
                } else {
                    $p = Pps::create($v + ['created_by' => $r->user()->id]);
                }
                if (!array_key_exists('attachments', $a))
                    return $p;
                $old = $p->attachments()->get()->keyBy('id');
                $keep = [];
                foreach ($a['attachments'] as $item) {
                    $key = $item['row_uuid'];
                    if (!isset($map[$key]))
                        throw ValidationException::withMessages(['attachments' => 'Baris foto tidak valid']);
                    if (!empty($item['id'])) {
                        $existing = $old->get($item['id']);
                        if (!$existing || $existing->row_uuid !== $key)
                            throw ValidationException::withMessages(['attachments' => 'Foto tidak valid']);
                        $keep[] = $existing->id;
                        continue;
                    }
                    [$raw, $mime] = $this->decode($item['src'] ?? '');
                    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime];
                    $path = 'pps-attachments/' . $p->id . '/' . Str::uuid() . '.' . $ext;
                    if (!$disk->put($path, $raw))
                        throw new \RuntimeException('Gagal menyimpan foto');
                    $written[] = $path;
                    $keep[] = $p->attachments()->create(['row_uuid' => $key, 'section' => $map[$key], 'file_path' => $path, 'original_name' => $item['name'] ?? 'Foto', 'mime_type' => $mime, 'file_size' => strlen($raw), 'uploaded_by' => $r->user()->id])->id;
                }
                foreach ($old as $item)
                    if (!in_array($item->id, $keep)) {
                        $removed[] = $item->file_path;
                        $item->delete();
                    }return $p;
            });
        } catch (\Throwable $e) {
            foreach ($written as $path)
                $disk->delete($path);
            throw $e;
        }
        foreach ($removed as $path)
            $disk->delete($path);
        return response()->json(['id' => $p->id, 'message' => $new ? 'PPS berhasil disimpan' : 'PPS berhasil diperbarui'], $new ? 201 : 200);
    }
    public function show(Pps $pps)
    {
        $data = $pps->toArray();
        $data['attachments'] = $pps->attachments()->get()->map(fn($a) => ['id' => $a->id, 'row_uuid' => $a->row_uuid, 'name' => $a->original_name, 'src' => route('pre-production-samples.attachment', [$pps->id, $a->id])]);
        return response()->json($data);
    }
    public function attachment(Pps $pps, PpsAttachment $attachment)
    {
        abort_unless((int) $attachment->pps_id === (int) $pps->id, 404);
        return Storage::disk('local')->response($attachment->file_path, null, ['Content-Type' => $attachment->mime_type, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
    public function orders(Request $r)
    {
        $v = $r->validate(['q' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1']);
        $q = trim($v['q'] ?? '');
        return response()->json(Po::query()->select('id', 'order_no')->whereNotNull('order_no')->when($q !== '', fn($b) => $b->where('order_no', 'like', '%' . $q . '%'))->latest('id')->paginate(20)->through(fn($p) => ['id' => $p->id, 'pfi' => (string) $p->order_no]));
    }
    public function items(Request $r)
    {
        $v = $r->validate(['q' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1', 'po_id' => 'nullable|integer|exists:po,id', 'pfi' => 'required_without:po_id|nullable|string|max:100']);
        $q = trim($v['q'] ?? '');
        $rows = DetailPo::query()->select('id', 'po_id', 'detail')->whereHas('po', fn($b) => !empty($v['po_id']) ? $b->whereKey($v['po_id']) : $b->where('order_no', $v['pfi']));
        if ($q !== '')
            $rows->where(function ($b) use ($q) {
                foreach (['description', 'nw_code'] as $key)
                    $b->orWhere('detail->' . $key, 'like', '%' . $q . '%'); });
        return response()->json($rows->orderBy('id')->paginate(20)->through(function ($row) {
            $d = $row->detail ?? [];
            $a = trim((string) ($d['nw_code'] ?? ''));
            return ['id' => $row->id, 'po_id' => $row->po_id, 'product' => trim((string) ($d['description'] ?? '')), 'article' => $a !== '-' ? $a : '']; }));
    }
    public function excel(Pps $pps)
    {
        $book = new Spreadsheet();
        $s = $book->getActiveSheet();
        $s->setTitle('PPS');
        $d = $pps->data ?? [];
        $r = 1;
        $headers = [];
        $merge = function ($range, $value) use ($s) {
            $s->mergeCells($range);
            $s->setCellValueExplicit(explode(':', $range)[0], (string) $value, DataType::TYPE_STRING); };
        foreach (range('A', 'N') as $c)
            $s->getColumnDimension($c)->setWidth(8);
        $merge('A1:N1', 'PRE PRODUCTION SAMPLE CARD');
        $headers[] = $r++;
        $s->getRowDimension(1)->setRowHeight(27);
        foreach (['PFI' => $pps->pfi_code, 'PRODUCT NAME' => $pps->product_name, 'ARTICLE CODE' => $pps->article_code, 'OVER ALL SIZE' => $d['size'] ?? ''] as $k => $v) {
            $merge("A$r:D$r", $k);
            $merge("E$r:K$r", $v);
            $s->getRowDimension($r)->setRowHeight(max(22, 15 * ceil(mb_strlen((string) $v) / 48)));
            $r++;
        }
        $s->mergeCells('L2:N5');
        $draw = function ($raw, $cell, $w, $h) use ($s) {
            if (!function_exists('imagecreatefromstring') || !($im = @imagecreatefromstring($raw)))
                return;
            $x = new MemoryDrawing();
            $x->setImageResource($im);
            $x->setRenderingFunction(MemoryDrawing::RENDERING_PNG);
            $x->setMimeType(MemoryDrawing::MIMETYPE_PNG);
            $x->setCoordinates($cell);
            $x->setWidthAndHeight($w, $h);
            $x->setWorksheet($s); };
        if (!empty($d['photo']))
            $draw(base64_decode(explode(',', $d['photo'], 2)[1] ?? ''), 'L2', 150, 85);
        $photos = $pps->attachments()->get()->groupBy('row_uuid');
        $append = function ($key) use (&$r, $photos, $s, $draw, $merge) {
            foreach ($photos->get($key, collect()) as $a) {
                $merge("A$r:N$r", '');
                $s->getRowDimension($r)->setRowHeight(120);
                $disk = Storage::disk('local');
                if ($disk->exists($a->file_path))
                    $draw($disk->get($a->file_path), "E$r", 260, 150);
                $r++; } };
        $merge("A$r:N$r", 'MATERIAL & TECHNICAL DETAILS');
        $headers[] = $r++;
        foreach ($d['points'] ?? [] as $j => $p)
            foreach ($p['values'] ?? [''] as $i => $v) {
                $merge("A$r:D$r", $i === 0 ? $p['name'] : '');
                $merge("E$r:N$r", $v);
                $s->getRowDimension($r)->setRowHeight(max(18, 15 * max(ceil(mb_strlen((string) $v) / 75), substr_count((string) $v, "\n") + 1)));
                $r++;
                $append($d['row_ids']['material'][$j][$i] ?? '');
            }
        $merge("A$r:N$r", 'NOTES PPS');
        $headers[] = $r++;
        foreach ($d['notes'] ?? [] as $i => $v) {
            $merge("A$r:B$r", $i + 1);
            $merge("C$r:N$r", $v);
            $s->getRowDimension($r)->setRowHeight(max(18, 15 * max(ceil(mb_strlen((string) $v) / 90), substr_count((string) $v, "\n") + 1)));
            $r++;
            $append($d['row_ids']['notes'][$i] ?? '');
        }
        $merge("A$r:N$r", 'Cirebon, ' . $pps->pps_date->format('d/m/Y'));
        $r++;
        $s->getRowDimension($r)->setRowHeight(60);
        foreach (array_values($pps->signature ?? []) as $i => $a) {
            if ($i > 6)
                break;
            $l = chr(65 + $i * 2);
            $h = chr(66 + $i * 2);
            $merge("$l$r:$h$r", '');
            $n = $r + 1;
            $merge("$l$n:$h$n", $a['name'] ?? '');
            $n++;
            $merge("$l$n:$h$n", $a['department'] ?? '');
        }
        $end = $r + 2;
        $s->getStyle("A1:N$end")->getFont()->setName('Arial')->setSize(10);
        $s->getStyle("A1:N$end")->getAlignment()->setWrapText(true)->setVertical('center');
        $s->getStyle("A1:N$end")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CCCCCC');
        foreach ($headers as $h) {
            $s->getStyle("A$h:N$h")->getFont()->setBold(true);
            $s->getStyle("A$h:N$h")->getFill()->setFillType('solid')->getStartColor()->setRGB('EAEAEA');
        }
        $s->getStyle('A1')->getAlignment()->setHorizontal('center');
        $s->getStyle("A$r:N$end")->getAlignment()->setHorizontal('center');
        $s->setShowGridlines(false);
        $s->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4)->setOrientation(PageSetup::ORIENTATION_PORTRAIT)->setFitToWidth(1)->setFitToHeight(0)->setPrintArea("A1:N$end");
        $s->getPageMargins()->setTop(.3)->setBottom(.3)->setLeft(.25)->setRight(.25);
        $safe = fn($v) => trim(mb_substr(preg_replace('~[^\pL\pN ._-]+~u', '-', (string) $v), 0, 65), ' .-') ?: 'NA';
        $filename = 'PPS - ' . $safe($pps->product_name) . ' - ' . $safe($pps->article_code) . ' - ' . $pps->pps_date->format('d-m-Y') . '.xlsx';
        return response()->streamDownload(fn() => (new Xlsx($book))->save('php://output'), $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
