<?php

namespace App\Http\Controllers;

use App\Models\Kpi;
use App\Models\KpiResult;
use App\Models\PengajuanHargaPekerjaan;
use Carbon\CarbonImmutable as Date;
use App\Models\KpiItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class KpiController extends Controller
{
    private const ERP_SOURCES = [
        'mom' => 'MOM',
        'pengajuan_harga' => 'Pengajuan Harga',
        'cad' => 'CAD',
        'bom' => 'BOM / COG',
        'pps' => 'PPS',
        'spk' => 'Monitoring SPK',
        'sourcing' => 'Sourcing Monitoring Issue',
        'production_report' => 'Production Report',
        'qc' => 'Quality Control',
    ];

    /*
    |--------------------------------------------------------------------------
    | INDEX ADMIN
    |--------------------------------------------------------------------------
    */

    public function indexAdmin(Request $request)
    {
        $users = User::orderBy('name')->get();

        $query = Kpi::with([
            'user',
            'items',
            'creator',
        ])->withCount([
                    'items',
                    'activeItems',
                    'results',
                ]);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($u) use ($search) {
                        $u->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('items', function ($i) use ($search) {
                        $i->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('status')) {
            $query->where(
                'is_active',
                $request->status === 'active'
            );
        }

        $kpis = $query
            ->orderBy('user_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'users' => Kpi::active()
                ->distinct()
                ->count('user_id'),

            'kpis' => Kpi::active()->count(),

            'items' => KpiItem::active()
                ->whereHas('kpi', fn($q) => $q->active())
                ->count(),

            'automatic' => KpiItem::active()
                ->automatic()
                ->whereHas('kpi', fn($q) => $q->active())
                ->count(),
        ];

        $erpSources = self::ERP_SOURCES;

        return view('pages.kpi.index_admin', compact(
            'users',
            'kpis',
            'summary',
            'erpSources'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATE MASS IMPORT
    |--------------------------------------------------------------------------
    */

    private function validateImport(Request $request)
    {
        return $request->validate([
            'user_id' => 'required|exists:users,id',

            'period_type' =>
                'required|in:weekly,monthly,quarterly,yearly',

            'start_date' => 'required|date',

            'import_mode' =>
                'required|in:combined,separate',

            'mass_data' =>
                'required_if:import_mode,combined|nullable|string|max:500000',

            'checkpoints' =>
                'required_if:import_mode,separate|nullable|string|max:500000',

            'evidences' =>
                'required_if:import_mode,separate|nullable|string|max:500000',

            'kpi_names' =>
                'required_if:import_mode,separate|nullable|string|max:500000',

            'measurements' =>
                'required_if:import_mode,separate|nullable|string|max:500000',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PARSE EXCEL DATA
    |--------------------------------------------------------------------------
    */

    private function parseImport(Request $request): array
    {
        $rawRows = [];

        if ($request->import_mode === 'combined') {

            // Excel clipboard menggunakan TAB sebagai delimiter.
            // str_getcsv/fgetcsv juga mendukung quoted cells.

            $stream = fopen('php://temp', 'r+');

            fwrite($stream, $request->mass_data);

            rewind($stream);

            while (
                ($columns = fgetcsv(
                    $stream,
                    0,
                    "\t",
                    '"',
                    ''
                )) !== false
            ) {

                if (
                    count($columns) === 1 &&
                    trim((string) $columns[0]) === ''
                ) {
                    continue;
                }

                $rawRows[] = $columns;
            }

            fclose($stream);

            // Abaikan header Excel jika ikut dicopy.

            if (
                isset($rawRows[0][0]) &&
                strtolower(trim($rawRows[0][0])) === 'checkpoint'
            ) {
                array_shift($rawRows);
            }

        } else {

            // Mode paste setiap kolom secara terpisah.

            $checkpoints = $this->parseColumn(
                $request->checkpoints,
                'checkpoint'
            );

            $evidences = $this->parseColumn(
                $request->evidences,
                'required evidence'
            );

            $kpiNames = $this->parseColumn(
                $request->kpi_names,
                'kpi'
            );
// Fill down KPI name untuk merged cell Excel
$lastKpi = '';

foreach ($kpiNames as $index => $kpiName) {

    if (trim($kpiName) !== '') {

        $lastKpi = trim($kpiName);

    } else {

        $kpiNames[$index] = $lastKpi;

    }
}
            $measurements = $this->parseColumn(
                $request->measurements,
                'measurement'
            );

            $counts = [
                count($checkpoints),
                count($evidences),
                count($kpiNames),
                count($measurements),
            ];

            if (count(array_unique($counts)) !== 1) {
                throw ValidationException::withMessages([
                    'mass_data' =>
                        'Jumlah baris pada keempat kolom harus sama. ' .
                        'Checkpoint: ' . $counts[0] .
                        ', Evidence: ' . $counts[1] .
                        ', KPI: ' . $counts[2] .
                        ', Measurement: ' . $counts[3],
                ]);
            }

            foreach ($checkpoints as $i => $checkpoint) {
                $rawRows[] = [
                    $checkpoint,
                    $evidences[$i],
                    $kpiNames[$i],
                    $measurements[$i],
                ];
            }
        }

        if (empty($rawRows)) {
            throw ValidationException::withMessages([
                'mass_data' => 'Data KPI masih kosong.',
            ]);
        }

        if (count($rawRows) > 1000) {
            throw ValidationException::withMessages([
                'mass_data' => 'Maksimal 1000 checkpoint per import.',
            ]);
        }

        $rows = [];
        $seen = [];

        foreach ($rawRows as $index => $columns) {

            $line = $index + 1;

            if (count($columns) !== 4) {
                throw ValidationException::withMessages([
                    'mass_data' =>
                        "Baris {$line} harus memiliki 4 kolom.",
                ]);
            }

            $columns = array_map(
                fn($value) => trim((string) $value),
                $columns
            );

            [$checkpoint, $evidence, $kpiName, $measurement]
                = $columns;

            if ($checkpoint === '' || $kpiName === '') {
                throw ValidationException::withMessages([
                    'mass_data' =>
                        "Checkpoint atau KPI pada baris {$line} kosong.",
                ]);
            }

            if (
                mb_strlen($checkpoint) > 500 ||
                mb_strlen($kpiName) > 255 ||
                mb_strlen($evidence) > 10000
            ) {
                throw ValidationException::withMessages([
                    'mass_data' =>
                        "Panjang teks pada baris {$line} melebihi batas.",
                ]);
            }

            $measurementType = $this->normalizeMeasurement(
                $measurement,
                $line
            );

            $key = mb_strtolower($kpiName) . "\0" .
                mb_strtolower($checkpoint);

            if (isset($seen[$key])) {
                throw ValidationException::withMessages([
                    'mass_data' =>
                        "Checkpoint duplikat pada baris {$line}.",
                ]);
            }

            $seen[$key] = true;

            $rows[] = [
                'checkpoint' => $checkpoint,
                'required_evidence' => $evidence,
                'kpi' => $kpiName,
                'measurement_type' => $measurementType,
            ];
        }

        return $rows;
    }

    private function parseColumn($text, $header): array
    {
        $text = (string) $text;

        // Normalisasi line break Windows dan Excel
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        $stream = fopen('php://temp', 'r+');

        fwrite($stream, rtrim($text, "\n"));

        rewind($stream);

        $rows = [];

        while (
            ($columns = fgetcsv(
                $stream,
                0,
                "\t",
                '"',
                ''
            )) !== false
        ) {

            // Bersihkan setiap cell
            $columns = array_map(function ($value) {

                $value = (string) $value;

                $value = str_replace(
                    "\xC2\xA0",
                    ' ',
                    $value
                );

                return trim($value);

            }, $columns);

            // Abaikan kolom tambahan yang kosong
            $values = array_values(array_filter(
                $columns,
                fn($value) => $value !== ''
            ));

            // Tetap validasi jika ada beberapa kolom berisi data
            if (count($values) > 1) {

                fclose($stream);

                throw ValidationException::withMessages([
                    'mass_data' =>
                        "Kolom {$header} memiliki lebih dari satu cell berisi data pada baris "
                        . (count($rows) + 1),
                ]);
            }

            // Pertahankan baris kosong agar urutan tidak bergeser
            $rows[] = $values[0] ?? '';
        }

        fclose($stream);

        // Hapus header jika ikut tercopy
        if (
            isset($rows[0]) &&
            mb_strtolower(trim($rows[0])) ===
            mb_strtolower(trim($header))
        ) {
            array_shift($rows);
        }

        return array_values($rows);
    }

    private function normalizeMeasurement(
        string $measurement,
        int $line
    ): string {

        $value = mb_strtolower(trim($measurement));

        $value = preg_replace('/\s+/u', ' ', $value);

        $automatic = [
            'otomatis by erp',
            'automatic by erp',
            'automatic erp',
            'auto erp',
            'automatic',
            'otomatis',
            'auto',
        ];

        $manual = [
            'percentage',
            'manual percentage',
            'manual',
            'persentase',
        ];

        if (in_array($value, $automatic, true)) {
            return 'automatic';
        }

        if (in_array($value, $manual, true)) {
            return 'manual';
        }

        throw ValidationException::withMessages([
            'mass_data' =>
                "Measurement '{$measurement}' pada baris {$line} tidak valid.",
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PREVIEW MASS ADD
    |--------------------------------------------------------------------------
    */

    public function previewMass(Request $request)
    {
        $this->validateImport($request);

        $rows = collect($this->parseImport($request));

        $groups = $rows->groupBy(
            fn($row) => mb_strtolower($row['kpi'])
        )->map(function ($items) {
            return [
                'name' => $items->first()['kpi'],
                'items' => $items->values(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'groups' => $groups,

            'summary' => [
                'kpis' => $groups->count(),
                'items' => $rows->count(),

                'manual' => $rows
                    ->where('measurement_type', 'manual')
                    ->count(),

                'automatic' => $rows
                    ->where('measurement_type', 'automatic')
                    ->count(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | STORE MASS ADD
    |--------------------------------------------------------------------------
    */

    public function storeMass(Request $request)
    {
        $this->validateImport($request);

        // Parse ulang di server. Jangan mempercayai preview browser.

        $rows = collect($this->parseImport($request));

        $groups = $rows->groupBy(
            fn($row) => mb_strtolower($row['kpi'])
        );

        $result = DB::transaction(function () use ($request, $groups) {

            User::whereKey($request->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $createdKpis = 0;
            $createdItems = 0;
            $skippedItems = 0;

            $sortOrder = Kpi::where(
                'user_id',
                $request->user_id
            )->max('sort_order') ?? 0;

            foreach ($groups as $items) {

                $kpiName = $items->first()['kpi'];

                $kpi = Kpi::where('user_id', $request->user_id)
                    ->where('name', $kpiName)
                    ->where('period_type', $request->period_type)
                    ->whereDate('start_date', $request->start_date)
                    ->first();

                if (!$kpi) {

                    $kpi = Kpi::create([
                        'user_id' => $request->user_id,
                        'name' => $kpiName,
                        'period_type' => $request->period_type,
                        'start_date' => $request->start_date,
                        'sort_order' => ++$sortOrder,
                        'is_active' => true,
                        'created_by' => auth()->id(),
                    ]);

                    $createdKpis++;

                } elseif (!$kpi->is_active) {

                    throw ValidationException::withMessages([
                        'mass_data' =>
                            "KPI {$kpiName} sudah nonaktif. " .
                            'Gunakan tanggal versi baru.',
                    ]);
                }

                $itemOrder = $kpi->items()
                    ->max('sort_order') ?? 0;

                foreach ($items as $item) {

                    $existing = $kpi->items()
                        ->where('name', $item['checkpoint'])
                        ->exists();

                    if ($existing) {
                        $skippedItems++;
                        continue;
                    }

                    // Master yang sudah dinilai tidak ditambah
                    // secara langsung agar histori tetap konsisten.

                    if ($kpi->results()->exists()) {
                        throw ValidationException::withMessages([
                            'mass_data' =>
                                "KPI {$kpiName} sudah memiliki histori. " .
                                'Buat versi baru dengan tanggal berbeda.',
                        ]);
                    }

                    $kpi->items()->create([
                        'name' => $item['checkpoint'],

                        'required_evidence' =>
                            $item['required_evidence'] ?: null,

                        'measurement_type' =>
                            $item['measurement_type'],

                        'data_source' => null,

                        'is_evidence_required' =>
                            !empty($item['required_evidence']),

                        'sort_order' => ++$itemOrder,

                        'is_active' => true,
                    ]);

                    $createdItems++;
                }
            }

            return [
                'kpis' => $createdKpis,
                'items' => $createdItems,
                'skipped' => $skippedItems,
            ];
        });

        return response()->json([
            'success' => true,

            'message' =>
                "{$result['kpis']} KPI dan " .
                "{$result['items']} checkpoint berhasil ditambahkan. " .
                "{$result['skipped']} checkpoint duplikat dilewati.",

            'result' => $result,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | STORE MANUAL KPI
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',

            'period_type' =>
                'required|in:weekly,monthly,quarterly,yearly',

            'start_date' => 'required|date',

            'items' => 'required|array|min:1|max:1000',

            'items.*.name' =>
                'required|string|max:500|distinct:ignore_case',

            'items.*.required_evidence' =>
                'nullable|string|max:10000',

            'items.*.measurement_type' =>
                'required|in:manual,automatic',
        ]);

        DB::transaction(function () use ($data) {

            User::whereKey($data['user_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $exists = Kpi::where('user_id', $data['user_id'])
                ->where('name', $data['name'])
                ->where('period_type', $data['period_type'])
                ->whereDate('start_date', $data['start_date'])
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'name' => 'KPI tersebut sudah tersedia.',
                ]);
            }

            $kpi = Kpi::create([
                'user_id' => $data['user_id'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'period_type' => $data['period_type'],
                'start_date' => $data['start_date'],
                'created_by' => auth()->id(),
                'is_active' => true,
            ]);

            foreach ($data['items'] as $i => $item) {
                $kpi->items()->create([
                    'name' => $item['name'],

                    'required_evidence' =>
                        $item['required_evidence'] ?? null,

                    'measurement_type' =>
                        $item['measurement_type'],

                    'is_evidence_required' =>
                        !empty($item['required_evidence']),

                    'sort_order' => $i + 1,
                    'is_active' => true,
                ]);
            }
        });

        return back()->with(
            'success',
            'KPI berhasil ditambahkan.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL / EDIT
    |--------------------------------------------------------------------------
    */

    public function show(Kpi $kpi)
    {
        return response()->json(
            $kpi->load('user', 'items')
                ->loadCount('results')
        );
    }

    public function update(Request $request, Kpi $kpi)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'end_date' => 'nullable|date|after_or_equal:' .
                $kpi->start_date->format('Y-m-d'),
        ]);

        DB::transaction(function () use ($data, $kpi) {

            User::whereKey($kpi->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $kpi = Kpi::whereKey($kpi->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($kpi->results()->exists()) {
                throw ValidationException::withMessages([
                    'name' =>
                        'KPI sudah memiliki histori. Buat versi baru.',
                ]);
            }

            $duplicate = Kpi::where('user_id', $kpi->user_id)
                ->where('name', $data['name'])
                ->where('period_type', $kpi->period_type)
                ->whereDate('start_date', $kpi->start_date)
                ->where('id', '!=', $kpi->id)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'name' => 'Nama KPI sudah digunakan.',
                ]);
            }

            $kpi->update($data);
        });

        return back()->with(
            'success',
            'KPI berhasil diperbarui.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE CHECKPOINT
    |--------------------------------------------------------------------------
    */

    public function updateItem(Request $request, KpiItem $item)
    {
        $data = $request->validate([
            'name' => 'required|string|max:500',
            'required_evidence' => 'nullable|string|max:10000',
            'measurement_type' => 'required|in:manual,automatic',
            'data_source' => 'nullable|in:' .
                implode(',', array_keys(self::ERP_SOURCES)),
        ]);

        DB::transaction(function () use ($data, $item) {

            User::whereKey($item->kpi->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $item = KpiItem::whereKey($item->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($item->kpi->results()->exists()) {
                throw ValidationException::withMessages([
                    'name' =>
                        'KPI sudah memiliki histori. Buat versi baru.',
                ]);
            }

            $duplicate = KpiItem::where('kpi_id', $item->kpi_id)
                ->where('name', $data['name'])
                ->where('id', '!=', $item->id)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'name' => 'Checkpoint sudah tersedia.',
                ]);
            }

            if ($data['measurement_type'] === 'manual') {
                $data['data_source'] = null;
            }

            $data['is_evidence_required'] =
                !empty($data['required_evidence']);

            $item->update($data);
        });

        return back()->with(
            'success',
            'Checkpoint berhasil diperbarui.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | TOGGLE KPI
    |--------------------------------------------------------------------------
    */

    public function toggle(Kpi $kpi)
    {
        $kpi->update([
            'is_active' => !$kpi->is_active,
        ]);

        return back()->with(
            'success',
            'Status KPI berhasil diperbarui.'
        );
    }

    public function toggleItem(KpiItem $item)
    {
        $item->update([
            'is_active' => !$item->is_active,
        ]);

        return back()->with(
            'success',
            'Status checkpoint berhasil diperbarui.'
        );
    }
    private function range(Request $r): array
    {
        $v=$r->validate(['start_date'=>'required|date_format:Y-m-d','end_date'=>'required|date_format:Y-m-d|after_or_equal:start_date']);
        return [Date::parse($v['start_date']),Date::parse($v['end_date'])];
    }
    public function detail(Request $r, $userId)
    {
        $employee=User::findOrFail($userId);
        $start=$r->query('start_date',now()->startOfWeek()->toDateString());
        $end=$r->query('end_date',now()->endOfWeek()->toDateString());
        $r->merge(['start_date'=>$start,'end_date'=>$end]);
        $this->range($r);
        $kpis=Kpi::active()->where('user_id',$userId)->with('activeItems')->orderBy('sort_order')->get();
        $results=KpiResult::where('user_id',$userId)->whereDate('period_start',$start)->whereDate('period_end',$end)->get()->keyBy('kpi_item_id');
        return view('pages.kpi.detail',compact('employee','kpis','results','start','end'));
    }
public function getMom(Request $request)
{
    $validated = $request->validate([
        'start_date' => [
            'required',
            'date_format:Y-m-d'
        ],

        'end_date' => [
            'required',
            'date_format:Y-m-d',
            'after_or_equal:start_date'
        ],
    ]);

    $startDate = $validated['start_date'];
    $endDate   = $validated['end_date'];

    /*
    |--------------------------------------------------------------------------
    | KPI CONFIGURATION
    |--------------------------------------------------------------------------
    */

    $target = (float) ($request->validate(['target'=>'nullable|numeric|min:1'])['target'] ?? 4);

    $attendeeName = 'MR LEY';

    /*
    |--------------------------------------------------------------------------
    | GET MOM BY DATE RANGE
    |--------------------------------------------------------------------------
    */

    $moms = DB::table('moms')
        ->select(
            'id',
            'meeting_date',
            'subject',
            'attendees',
            'status',
            'write_by',
            'divisi'
        )
        ->whereBetween('meeting_date', [
            $startDate,
            $endDate
        ])
        ->orderBy('meeting_date', 'desc')
        ->orderBy('id', 'desc')
        ->get();

    /*
    |--------------------------------------------------------------------------
    | NORMALIZE ATTENDEE NAME
    |--------------------------------------------------------------------------
    | MR LEY
    | Mr. Ley
    | MR.LEY
    | mr ley
    |
    | Semuanya menjadi MRLEY.
    */

    $normalizeName = function ($name) {

        return preg_replace(
            '/[^A-Z0-9]/',
            '',
            strtoupper(trim((string) $name))
        );

    };

    $searchName = $normalizeName($attendeeName);

    /*
    |--------------------------------------------------------------------------
    | FILTER MOM WITH MR LEY
    |--------------------------------------------------------------------------
    */

    $results = $moms->map(function ($mom) use (
        $normalizeName,
        $searchName
    ) {

        $attendees = json_decode(
            $mom->attendees ?? '[]',
            true
        );

        if (!is_array($attendees)) {
            $attendees = [];
        }

        $attendees = collect($attendees)
            ->filter(fn ($person) => is_array($person))
            ->values();

        $hasAttendee = $attendees->contains(
            function ($person) use (
                $normalizeName,
                $searchName
            ) {

                return $normalizeName(
                    $person['name'] ?? ''
                ) === $searchName;

            }
        );

        if (!$hasAttendee) {
            return null;
        }

        return [
            'id' => $mom->id,

            'meeting_date' => $mom->meeting_date,

            'subject' => $mom->subject,

            'status' => $mom->status,

            'write_by' => $mom->write_by,

            'divisi' => $mom->divisi,

            'total_attendees' => $attendees->count(),

            'attendees' => $attendees->map(
                function ($person) use (
                    $normalizeName,
                    $searchName
                ) {

                    return [
                        'name' => $person['name'] ?? '-',

                        'position' =>
                            $person['position'] ?? '-',

                        'is_target' =>
                            $normalizeName(
                                $person['name'] ?? ''
                            ) === $searchName,
                    ];

                }
            )->values(),
        ];

    })->filter()->values();

    /*
    |--------------------------------------------------------------------------
    | CALCULATE PERCENTAGE
    |--------------------------------------------------------------------------
    */

    $total = $results->count();

    $percentage = $target > 0
        ? min(100, round(($total / $target) * 100, 2))
        : 0;

    /*
    |--------------------------------------------------------------------------
    | RESPONSE AJAX
    |--------------------------------------------------------------------------
    */

    return response()->json([

        'success' => true,

        'source' => 'MOM',

        'attendee' => $attendeeName,

        'start_date' => $startDate,

        'end_date' => $endDate,

        'target' => $target,

        'total' => $total,

        'percentage' => $percentage,

        'evidence' => $total . ' MOM',

        'data' => $results,
        'rows' => $results->map(fn($m) => ['id'=>$m['id'], 'date'=>Date::parse($m['meeting_date'])->format('d/m/Y'), 'subject'=>$m['subject'], 'attendees'=>collect($m['attendees'])->pluck('name')->implode(', ')])->values(),

    ]);
}

    public function getPengajuanHarga(Request $r)
    {
        [$s,$e]=$this->range($r);
        $today=Date::today();
        $rows=PengajuanHargaPekerjaan::with('kategori:id,name')->where('ppic_date','>=',$s->toDateString())->where('ppic_date','<',$e->addDay()->toDateString())->orderBy('ppic_date')->get()->map(function($job) use($today){
            $ppic=Date::parse($job->ppic_date)->startOfDay();
            $director=$job->directur_date ? Date::instance($job->directur_date)->startOfDay():null;
            $deadline=$ppic->addDays(2);
            $late=max(0,(int)$deadline->diffInDays($director??$today,false));
            $status=$director ? ($director->lt($ppic)?'invalid':($late?'late':'on_time')) : ($late?'overdue':'pending');
            $remark=trim((string)$job->director_remark);
            $deal=(bool)preg_match('/\b(?:proceed|proced|ok|deal)(?![a-z])/i',$remark) && !preg_match('/\b(?:not|no|belum|jangan|tidak)\s+(?:proceed|proced|ok|deal)/i',$remark);
            return ['id'=>$job->id,'ppic_date'=>$ppic->format('d/m/Y'),'deadline'=>$deadline->format('d/m/Y'),'directur_date'=>$director?->format('d/m/Y'),'status'=>$status,'late_days'=>$late,'po'=>$job->po_code,'article_code'=>$job->article_code,'jenis_pekerjaan'=>$job->kategori?->name??'-','deal'=>$deal,'director_remark'=>$remark];
        })->values();
        $counts=$rows->countBy('status');
        $on=$counts->get('on_time',0); $late=$counts->get('late',0); $over=$counts->get('overdue',0); $eligible=$on+$late+$over;
        return response()->json(['success'=>true,'source'=>'Pengajuan Harga','total'=>$rows->count(),'on_time'=>$on,'late'=>$late,'overdue'=>$over,'pending'=>$counts->get('pending',0),'invalid'=>$counts->get('invalid',0),'deal'=>$rows->where('deal',true)->count(),'eligible'=>$eligible,'percentage'=>$eligible?round($on/$eligible*100,2):null,'rows'=>$rows]);
    }
    public function saveDraft(Request $r,$userId)
    {
        [$s,$e]=$this->range($r); User::findOrFail($userId);
        $v=$r->validate(['items'=>'required|array','items.*.id'=>'required|integer|distinct','items.*.percentage'=>'nullable|numeric|min:0|max:100','items.*.evidence'=>'nullable|string|max:20000']);
        DB::transaction(function() use($v,$userId,$s,$e,$r){
            foreach($v['items'] as $row){
                $item=KpiItem::with('kpi')->whereKey($row['id'])->where('is_active',true)->whereHas('kpi',fn($q)=>$q->where('user_id',$userId)->where('is_active',true))->firstOrFail();
                $key=['kpi_item_id'=>$item->id,'user_id'=>$userId,'period_start'=>$s->toDateString(),'period_end'=>$e->toDateString()];
                $result=KpiResult::firstOrNew($key); abort_if($result->exists && $result->status!=='draft',409,'Result is locked');
                $source=$this->source($item); $snapshot=null; $score=$row['percentage']??null;
                if($source==='mom'||$source==='harga'){
                    $req=Request::create('/','GET',['start_date'=>$s->toDateString(),'end_date'=>$e->toDateString(),'target'=>$item->target>0?$item->target:4]);
                    $snapshot=($source==='mom'?$this->getMom($req):$this->getPengajuanHarga($req))->getData(true); $score=$snapshot['percentage'];
                } elseif($item->measurement_type==='automatic'){continue;}
                $result->fill(['target'=>$item->target,'percentage'=>$score,'total_qty'=>$snapshot['total']??null,'actual_qty'=>$snapshot['on_time']??$snapshot['total']??null,'kpi_weight'=>$item->kpi->weight,'item_weight'=>$item->weight,'measurement_type'=>$item->measurement_type,'evidence'=>['description'=>$source?null:($row['evidence']??'')],'source_snapshot'=>$snapshot,'item_snapshot'=>['name'=>$item->name,'required_evidence'=>$item->required_evidence],'status'=>'draft','evaluated_by'=>$r->user()->id,'last_synced_at'=>$snapshot?now():null])->save();
            }
        });
        return response()->json(['success'=>true]);
    }
    private function source(KpiItem $item): ?string
    {
        if($item->measurement_type!=='automatic')return null;
        $s=strtolower((string)$item->data_source.' '.$item->name);
        if(preg_match('/\bmom\b|weekly team meeting/',$s))return 'mom';
        if(preg_match('/pengajuan[ _-]*harga|open actions followed up/',$s))return 'harga';
        return null;
    }
}
