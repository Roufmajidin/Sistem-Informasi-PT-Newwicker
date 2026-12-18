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
    |----------------------------------------------------------------------
    | MASTER QUESTIONNAIRE (independent of existing KPI result workflow)
    |----------------------------------------------------------------------
    */

    private function ensureQuestionnaireSchema(): void
    {
        abort_unless(
            \Illuminate\Support\Facades\Schema::hasTable('kpi_questionnaires')
                && \Illuminate\Support\Facades\Schema::hasTable('kpi_questionnaire_questions'),
            503,
            'Import database/kpi_questionnaires.sql first.'
        );
    }

    private function sharedQuestionnaireQuery()
    {
        return \App\Models\KpiQuestionnaire::query()
            ->where('target_role', 'director')
            ->where('evaluator_role', 'both');
    }

    public function questionnaireIndex(Request $request)
    {
        abort_unless($request->user(), 403);
        $this->ensureQuestionnaireSchema();

        // One category is shared by both evaluators. Legacy role-specific masters remain stored.
        return response()->json([
            'questionnaires' => $this->sharedQuestionnaireQuery()
                ->with('questions')->orderByDesc('is_active')->orderBy('id')->get(),
            'target_role' => 'Director',
            'evaluators' => ['Head of Production', 'Sample Designer'],
            'rating_scale' => [1 => 20, 2 => 40, 3 => 60, 4 => 80, 5 => 100],
        ]);
    }

    private function validateQuestionnaire(Request $request, ?int $id = null): array
    {
        if (is_string($request->input('point_name'))) {
            $request->merge(['point_name' => trim($request->input('point_name'))]);
        }

        $questionInput = $request->input('questions');
        if (is_array($questionInput)) {
            $request->merge(['questions' => array_values(array_map(function ($row) {
                if (is_array($row) && is_string($row['question'] ?? null)) {
                    $row['question'] = trim($row['question']);
                }
                return $row;
            }, $questionInput))]);
        }

        $unique = \Illuminate\Validation\Rule::unique('kpi_questionnaires', 'point_name')
            ->where(fn ($q) => $q->where('target_role', 'director')->where('evaluator_role', 'both'));
        if ($id !== null) {
            $unique->ignore($id);
        }

        $validated = $request->validate([
            'point_name' => ['bail', 'required', 'string', 'max:255', $unique],
            'required_evidence' => ['nullable', 'string', 'max:10000'],
            'questions' => ['required', 'array', 'min:1', 'max:255'],
            'questions.*' => ['required', 'array:question'],
            'questions.*.question' => ['required', 'string', 'max:1000', 'distinct:ignore_case'],
        ]);

        return $validated;
    }

    private function writeQuestionnaire(Request $request, ?int $id = null)
    {
        abort_unless($request->user(), 403);
        $this->ensureQuestionnaireSchema();
        $validated = $this->validateQuestionnaire($request, $id);

        try {
            $master = DB::transaction(function () use ($request, $id, $validated) {
                $master = $id === null
                    ? new \App\Models\KpiQuestionnaire()
                    : $this->sharedQuestionnaireQuery()->lockForUpdate()->findOrFail($id);

                $master->fill([
                    'target_role' => 'director',
                    'evaluator_role' => 'both',
                    'point_name' => $validated['point_name'],
                    'required_evidence' => $validated['required_evidence'] ?? null,
                    'updated_by' => $request->user()->id,
                ]);
                // Keep existing optional KPI item links when editing a category.
                if (!$master->exists) {
                    $master->created_by = $request->user()->id;
                    $master->is_active = true;
                }
                $master->save();

                foreach ($validated['questions'] as $index => $row) {
                    $master->questions()->updateOrCreate(
                        ['sort_order' => $index + 1],
                        ['question' => $row['question'], 'weight' => 1]
                    );
                }
                // Only remove surplus slots within this shared master, never legacy masters.
                $master->questions()->where('sort_order', '>', count($validated['questions']))->delete();
                return $master->load('questions');
            });
        } catch (\Illuminate\Database\QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                throw ValidationException::withMessages([
                    'point_name' => 'A shared questionnaire category with this title already exists.',
                ]);
            }
            throw $exception;
        }

        return response()->json([
            'message' => $id === null ? 'Category added.' : 'Category updated.',
            'questionnaire' => $master,
        ], $id === null ? 201 : 200);
    }

    public function questionnaireStore(Request $request)
    {
        return $this->writeQuestionnaire($request);
    }

    public function questionnaireUpdate(Request $request, int $questionnaire)
    {
        return $this->writeQuestionnaire($request, $questionnaire);
    }

    public function questionnaireStatus(Request $request, int $questionnaire)
    {
        abort_unless($request->user(), 403);
        $this->ensureQuestionnaireSchema();
        $data = $request->validate(['is_active' => ['required', 'boolean']]);

        $master = DB::transaction(function () use ($request, $questionnaire, $data) {
            $master = $this->sharedQuestionnaireQuery()->lockForUpdate()->findOrFail($questionnaire);
            $master->is_active = (bool) $data['is_active'];
            $master->updated_by = $request->user()->id;
            $master->save();
            return $master;
        });

        return response()->json([
            'message' => $master->is_active ? 'Questionnaire activated.' : 'Questionnaire deactivated.',
            'is_active' => $master->is_active,
        ]);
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
        $v = $r->validate(['start_date' => 'required|date_format:Y-m-d', 'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date']);
        return [Date::parse($v['start_date']), Date::parse($v['end_date'])];
    }
    private function submissionRoles($userId): array
    {
        return ['CEO' => 190];
    }
    private function submissionKey($userId, $start, $end): array
    {
        return ['user_id' => $userId, 'period_start' => $start, 'period_end' => $end];
    }
    private function canEditSubmission(Request $r, $submission): bool
    {
        return $submission && (int) $submission->created_by === (int) $r->user()->id && $submission->status === 'draft';
    }
    public function detail(Request $r, $userId)
    {
        // return view('pages.maintenance.index');
        abort_unless($r->user(), 403);
        $employee = User::findOrFail($userId);
        if (!$r->filled('start_date') && !$r->filled('end_date') && !$r->has('create')) {
            $isInfo = $this->canVerifyMonthly($r);
            $submissions = DB::table('kpi_submissions')->where('user_id', $userId)->where(function ($q) use ($r, $isInfo) {
                $q->whereIn('status', ['published', 'submitted', 'approved']);
                if (!$isInfo)
                    $q->orWhere(fn($d) => $d->where('status', 'draft')->where('created_by', $r->user()->id));
            })->orderByDesc('period_end')->get();
            $signedIds = $submissions->isEmpty() ? [] : DB::table('kpi_submission_reviews')->whereIn('submission_id', $submissions->pluck('id'))->distinct()->pluck('submission_id')->all();
            return view('pages.kpi.submissions', compact('employee', 'submissions', 'signedIds', 'isInfo'));
        }
        $start = $r->query('start_date', now()->startOfWeek()->toDateString());
        $end = $r->query('end_date', now()->endOfWeek()->toDateString());
        $r->merge(['start_date' => $start, 'end_date' => $end]);
        $this->range($r);
        $submission = DB::table('kpi_submissions')->where($this->submissionKey($userId, $start, $end))->first();
        abort_if($submission && $submission->status === 'draft' && (!$this->canEditSubmission($r, $submission) || $this->canVerifyMonthly($r)), 404);
        abort_if(!$submission && $this->canVerifyMonthly($r), 403);
        $canEdit = (!$submission || $this->canEditSubmission($r, $submission)) && !$r->boolean("readonly");
        if ($r->query('questionnaire_evidence') === 'design_brief') {
            $v = $r->validate(['item_id' => 'required|integer']);
            $item = KpiItem::whereKey($v['item_id'])->where('is_active', true)
                ->whereHas('kpi', fn ($q) => $q->where('user_id', $userId)->where('is_active', true))
                ->firstOrFail();
            abort_unless($this->source($item) === 'design_brief', 404);
            // Keep a saved questionnaire snapshot for locked / read-only assessments.
            if (!$canEdit) {
                $stored = KpiResult::where('user_id', $userId)
                    ->where('kpi_item_id', $item->id)->whereDate('period_start', $start)
                    ->whereDate('period_end', $end)->first();
                $snapshot = $stored?->source_snapshot;
                if (is_string($snapshot)) {
                    $snapshot = json_decode($snapshot, true);
                }
                if (is_array($snapshot) && ($snapshot['source'] ?? null) === 'design_brief') {
                    return response()->json($snapshot + ['is_snapshot' => true])
                        ->header('Cache-Control', 'private, no-store');
                }
            }
            [$s, $e] = $this->range($r);
            return response()->json($this->designBriefEvidence((int) $userId, $s, $e))
                ->header('Cache-Control', 'private, no-store');
        }
        $canEditMonthly = !$submission || $this->canEditSubmission($r, $submission);
        $roles = $this->submissionRoles($userId);
        $reviewNames = collect();
        $reviews = $submission ? DB::table('kpi_submission_reviews')->where('submission_id', $submission->id)->get()->keyBy('role') : collect();
        $kpis = Kpi::active()->where('user_id', $userId)->with('activeItems')->orderBy('sort_order')->get();
        $results = KpiResult::where('user_id', $userId)->whereDate('period_start', $start)->whereDate('period_end', $end)->get()->keyBy('kpi_item_id');
        // Legacy assessments without a submission must retain their original evaluator.
        if (!$submission) {
            $owners = $results->pluck('evaluated_by')->filter()->unique()->values();
            $canEditMonthly = $owners->isEmpty() || ($owners->count() === 1 && (int) $owners[0] === (int) $r->user()->id);
        }
        $monthlyKey = ['user_id' => $userId, 'period_start' => $start, 'period_end' => $end];
        $monthly = \Illuminate\Support\Facades\Schema::hasTable('kpi_monthly_reviews') ? DB::table('kpi_monthly_reviews')->where($monthlyKey)->first() : null;
        $monthlyData = json_decode($monthly->data ?? '{}', true) ?: [];
        $canVerify = $this->canVerifyMonthly($r);
        $canEditMonthly = $canEditMonthly && !$r->boolean("readonly");
        $canEditReview = $canVerify && !$r->boolean("readonly") && ($submission && $submission->status === "published");
        $canSubmitReview = $canEditReview && $submission && $submission->status === "published";
        if ($r->filled('monthly_item') && $r->filled('attachment')) {
            abort_unless($r->user(), 403);
            $file = collect($monthlyData['rows'][$r->query('monthly_item')]['files'] ?? [])->firstWhere('id', $r->query('attachment'));
            abort_unless($file && str_starts_with($file['path'], 'kpi-monthly/'), 404);
            return \Illuminate\Support\Facades\Storage::disk('local')->download($file['path'], $file['name'], ['X-Content-Type-Options' => 'nosniff']);
        }
        $groupEvidence = DB::table('kpi_group_evidence')->where('user_id', $userId)->where('period_start', $start)->where('period_end', $end)->whereIn('kpi_id', $kpis->pluck('id'))->get()->mapWithKeys(fn($g) => [$g->kpi_id => ['remark' => $g->remark, 'attachments' => json_decode($g->attachments, true) ?: []]])->all();
        if ($r->has('attachment') && $r->filled('group')) {
            abort_unless($r->user(), 403);
            $file = collect($groupEvidence[(int) $r->query('group')]['attachments'] ?? [])->firstWhere('id', $r->query('attachment'));
            abort_unless($file && str_starts_with($file['path'], 'kpi-group-evidence/'), 404);
            return \Illuminate\Support\Facades\Storage::disk('local')->download($file['path'], $file['name'], ['X-Content-Type-Options' => 'nosniff']);
        }
        if ($r->has('attachment')) {
            abort_unless($r->user(), 403);
            $result = $results->get((int) $r->query('item'));
            $file = collect($result?->evidence['attachments'] ?? [])->firstWhere('id', $r->query('attachment'));
            abort_unless($file && str_starts_with($file['path'], 'kpi-evidence/'), 404);
            return \Illuminate\Support\Facades\Storage::disk('local')->download($file['path'], $file['name'], ['X-Content-Type-Options' => 'nosniff']);
        }
        $sources = $kpis->flatMap(fn($kpi) => $kpi->activeItems)->mapWithKeys(fn($item) => [$item->id => $this->source($item)])->all();
        return view('pages.kpi.detail', compact('employee', 'kpis', 'results', 'start', 'end', 'sources', 'groupEvidence', 'monthlyData', 'canVerify', 'submission', 'canEdit', 'canEditMonthly', 'canEditReview', 'canSubmitReview', 'roles', 'reviewNames', 'reviews'));
    }
    /**
     * Monthly questionnaire evidence for this assessment's employee only.
     * Each submitted evaluator/month is equally weighted, irrespective of question count.
     */
    private function designBriefEvidence(int $userId, Date $s, Date $e): array
    {
        $firstMonth = $s->startOfMonth()->toDateString();
        $lastMonth = $e->startOfMonth()->toDateString();
        $available = \Illuminate\Support\Facades\Schema::hasTable('kpi_questionnaire_answers');
        $response = [
            'success' => true, 'source' => 'design_brief', 'available' => $available,
            'start_date' => $s->toDateString(), 'end_date' => $e->toDateString(),
            'period_start' => $firstMonth, 'period_end' => $lastMonth,
            'total' => 0, 'actual' => 0, 'total_points' => 0,
            'percentage' => null, 'invalid' => 0, 'rows' => [],
        ];
        if (!$available) {
            return $response;
        }

        // Use the saved category label and the stable seed identifier to retain history
        // if the administrator later changes the title of the shared design brief.
        $masterAvailable = \Illuminate\Support\Facades\Schema::hasTable('kpi_questionnaires');
        $records = DB::table('kpi_questionnaire_answers as a')
            ->leftJoin('users as u', 'u.id', '=', 'a.user_id')
            ->where('a.target_user_id', $userId)
            ->whereBetween('a.periode', [$firstMonth, $lastMonth])
            ->where(function ($q) use ($masterAvailable) {
                $q->where('a.category_snapshot', 'Design brief is clear and available');
                if ($masterAvailable) {
                    $q->orWhereIn('a.questionnaire_id', DB::table('kpi_questionnaires')
                        ->select('id')->where('seed_code', 'director-shared-design-brief'));
                }
            })
            ->orderBy('a.periode')->orderBy('a.tanggal_isi')->orderBy('a.id')
            ->get(['a.id', 'a.user_id', 'a.periode', 'a.tanggal_isi',
                'a.point', 'a.nilai', 'a.question_snapshot', 'u.name as user_name']);

        $rows = $records->groupBy(fn ($a) => $a->user_id . '|' . $a->periode)
            ->map(function ($answers) {
                $first = $answers->first();
                $valid = $answers->every(static fn ($answer) =>
                    is_numeric($answer->nilai) && (int) $answer->nilai >= 1 && (int) $answer->nilai <= 5);
                $count = $answers->count();
                $details = $answers->map(static fn ($answer) => [
                    'point' => (int) $answer->point, 'question' => $answer->question_snapshot,
                    'rating' => (int) $answer->nilai,
                    'percentage' => (int) $answer->nilai >= 1 && (int) $answer->nilai <= 5
                        ? (int) $answer->nilai * 20 : null,
                ])->values()->all();
                return [
                    'user_id' => (int) $first->user_id,
                    'user' => $first->user_name ?: 'User #' . $first->user_id,
                    'period' => Date::parse($first->periode)->format('F Y'),
                    'submission' => Date::parse($answers->max('tanggal_isi'))->format('d/m/Y H:i'),
                    'count' => $count, 'answers' => $details,
                    'score' => $valid && $count ? round($answers->avg('nilai') * 20, 2) : null,
                ];
            })->values();

        $eligible = $rows->filter(fn ($row) => $row['score'] !== null);
        $total = $eligible->count();
        $sum = round($eligible->sum('score'), 2);
        return array_replace($response, [
            'total' => $rows->count(), 'actual' => $total,
            'total_points' => $sum, 'percentage' => $total ? round($sum / $total, 2) : null,
            'invalid' => $rows->count() - $total, 'rows' => $rows->all(),
        ]);
    }

    public function getMom(Request $request)
    {
        [$start, $end] = $this->range($request);
        $normalize = static fn($v) => preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) $v)));
        $aliases = ['MRLEY', 'STANLEY', 'STANLEYTANS'];
        $matches = static fn($v) => in_array($normalize($v), $aliases, true);
        $decode = static function ($v) {
            return is_array($v) ? $v : (json_decode((string) $v, true) ?: []); };
        // MOM discussion storage: verify these candidate column names against the MOM schema.
        $columns = \Illuminate\Support\Facades\Schema::getColumnListing('moms');
        $discussionColumn = collect(['discussions', 'subjects', 'discussion', 'details', 'detail', 'items', 'subject_details', 'descriptions', 'description', 'data'])->first(fn($c) => in_array($c, $columns, true));
        abort_unless($discussionColumn, 422, 'MOM discussion column not found. Check MOM schema.');
        $moms = DB::table('moms')->select(array_unique(['id', 'meeting_date', 'subject', 'attendees', 'status', 'write_by', 'divisi', $discussionColumn]))
            ->where('meeting_date', '>=', $start->toDateString())->where('meeting_date', '<', $end->copy()->addDay()->toDateString())
            ->orderByDesc('meeting_date')->orderByDesc('id')->get();
        $results = $moms->map(function ($mom) use ($decode, $matches, $discussionColumn) {
            $attendees = collect($decode($mom->attendees))->filter(fn($p) => is_array($p))->values();
            $hasAttendance = $attendees->contains(fn($p) => $matches($p['name'] ?? ''));
            // Only MOM with a matching target attendee counts toward the monthly target.
            if (!$hasAttendance)
                return null;
            $raw = $decode($mom->{$discussionColumn});
            $raw = $raw['subjects'] ?? $raw['discussions'] ?? $raw['items'] ?? $raw['details'] ?? $raw;
            $discussion = collect($raw)->filter(fn($p) => is_array($p))->filter(function ($p) use ($matches, $attendees) {
                // MOM stores the speaker as personId, linked to attendees.id.
                $personId = $p['personId'] ?? $p['person_id'] ?? null;
                if ($personId !== null && (string) $personId !== '') {
                    $attendee = $attendees->first(fn($a) => isset($a['id']) && (string) $a['id'] === (string) $personId);
                    if ($attendee !== null)
                        return $matches($attendee['name'] ?? '');
                }
                $person = $p['person'] ?? $p['person_name'] ?? $p['name'] ?? $p['person_position'] ?? $p['speaker'] ?? '';
                if (is_array($person))
                    $person = $person['name'] ?? '';
                return $matches($person);
            })->map(fn($p) => ['description' => trim((string) ($p['description'] ?? $p['uraian'] ?? '')), 'notes' => trim((string) ($p['notes'] ?? $p['note'] ?? ''))])->values();
            // Each qualifying MOM contributes 25 points; the monthly KPI is capped at 100.
            // Discussion and notes remain available as evidence but do not change the count.
            $score = 25;
            return ['id' => $mom->id, 'meeting_date' => $mom->meeting_date, 'date' => Date::parse($mom->meeting_date)->format('d/m/Y'), 'subject' => $mom->subject, 'status' => $mom->status, 'write_by' => $mom->write_by, 'divisi' => $mom->divisi, 'total_attendees' => $attendees->count(), 'attendees' => $attendees->map(fn($p) => ['name' => $p['name'] ?? '-', 'position' => $p['position'] ?? '-', 'is_target' => $matches($p['name'] ?? '')])->values(), 'discussion' => $discussion, 'score' => $score];
        })->filter()->values();
        $target = 4;
        $total = $results->count();
        $percentage = min(100, round($total / $target * 100, 2));
        return response()->json(['success' => true, 'source' => 'MOM', 'attendee' => 'Mr Ley / Stanley / Stanley Tans', 'start_date' => $start->toDateString(), 'end_date' => $end->toDateString(), 'total' => $total, 'target' => $target, 'total_points' => $results->sum('score'), 'scope' => 'MOM with Mr Ley / Stanley / Stanley Tans in selected period', 'percentage' => $percentage, 'evidence' => $results->count() . ' MOM', 'data' => $results, 'rows' => $results->map(fn($m) => array_merge($m, ['attendees' => collect($m['attendees'])->pluck('name')->implode(', ')]))->values()]);
    }

    public function getPengajuanHarga(Request $r)
    {
        [$s, $e] = $this->range($r);
        $today = Date::today();
        $rows = PengajuanHargaPekerjaan::with('kategori:id,name')->where('ppic_date', '>=', $s->toDateString())->where('ppic_date', '<', $e->addDay()->toDateString())->orderBy('ppic_date')->get()->map(function ($job) use ($today) {
            $ppic = Date::parse($job->ppic_date)->startOfDay();
            $director = $job->directur_date ? Date::parse($job->directur_date)->startOfDay() : null;
            $deadline = $ppic->addDays(2);
            $late = max(0, (int) $deadline->diffInDays($director ?? $today, false));
            $status = $director ? ($director->lt($ppic) ? 'invalid' : ($late ? 'late' : 'on_time')) : ($late ? 'overdue' : 'pending');
            $remark = trim((string) $job->director_remark);
            $deal = (bool) preg_match('/\b(?:proceed|proced|ok|deal)(?![a-z])/i', $remark) && !preg_match('/\b(?:not|no|belum|jangan|tidak)\s+(?:proceed|proced|ok|deal)/i', $remark);
            return ['id' => $job->id, 'ppic_date' => $ppic->format('d/m/Y'), 'deadline' => $deadline->format('d/m/Y'), 'directur_date' => $director?->format('d/m/Y'), 'status' => $status, 'late_days' => $late, 'score' => !$director || $status === 'invalid' ? 0 : max(0, 100 - 25 * $late), 'po' => $job->po_code, 'article_code' => $job->article_code, 'jenis_pekerjaan' => $job->kategori?->name ?? '-', 'deal' => $deal, 'director_remark' => $remark];
        })->values();
        $counts = $rows->countBy('status');
        $on = $counts->get('on_time', 0);
        $late = $counts->get('late', 0);
        $over = $counts->get('overdue', 0);
        $eligible = $rows->count() - $counts->get('invalid', 0);
        return response()->json(['success' => true, 'source' => 'Pengajuan Harga', 'total' => $rows->count(), 'on_time' => $on, 'late' => $late, 'overdue' => $over, 'pending' => $counts->get('pending', 0), 'invalid' => $counts->get('invalid', 0), 'deal' => $rows->where('deal', true)->count(), 'eligible' => $eligible, 'percentage' => $eligible ? round($rows->where('status', '!=', 'invalid')->avg('score'), 2) : null, 'rows' => $rows]);
    }
    public function getWorkReady(Request $r, string $source)
    {
        abort_unless(in_array($source, ['cad', 'bom', 'pps', 'spk', 'sm'], true), 404);
        [$s, $e] = $this->range($r);
        if ($source === 'sm')
            return $this->getSmEvidence($s, $e);
        if ($source === 'spk')
            return $this->getSpkEvidence($s, $e);
        if ($source === 'pps') {
            // Keep the existing ERP source key for routes and saved KPI configuration.
            $columns = \Illuminate\Support\Facades\Schema::getColumnListing('pass_cards');
            $commentColumn = collect(['comment_mr_ley', 'mr_ley_comment', 'comment', 'comments', 'director_comment', 'remark'])->first(fn($c) => in_array($c, $columns, true));
            abort_unless(in_array('master_sample', $columns, true), 422, 'Passcard master_sample column is missing.');
            $fields = ['id', 'card_date', 'po_no', 'article_code', 'pass_mr_ley', 'sign_date', 'bom', 'cad', 'master_sample'];
            if ($commentColumn)
                $fields[] = $commentColumn;
            $checked = static fn($value) => in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
            $rows = DB::table('pass_cards')->select($fields)
                ->where('card_date', '>=', $s->toDateString())
                ->where('card_date', '<', $e->addDay()->toDateString())
                ->orderByDesc('card_date')->orderByDesc('id')->get()
                ->map(function ($c) use ($checked, $commentColumn) {
                    $approved = $checked($c->pass_mr_ley);
                    $bom = $checked($c->bom);
                    $cad = $checked($c->cad);
                    $master = $checked($c->master_sample);
                    return [
                        'id' => $c->id,
                        'date' => Date::parse($c->card_date)->format('d/m/Y'),
                        'po' => $c->po_no,
                        'article_code' => $c->article_code,
                        'approved' => $approved,
                        'sign_date' => $c->sign_date ? Date::parse($c->sign_date)->format('d/m/Y') : null,
                        'comment' => $commentColumn ? $c->{$commentColumn} : null,
                        'bom' => $bom,
                        'cad' => $cad,
                        'master_sample' => $master,
                        'score' => $approved ? 25 * (1 + (int) $bom + (int) $cad + (int) $master) : 0
                    ];
                });
            $total = $rows->count();
            $points = $rows->sum('score');
            return response()->json([
                'success' => true,
                'source' => $source,
                'total' => $total,
                'actual' => $rows->where('approved', true)->count(),
                'total_points' => $points,
                'complete' => $rows->where('score', 100)->count(),
                'comment_available' => (bool) $commentColumn,
                'percentage' => $total ? round($points / $total, 2) : null,
                'rows' => $rows
            ]);
        }
        // Target: released NWS/NWD purchase orders, not the number of Pass Cards.
        $orders = \App\Models\Po::query()->select('id', 'order_no', 'release_date')
            ->where(function ($q) {
                $q->whereRaw("UPPER(TRIM(order_no)) LIKE ?", ['NWS%'])->orWhereRaw("UPPER(TRIM(order_no)) LIKE ?", ['NWD%']); })
            ->where('release_date', '>=', $s->toDateString())
            ->where('release_date', '<', $e->addDay()->toDateString())
            ->orderBy('release_date')->orderBy('id')->get();
        $normalize = static fn($v) => strtoupper(preg_replace('/\s+/', '', trim((string) $v)));
        $key = static fn($po, $code) => $normalize($po) . '|' . $normalize($code);
        // Director signature is the completion criterion for both CAD and BOM.
        $cards = DB::table('pass_cards')->select('id', 'po_id', 'detail_po_id', 'card_date', 'po_no', 'article_code', 'cad', 'bom', 'pass_mr_ley', 'sign_date', 'signed_by')
            ->where(function ($q) use ($e) {
                $q->where('card_date', '<', $e->addDay()->toDateString())
                    ->orWhere('sign_date', '<', $e->addDay()->toDateString());
            })
            ->orderByDesc('id')->get();
        $byDetail = $cards->filter(fn($c) => $c->detail_po_id)->groupBy('detail_po_id');
        $byCode = $cards->filter(fn($c) => !$c->detail_po_id)->groupBy(fn($c) => $key($c->po_no, $c->article_code));
        $isSigned = static fn($c) => (int) $c->pass_mr_ley === 1 && $c->sign_date
            && $c->sign_date >= $s->toDateString() && $c->sign_date <= $e->toDateString();
        $items = \App\Models\DetailPo::query()->select('id', 'po_id', 'detail')
            ->whereIn('po_id', $orders->pluck('id'))->orderBy('id')->get()->groupBy('po_id');
        $rows = collect();
        $poList = [];
        foreach ($orders as $po) {
            $poItems = [];
            $rawItems = $items->get($po->id, collect());
            foreach ($rawItems as $item) {
                $d = $item->detail ?? [];
                if (is_string($d))
                    $d = json_decode($d, true) ?: [];
                if (!is_array($d))
                    $d = [];
                $d = array_change_key_case($d, CASE_LOWER);
                $nwCode = trim((string) ($d['nw_code'] ?? ''));
                if ($nwCode === '' || $nwCode === '-') {
                    $nwCode = trim((string) ($d['article_nr_'] ?? ''));
                }
                $code = $nwCode;
                $name = trim((string) ($d['description'] ?? $d['nw_description'] ?? $d['nama'] ?? $d['item'] ?? ''));
                if (strtoupper(preg_replace("/\\s+/", " ", $name)) === "COLOR SWATCH")
                    continue;
                // Ignore spreadsheet footer/empty rows, retain named items without a code.
                if (($name === '' || $name === '-') && (!is_numeric($d['qty'] ?? null) || (float) $d['qty'] <= 0))
                    continue;
                $poItems[] = ['nw_code' => $nwCode, 'article_code' => $code, 'product_name' => $name];
                $matches = $byDetail->get($item->id, collect())->filter(fn($c) => !$c->po_id || (int) $c->po_id === (int) $po->id);
                if ($matches->isEmpty() && $code !== '' && $code !== '-') {
                    $matches = $byCode->get($key($po->order_no, $code), collect())->filter(fn($c) => !$c->po_id || (int) $c->po_id === (int) $po->id);
                }
                $signed = $matches->filter($isSigned)->sortByDesc('sign_date')->first();
                $card = $signed ?? $matches->first();
                $rows->push([
                    'id' => $item->id,
                    'date' => Date::parse($po->release_date)->format('d/m/Y'),
                    'po' => $po->order_no,
                    'article_code' => $code,
                    'product_name' => $name,
                    'has_card' => (bool) $card,
                    'card_date' => $card?->card_date ? Date::parse($card->card_date)->format('d/m/Y') : null,
                    'sign_date' => $card?->sign_date ? Date::parse($card->sign_date)->format('d/m/Y') : null,
                    'signed_by' => $card?->signed_by,
                    'pass_mr_ley' => (bool) ($card?->pass_mr_ley ?? false),
                    'complete' => (bool) $signed,
                    'href' => url($source === 'bom' ? '/bom' : '/cad') . '?' . http_build_query(['find_artl' => $code])
                ]);
            }
            $poList[] = ['po' => $po->order_no, 'date' => Date::parse($po->release_date)->format('d/m/Y'), 'raw_count' => $rawItems->count(), 'items' => $poItems];
        }
        $total = $rows->count();
        $actual = $rows->where('complete', true)->count();
        return response()->json([
            'success' => true,
            'source' => $source,
            'total' => $total,
            'actual' => $actual,
            'po_count' => $orders->count(),
            'po_list' => $poList,
            'start_date' => $s->format('d/m/Y'),
            'end_date' => $e->format('d/m/Y'),
            'percentage' => $total ? round($actual / $total * 100, 2) : null,
            'rows' => $rows
        ]);
    }

    private function getSmEvidence(Date $start, Date $end)
    {
        $rows = \App\Models\MonitoringIssue::query()
            ->with('reporter:id,name')
            ->whereIn('status', ['open', 'following', 'done'])
            ->where('created_at', '>=', $start->toDateString())
            ->where('created_at', '<', $end->addDay()->toDateString())
            ->orderByDesc('created_at')->orderByDesc('id')->get()
            ->map(function ($issue) {
                $comment = trim((string) $issue->follow_director);
                $hasComment = $comment !== '';
                $score = !$hasComment ? 0 : ($issue->status === 'done' ? 100 : 75);
                return [
                    'id' => $issue->id,
                    'date' => $issue->created_at->format('d/m/Y'),
                    'reporter' => $issue->reporter?->name ?? '-',
                    'problem' => $issue->problem,
                    'impact' => $issue->potential_impact,
                    'director_comment' => $comment,
                    'status' => $issue->status,
                    'score' => $score,
                    'has_comment' => $hasComment
                ];
            });
        $total = $rows->count();
        return response()->json([
            'success' => true,
            'source' => 'sm',
            'total' => $total,
            'actual' => $rows->where('has_comment', true)->count(),
            'closed' => $rows->where('status', 'done')->count(),
            'percentage' => $total ? round($rows->avg('score'), 2) : null,
            'href' => url('/sm'),
            'rows' => $rows
        ]);
    }

    private function getSpkEvidence(Date $start, Date $end)
    {
        $today = Date::today();
        // The selected period determines which SPKs qualify, not the incoming cutoff.
        // Include incoming in later months up to today for those same SPKs.
        $cutoff = $today;
        $rows = collect();
        $parse = static function ($value) {
            if (!is_string($value) || trim($value) === '' || trim($value) === '-')
                return null;
            foreach (['d/m/Y', 'd-M-Y', 'Y-m-d', 'd/m/y'] as $format) {
                try {
                    $date = Date::createFromFormat('!' . $format, trim($value));
                    if ($date && strcasecmp($date->format($format), trim($value)) === 0)
                        return $date;
                } catch (\Throwable $ex) {
                }
            }
            return null;
        };
        \App\Models\Spk::query()->select(['id', 'data', 'status'])->chunkById(200, function ($batch) use ($start, $end, $cutoff, $parse, $rows) {
            $selected = [];
            foreach ($batch as $spk) {
                $data = is_string($spk->data) ? json_decode($spk->data, true) : $spk->data;
                if (!is_array($data))
                    continue;
                // Exclude finishing from all KPI evidence and totals.
                if (stripos((string) ($data['kategori'] ?? ''), 'finishing') !== false)
                    continue;
                $received = $parse($data['tgl_terima'] ?? null);
                if (!$received || $received->gt($cutoff))
                    continue;
                $deadline = $parse($data['tgl_selesai'] ?? null);
                $receivedInRange = $received->gte($start) && $received->lte($end);
                $deadlineInRange = $deadline && $deadline->gte($start) && $deadline->lte($end);
                // Only received date OR target completion date inside selected KPI period.
                if (!$receivedInRange && !$deadlineInRange)
                    continue;
                $selected[$spk->id] = [$spk, $data, $received];
            }
            if (!$selected)
                return;
            $incoming = \App\Models\ProductionTimeline::query()
                ->whereIn('spk_id', array_keys($selected))->whereRaw("LOWER(TRIM(type)) = 'in'")
                ->where('date', '<', $cutoff->addDay()->toDateString())
                ->selectRaw('spk_id, detail_po_id, DATE(date) as incoming_date, SUM(COALESCE(qty,0)) as qty_in')
                ->groupBy('spk_id', 'detail_po_id', DB::raw('DATE(date)'))->orderBy('incoming_date')->get()->groupBy('spk_id');
            foreach ($selected as $id => [$spk, $data, $received]) {
                $deadline = $parse($data['tgl_selesai'] ?? null);
                $targets = collect($data['items'] ?? [])->groupBy(fn($item) => (string) ($item['detail_po_id'] ?? ''))->map(fn($items) => $items->sum(fn($item) => max(0, (float) ($item['qty'] ?? 0))));
                $in = ($incoming->get($id) ?? collect())->groupBy(fn($row) => (string) ($row->detail_po_id ?? ''));
                $qty = $targets->sum();
                $credited = 0;
                $raw = 0;
                $on = 0;
                $within = 0;
                $over = 0;
                $lateWeek2 = 0;
                $lateWeek3 = 0;
                $lateWeek4Plus = 0;
                $lastIncomingDate = null;
                $tolerance = $deadline?->addDays(7);
                $secondWeek = $deadline?->addDays(14);
                $thirdWeek = $deadline?->addDays(21);
                foreach ($targets as $key => $target) {
                    $left = $target;
                    foreach ($in->get($key, collect()) as $entry) {
                        $actual = max(0, (float) $entry->qty_in);
                        $raw += $actual;
                        $take = min($left, $actual);
                        $left -= $take;
                        $credited += $take;
                        if ($take <= 0)
                            continue;
                        $day = $parse((string) $entry->incoming_date);
                        if (!$day)
                            continue;
                        // Only credited incoming counts; over-deliveries after full completion do not advance this date.
                        if (!$lastIncomingDate || $day->gt($lastIncomingDate))
                            $lastIncomingDate = $day;
                        if ($deadline && $day->lte($deadline))
                            $on += $take;
                        elseif ($tolerance && $day->lte($tolerance))
                            $within += $take;
                        else {
                            $over += $take;
                            if ($secondWeek && $day->lte($secondWeek))
                                $lateWeek2 += $take;
                            elseif ($thirdWeek && $day->lte($thirdWeek))
                                $lateWeek3 += $take;
                            else
                                $lateWeek4Plus += $take;
                        }
                    }
                }
                $remaining = max(0, round($qty - $credited, 6));
                $valid = $deadline && $deadline->gte($received) && $qty > 0;
                $status = !$valid ? 'invalid' : ($remaining > 0 && $cutoff->lte($deadline) ? 'pending' : ($remaining <= 0 && $within <= 0 && $over <= 0 ? 'completed' : 'late'));
                // The first 7 late days are fully tolerated. Thereafter, each week lowers the incoming weight.
                // After 21 days the minimum weight for actual incoming is 25%; outstanding pieces weigh 0.
                $weighted = $on + $within + $lateWeek2 * .75 + $lateWeek3 * .5 + $lateWeek4Plus * .25;
                $rawScore = in_array($status, ['invalid', 'pending'], true) ? null : round($weighted / $qty * 100, 2);
                // Keep discrete score tiers. An evaluated SPK receives 0 only if no quantity has arrived.
                $score = $rawScore === null ? null : ($credited > 0 ? min(100, max(25, (int) floor($rawScore / 25) * 25)) : 0);
                $weight = $credited > 0 ? round($weighted / $credited * 100, 2) : 0;
                $fullIncomingDate = $qty > 0 && $remaining <= 0 ? $lastIncomingDate : null;
                // Completed SPKs are frozen at their full-incoming date; only unfinished SPKs age to today.
                $lateDays = $status === 'late' ? max(0, (int) $deadline->diffInDays($fullIncomingDate ?? $cutoff, false)) : 0;
                $rows->push(['id' => $id, 'no_spk' => $data['no_spk'] ?? '-', 'po' => $data['no_po'] ?? '-', 'supplier' => $data['sup'] ?? '-', 'kategori' => $data['kategori'] ?? '-', 'received' => $received->format('d/m/Y'), 'deadline' => $deadline?->format('d/m/Y'), 'qty' => $qty, 'qty_in' => $credited, 'raw_in' => $raw, 'remaining' => $remaining, 'status' => $status, 'late_days' => $lateDays, 'last_incoming_date' => $lastIncomingDate?->format('d/m/Y'), 'completed_date' => $fullIncomingDate?->format('d/m/Y'), 'on_time_qty' => $on, 'tolerance_qty' => $within, 'overdue_qty' => $over, 'late_week_2_qty' => $lateWeek2, 'late_week_3_qty' => $lateWeek3, 'late_week_4_plus_qty' => $lateWeek4Plus, 'weight' => $score === null ? null : $weight, 'raw_score' => $rawScore, 'score' => $score, 'href' => url('/spk/edit/' . $id)]);
            }
        });
        $counts = $rows->countBy('status');
        $completed = $counts->get('completed', 0);
        $late = $counts->get('late', 0);
        $eligible = $completed + $late;
        return response()->json(['success' => true, 'source' => 'spk', 'tolerance_days' => 7, 'incoming_as_of' => $cutoff->format('d/m/Y'), 'total' => $rows->count(), 'actual' => $completed, 'late' => $late, 'pending' => $counts->get('pending', 0), 'invalid' => $counts->get('invalid', 0), 'eligible' => $eligible, 'total_points' => round($rows->sum('score'), 2), 'percentage' => $eligible ? round($rows->sum('score') / $eligible, 2) : null, 'rows' => $rows->sortBy(fn($row) => substr($row['received'], 6, 4) . substr($row['received'], 3, 2) . substr($row['received'], 0, 2))->values()]);
    }

    public function saveDraft(Request $r, $userId)
    {
        abort_unless($r->user(), 403);
        [$s, $e] = $this->range($r);
        return DB::transaction(function () use ($r, $userId, $s, $e) {
            User::whereKey($userId)->lockForUpdate()->firstOrFail();
            $key = $this->submissionKey($userId, $s->toDateString(), $e->toDateString());
            $sub = DB::table('kpi_submissions')->where($key)->lockForUpdate()->first();
            $action = $r->input('submission_action');
            if ($action === 'delete') {
                $r->validate(['submission_id' => 'required|integer']);
                abort_unless($sub && (int) $sub->id === (int) $r->input('submission_id'), 404);
                abort_unless(($this->canVerifyMonthly($r) && in_array($sub->status, ['published', 'submitted'], true)) || (!$this->canVerifyMonthly($r) && $this->canEditSubmission($r, $sub)), 403, 'Delete not permitted.');
                abort_if(DB::table('kpi_submission_reviews')->where('submission_id', $sub->id)->exists(), 409, 'Assessment already has reviewer approval.');
                KpiResult::where('user_id', $userId)->whereDate('period_start', $s)->whereDate('period_end', $e)->delete();
                foreach (['kpi_group_evidence', 'kpi_monthly_reviews'] as $table) {
                    if (\Illuminate\Support\Facades\Schema::hasTable($table))
                        DB::table($table)->where($key)->delete();
                }
                DB::table('kpi_submissions')->where('id', $sub->id)->delete();
                return redirect()->to(url('/kpi/userid/' . $userId))->with('success', 'KPI assessment deleted successfully.');
            }
            if ($action === 'publish') {
                abort_unless(!$this->canVerifyMonthly($r) && $this->canEditSubmission($r, $sub), 403);
                abort_unless(KpiResult::where('user_id', $userId)->whereDate('period_start', $s)->whereDate('period_end', $e)->exists(), 422, 'Save assessment first.');
                DB::table('kpi_submissions')->where('id', $sub->id)->update(['status' => 'published', 'updated_at' => now()]);
                return redirect()->to(url('/kpi/userid/' . $userId))->with('success', 'Assessment published successfully.');
            }
            if ($action === 'sign') {
                abort_unless($sub && $sub->status === 'submitted', 409, 'Assessment is not awaiting review.');
                $v = $r->validate(['role' => 'required|string', 'comment' => 'nullable|string|max:20000']);
                $roles = $this->submissionRoles($userId);
                $role = $v['role'];
                abort_unless(!empty($roles[$role]) && (int) $r->user()->id === $roles[$role], 403);
                abort_if(DB::table('kpi_submission_reviews')->where('submission_id', $sub->id)->where('role', $role)->exists(), 409, 'Already signed.');
                DB::table('kpi_submission_reviews')->insert(['submission_id' => $sub->id, 'role' => $role, 'user_id' => $r->user()->id, 'comment' => $v['comment'] ?? null, 'signed_at' => now()]);
                // Parallel approval: each assigned reviewer may sign independently.
                $signedRoles = DB::table('kpi_submission_reviews')->where('submission_id', $sub->id)->pluck('role')->all();
                $allSigned = !in_array(0, array_map('intval', $roles), true)
                    && empty(array_diff(array_keys($roles), $signedRoles));
                DB::table('kpi_submissions')->where('id', $sub->id)->update([
                    'status' => $allSigned ? 'approved' : 'submitted',
                    'updated_at' => now(),
                ]);
                return response()->json(['success' => true]);
            }
            if ($r->input('monthly_action') === 'verify') {
                abort_unless($sub && in_array($sub->status, ['published', 'submitted'], true), 409, 'Assessment is not published or is locked.');
                return $this->saveMonthly($r, $userId, $s, $e);
            }
            if ($action === 'submit') {
                abort_unless($this->canVerifyMonthly($r), 403);
                abort_unless($sub && $sub->status === 'published', 409, 'Assessment is not published.');
                // Save Review requires all three monthly results to be verified.
                $monthlyReview = DB::table('kpi_monthly_reviews')->where($key)->lockForUpdate()->first();
                $monthly = json_decode($monthlyReview->data ?? '{}', true) ?: [];
                foreach (['containers', 'weekly', 'major'] as $item) {
                    abort_if(empty($monthly['rows'][$item]['verified']), 422, 'Verify all monthly results before saving the review.');
                }
                abort_unless(KpiResult::where('user_id', $userId)->whereDate('period_start', $s)->whereDate('period_end', $e)->exists(), 422, 'Save assessment first.');
                DB::table('kpi_submissions')->where('id', $sub->id)->update(['status' => 'submitted', 'updated_at' => now()]);
                return response()->json(['success' => true]);
            }
            if ($r->input('monthly_action') === 'save' && $this->canVerifyMonthly($r)) {
                abort_unless($sub && $sub->status === 'published', 409, 'Publish a draft first.');
                if (!$this->canEditSubmission($r, $sub)) {
                    $r->request->remove('monthly_rows');
                    $r->files->remove('monthly_rows');
                }
                return $this->saveMonthly($r, $userId, $s, $e);
            }
            abort_if($this->canVerifyMonthly($r), 403);
            if (!$sub) {
                $owners = KpiResult::where('user_id', $userId)->whereDate('period_start', $s)->whereDate('period_end', $e)->distinct()->pluck('evaluated_by')->filter()->unique()->values();
                abort_if($owners->count() > 1 || ($owners->count() === 1 && (int) $owners[0] !== (int) $r->user()->id), 403, 'Existing assessment belongs to another evaluator.');
                DB::table('kpi_submissions')->insert($key + ['created_by' => $r->user()->id, 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
                $sub = DB::table('kpi_submissions')->where($key)->first();
            }
            abort_unless($this->canEditSubmission($r, $sub), 403, 'Only the creator can edit a draft.');
            $monthlyWritten = [];
            try {
                if ($r->boolean('save_monthly_with_draft')) {
                    $monthlyRequest = clone $r;
                    $monthlyRequest->merge(['monthly_action' => 'save']);
                    $this->saveMonthly($monthlyRequest, $userId, $s, $e, $monthlyWritten);
                }
                $response = $this->persistDraft($r, $userId);
            } catch (\Throwable $ex) {
                foreach ($monthlyWritten as $path)
                    \Illuminate\Support\Facades\Storage::disk('local')->delete($path);
                throw $ex;
            }
            $score = KpiResult::where('user_id', $userId)->whereDate('period_start', $s)->whereDate('period_end', $e)->avg('percentage');
            DB::table('kpi_submissions')->where('id', $sub->id)->update(['score' => $score, 'updated_at' => now()]);
            return $response;
        });
    }
    private function persistDraft(Request $r, $userId)
    {
        [$s, $e] = $this->range($r); // Employee already locked and validated by saveDraft().
        if ($r->filled("monthly_action"))
            return $this->saveMonthly($r, $userId, $s, $e);
        if ($r->has('payload')) {
            $r->merge(['items' => json_decode($r->input('payload'), true)]);
        }
        $r->validate(['attachments' => 'nullable|array', 'attachments.*' => 'array|max:3', 'attachments.*.*' => 'file|max:20480']);
        $stored = [];
        $v = $r->validate(['items' => 'required|array', 'items.*.id' => 'required|integer|distinct', 'items.*.percentage' => 'nullable|numeric|min:0|max:100', 'items.*.manual_override' => 'nullable|boolean', 'items.*.evidence' => 'nullable|string|max:20000', 'items.*.remark' => 'nullable|string|max:20000', 'items.*.files' => 'nullable|array|max:3', 'items.*.files.*' => 'file|max:20480']);
        $groups = $r->validate(['groups' => 'nullable|array', 'groups.*.id' => 'required|integer|distinct', 'groups.*.remark' => 'nullable|string|max:20000', 'groups.*.files' => 'nullable|array|max:3', 'groups.*.files.*' => 'file|max:20480'])['groups'] ?? [];
        $written = [];
        try {
            DB::transaction(function () use ($v, $userId, $s, $e, $r, &$written, $groups) {
                // Batch-load authorized checkpoints and existing results once per save.
                $ids = array_column($v['items'], 'id');
                $items = KpiItem::with('kpi')->whereIn('id', $ids)->where('is_active', true)->whereHas('kpi', fn($q) => $q->where('user_id', $userId)->where('is_active', true))->get()->keyBy('id');
                abort_unless($items->count() === count($ids), 404);
                $existingResults = KpiResult::where('user_id', $userId)->where('period_start', $s->toDateString())->where('period_end', $e->toDateString())->whereIn('kpi_item_id', $ids)->get()->keyBy('kpi_item_id');
                $snapshots = [];
                foreach ($v['items'] as $row) {
                    $item = $items->get($row['id']);
                    $key = ['kpi_item_id' => $item->id, 'user_id' => $userId, 'period_start' => $s->toDateString(), 'period_end' => $e->toDateString()];
                    $result = $existingResults->get($item->id) ?? new KpiResult($key);
                    abort_if($result->exists && $result->status !== 'draft', 409, 'Result is locked');
                    $source = $this->source($item);
                    $snapshot = null;
                    $score = $row['percentage'] ?? null;
                    $override = $item->measurement_type === 'automatic' && !$this->isManualWeekly($item) && !empty($row['manual_override']);
                    if ($source === 'design_brief') {
                        $snapshot = $snapshots['design_brief'] ??= $this->designBriefEvidence((int) $userId, $s, $e);
                        // Missing optional table must not erase an existing result or block other checkpoints.
                        if (!$snapshot['available'])
                            continue;
                        $score = $snapshot['percentage'];
                        $override = false;
                    } elseif (in_array($source, ['mom', 'harga', 'cad', 'bom', 'pps', 'spk', 'sm'], true)) {
                        $req = Request::create('/', 'GET', ['start_date' => $s->toDateString(), 'end_date' => $e->toDateString(), 'target' => $item->target > 0 ? $item->target : 4]);
                        $snapshotKey = $source . '|' . (string) ($item->target > 0 ? $item->target : 4);
                        $snapshot = $snapshots[$snapshotKey] ??= (match ($source) { 'mom' => $this->getMom($req), 'harga' => $this->getPengajuanHarga($req), default => $this->getWorkReady($req, $source)})->getData(true);
                        if (!$override)
                            $score = $snapshot['percentage'];
                    } elseif ($item->measurement_type === 'automatic' && !$this->isManualWeekly($item) && !$override) {
                        continue;
                    }
                    $attachments = $result->evidence['attachments'] ?? [];
                    $uploads = $row['files'] ?? [];
                    abort_if(count($attachments) + count($uploads) > 3, 422, 'Maximum 3 attachments per checkpoint.');
                    foreach ($uploads as $upload) {
                        $path = $upload->store('kpi-evidence', 'local');
                        if (!$path)
                            throw new \RuntimeException('Attachment storage failed.');
                        $written[] = $path;
                        $attachments[] = ['id' => (string) \Illuminate\Support\Str::uuid(), 'path' => $path, 'name' => basename($upload->getClientOriginalName()), 'size' => $upload->getSize()];
                    }
                    $result->fill(['target' => $source === 'mom' ? ($snapshot['target'] ?? 4) : $item->target, 'percentage' => $score, 'total_qty' => $snapshot['total'] ?? null, 'actual_qty' => $snapshot['on_time'] ?? $snapshot['actual'] ?? $snapshot['total'] ?? null, 'kpi_weight' => $item->kpi->weight, 'item_weight' => $item->weight, 'measurement_type' => $source === 'design_brief' ? 'automatic' : ($this->isManualWeekly($item) ? 'manual' : ($item->measurement_type === 'automatic' ? 'automatic' : 'manual')), 'evidence' => ['manual_override' => $override, 'description' => $source && $source !== 'design_brief' ? null : ($row['evidence'] ?? ''), 'remark' => $row['remark'] ?? '', 'attachments' => $attachments], 'source_snapshot' => $snapshot, 'item_snapshot' => ['name' => $item->name, 'required_evidence' => $item->required_evidence], 'status' => 'draft', 'evaluated_by' => $r->user()->id, 'last_synced_at' => $snapshot ? now() : null])->save();
                }
                foreach ($groups as $group) {
                    abort_unless($r->user(), 403);
                    $kpi = Kpi::active()->where('user_id', $userId)->whereKey($group['id'])->lockForUpdate()->firstOrFail();
                    $key = ['kpi_id' => $kpi->id, 'user_id' => $userId, 'period_start' => $s->toDateString(), 'period_end' => $e->toDateString()];
                    $old = DB::table('kpi_group_evidence')->where($key)->lockForUpdate()->first();
                    $files = json_decode($old->attachments ?? '[]', true) ?: [];
                    $uploads = $group['files'] ?? [];
                    abort_if(count($files) + count($uploads) > 3, 422, 'Maximum 3 attachments per KPI.');
                    foreach ($uploads as $upload) {
                        $path = $upload->store('kpi-group-evidence', 'local');
                        if (!$path)
                            throw new \RuntimeException('Attachment storage failed.');
                        $written[] = $path;
                        $files[] = ['id' => (string) \Illuminate\Support\Str::uuid(), 'path' => $path, 'name' => basename($upload->getClientOriginalName()), 'size' => $upload->getSize()];
                    }
                    DB::table('kpi_group_evidence')->updateOrInsert($key, ['remark' => $group['remark'] ?? '', 'attachments' => json_encode($files), 'updated_by' => $r->user()->id, 'updated_at' => now()]);
                }
            });
        } catch (\Throwable $ex) {
            foreach ($written as $path)
                \Illuminate\Support\Facades\Storage::disk('local')->delete($path);
            throw $ex;
        }
        return response()->json(['success' => true]);
    }
    private function canVerifyMonthly(Request $r): bool
    {
        return in_array(strtolower(trim((string) $r->user()?->email)), ['info@newwicker.com', 'info@newwicker.id'], true);
    }
    private function saveMonthly(Request $r, $userId, Date $s, Date $e, array &$written = [])
    {
        abort_unless($r->user(), 403);
        $v = $r->validate(['monthly_action' => 'required|in:save,verify', 'item' => 'nullable|in:containers,weekly,major', 'review_date' => 'nullable|date_format:Y-m-d', 'prepared_by' => 'nullable|string|max:255', 'reviewed_with' => 'nullable|string|max:255', 'monthly_rows' => 'nullable|array:containers,weekly,major', 'monthly_rows.containers.result' => 'nullable|integer|min:0|max:100000', 'monthly_rows.weekly.result' => 'nullable|integer|min:0|max:4', 'monthly_rows.major.result' => 'nullable|in:yes,no', 'monthly_rows.*.remark' => 'nullable|string|max:20000', 'monthly_rows.*.files' => 'nullable|array|max:3', 'monthly_rows.*.files.*' => 'file|max:20480']);
        $key = ['user_id' => $userId, 'period_start' => $s->toDateString(), 'period_end' => $e->toDateString()];
        $written = [];
        try {
            DB::transaction(function () use ($r, $v, $key, &$written) {
                if ($v['monthly_action'] === 'verify')
                    abort_unless($this->canVerifyMonthly($r), 403);
                DB::table('kpi_monthly_reviews')->insertOrIgnore($key + ['data' => '{}', 'updated_at' => now()]);
                $old = DB::table('kpi_monthly_reviews')->where($key)->lockForUpdate()->first();
                $data = json_decode($old->data, true) ?: [];
                if ($v['monthly_action'] === 'verify') {
                    $item = $v['item'] ?? '';
                    $row = $data['rows'][$item] ?? [];
                    abort_if(!isset($row['result']) || $row['result'] === '', 422, 'Save the result before verification.');
                    $data['rows'][$item]['verified'] = ['id' => $r->user()->id, 'name' => $r->user()->name, 'date' => now()->toDateTimeString()];
                } else {
                    if ($this->canVerifyMonthly($r)) {
                        foreach (['review_date', 'prepared_by', 'reviewed_with'] as $f)
                            if (array_key_exists($f, $v))
                                $data[$f] = $v[$f];
                    }
                    foreach (['containers', 'weekly', 'major'] as $item) {
                        if (!array_key_exists($item, $v['monthly_rows'] ?? []))
                            continue;
                        $input = $v['monthly_rows'][$item];
                        $row = $data['rows'][$item] ?? [];
                        $result = isset($input['result']) ? (string) $input['result'] : null;
                        $remark = $input['remark'] ?? '';
                        $files = $row['files'] ?? [];
                        $uploads = $input['files'] ?? [];
                        abort_if(count($files) + count($uploads) > 3, 422, 'Maximum 3 attachments per monthly result.');
                        if ($result !== ($row['result'] ?? null) || $remark !== ($row['remark'] ?? '') || count($uploads))
                            unset($row['verified']);
                        foreach ($uploads as $upload) {
                            $path = $upload->store('kpi-monthly', 'local');
                            if (!$path)
                                throw new \RuntimeException('Storage failed');
                            $written[] = $path;
                            $files[] = ['id' => (string) \Illuminate\Support\Str::uuid(), 'path' => $path, 'name' => basename($upload->getClientOriginalName())];
                        }
                        $data['rows'][$item] = array_merge($row, ['result' => $result, 'remark' => $remark, 'files' => $files]);
                    }
                }
                DB::table('kpi_monthly_reviews')->where($key)->update(['data' => json_encode($data, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
            });
        } catch (\Throwable $ex) {
            foreach ($written as $path)
                \Illuminate\Support\Facades\Storage::disk('local')->delete($path);
            throw $ex;
        }
        return response()->json(['success' => true]);
    }
    private function isManualWeekly(KpiItem $item): bool
    {
        return strtolower(trim((string) $item->name)) === "weekly update states issue, action, owner and deadline";
    }
    private function source(KpiItem $item): ?string
    {
        // Only this checkpoint is converted from manual to questionnaire evidence.
        if (strtolower(trim((string) $item->name)) === 'design brief is clear and available')
            return 'design_brief';
        if ($this->isManualWeekly($item) || $item->measurement_type !== 'automatic')
            return null;
        $s = strtolower((string) $item->data_source . ' ' . $item->name);
        if ($item->data_source === 'sm' || preg_match('/supplier risks are recorded and followed up|material shortage,? wrong material or quality risk reported early/', $s))
            return 'sm';
        if (preg_match('/\bmom\b|weekly team meeting/', $s))
            return 'mom';
        if (preg_match('/pengajuan[ _-]*harga|open actions followed up/', $s))
            return 'harga';
        if ($item->data_source === 'spk' || preg_match('/pps\s*\/\s*ppic status is updated/', $s))
            return 'spk';
        if (preg_match('/\bcad\b|technical drawings/', $s))
            return 'cad';
        if (preg_match('/\bbom\b|\bcog\b/', $s))
            return 'bom';
        if (preg_match('/sample information is approved/', $s) || $item->data_source === 'pps')
            return 'pps';
        return null;
    }
}
