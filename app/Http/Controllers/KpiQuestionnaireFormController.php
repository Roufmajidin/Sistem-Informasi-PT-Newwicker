<?php

namespace App\Http\Controllers;

use App\Models\KpiQuestionnaire;
use App\Models\KpiQuestionnaireAnswer;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KpiQuestionnaireFormController extends Controller
{
    private const TARGET_USER_ID = 191;

    private function context(Request $request): array
    {
        abort_unless($request->user(), 401);
        // All authenticated users can fill the questionnaire once per month.
        return [(int) $request->user()->id, self::TARGET_USER_ID];
    }

    private function clock(): CarbonImmutable
    {
        return CarbonImmutable::now('Asia/Jakarta');
    }

    private function categories(bool $lock = false)
    {
        $query = KpiQuestionnaire::query()->where('target_role', 'director')
            ->where('evaluator_role', 'both')->where('is_active', true)->orderBy('id');
        if ($lock) {
            $query->sharedLock();
        }

        return $query->with(['questions' => function ($q) use ($lock) {
            if ($lock) { $q->sharedLock(); }
        }])->get();
    }

    private function version($categories, int $targetId): string
    {
        return hash('sha256', json_encode([$targetId, $categories->map(fn ($category) => [
            (int) $category->id, $category->point_name, $category->required_evidence,
            $category->questions->map(fn ($question) => [(int) $question->id, $question->question])->values()->all(),
        ])->values()->all()], JSON_THROW_ON_ERROR));
    }

    private function submitted(int $userId, string $period)
    {
        // One questionnaire per evaluator per month, even if target/config changes.
        return KpiQuestionnaireAnswer::query()->where('user_id', $userId)->where('periode', $period);
    }

    public function index(Request $request)
    {
        [$userId, $targetId] = $this->context($request);
        $now = $this->clock();
        $period = $now->startOfMonth()->toDateString();
        $target = User::query()->select('id', 'name')->findOrFail($targetId);
        $completed = $this->submitted($userId, $period)->orderBy('id')->first(['tanggal_isi']);
        $categories = $completed ? collect() : $this->categories();
        $totalQuestions = $categories->sum(fn ($category) => $category->questions->count());
        $ready = !$completed && $categories->isNotEmpty()
            && $categories->every(fn ($category) => $category->questions->isNotEmpty());
        $version = $this->version($categories, $targetId);
        $periodLabel = $now->format('F Y');

        return response()->view('pages.kpi.quesioner.index', compact(
            'target', 'completed', 'categories', 'totalQuestions', 'ready', 'version', 'period', 'periodLabel'
        ))->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request)
    {
        [$userId, $targetId] = $this->context($request);
        $data = $request->validate([
            'periode' => ['required', 'date_format:Y-m-d'],
            'version' => ['required', 'string', 'size:64'],
            'answers' => ['required', 'array'],
            'answers.*' => ['required', 'integer', 'between:1,5'],
        ]);

        try {
            DB::transaction(function () use ($userId, $targetId, $data) {
                // Serialize submissions for the same user even if the master question set changes.
                User::query()->whereKey($userId)->lockForUpdate()->firstOrFail(['id']);
                User::query()->whereKey($targetId)->firstOrFail(['id']);
                $now = $this->clock();
                $period = $now->startOfMonth()->toDateString();
                if ($data['periode'] !== $period) {
                    throw ValidationException::withMessages(['periode' => 'The month has changed. Reload the questionnaire before submitting.']);
                }
                if ($this->submitted($userId, $period)->lockForUpdate()->first(['id'])) {
                    throw ValidationException::withMessages(['answers' => 'You have already submitted the questionnaire for this month.']);
                }

                $categories = $this->categories(true);
                if ($categories->isEmpty() || $categories->contains(fn ($category) => $category->questions->isEmpty())) {
                    throw ValidationException::withMessages(['answers' => 'The questionnaire is not available yet.']);
                }
                if (!hash_equals($this->version($categories, $targetId), $data['version'])) {
                    throw ValidationException::withMessages(['answers' => 'The questionnaire has changed. Please reload and fill in the latest version.']);
                }
                $expected = $categories->flatMap(fn ($category) => $category->questions->pluck('id'))->map(fn ($id) => (string) $id)->all();
                $actual = array_map('strval', array_keys($data['answers']));
                sort($expected, SORT_STRING);
                sort($actual, SORT_STRING);
                if ($actual !== $expected) {
                    throw ValidationException::withMessages(['answers' => 'Please answer every question using the rating 1–5.']);
                }

                $rows = [];
                $timestamp = $now->format('Y-m-d H:i:s');
                foreach ($categories as $category) {
                    foreach ($category->questions as $question) {
                        $rows[] = [
                            'user_id' => $userId, 'target_user_id' => $targetId,
                            'periode' => $period, 'tanggal_isi' => $timestamp,
                            'questionnaire_id' => $category->id, 'point' => $question->id,
                            'nilai' => (int) $data['answers'][$question->id],
                            'category_snapshot' => $category->point_name,
                            'question_snapshot' => $question->question,
                            'created_at' => $timestamp, 'updated_at' => $timestamp,
                        ];
                    }
                }
                foreach (array_chunk($rows, 200) as $chunk) {
                    KpiQuestionnaireAnswer::query()->insert($chunk);
                }
            }, 3);
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                throw ValidationException::withMessages(['answers' => 'You have already submitted the questionnaire for this month.']);
            }
            throw $e;
        }

        $message = 'Questionnaire submitted successfully.';
        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }
        return redirect()->route('quesioner_kpi.index')->with('success', $message);
    }
}
