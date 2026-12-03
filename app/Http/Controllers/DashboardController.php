<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\DebateMode;
use App\Enums\DebateStatus;
use App\Models\Debate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * The rubric's three criteria and the marks each one carries.
     * The adjudication prompt scores Matter out of 40 and Manner and
     * Method out of 30, so every average has to be read against its
     * own maximum rather than against 100.
     */
    private const CRITERIA = [
        ['key' => 'matter', 'label' => 'Matter', 'max' => 40],
        ['key' => 'manner', 'label' => 'Manner', 'max' => 30],
        ['key' => 'method', 'label' => 'Method', 'max' => 30],
    ];

    /**
     * The difficulties a debate can be set at, easiest first.
     */
    private const DIFFICULTIES = [
        'beginner' => 'Beginner',
        'intermediate' => 'Intermediate',
        'advanced' => 'Advanced',
        'world_champion' => 'World Champion',
    ];

    /**
     * GET /dashboard/overview — The overview page.
     *
     * This is where a signed-in user lands. It answers three questions,
     * in order: how much have I done, how have I been doing, and what
     * did I do last.
     *
     * Every query is scoped to the signed-in account.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Compute all overview counts, rubric averages, and difficulty splits in
        // a single SQL aggregate query so memory stays O(1) as debate history grows.
        $agg = DB::table('debates')
            ->leftJoin('adjudications', 'debates.id', '=', 'adjudications.debate_id')
            ->where('debates.user_id', $user->id)
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN debates.mode = ? THEN 1 ELSE 0 END) as tournament,
                SUM(CASE WHEN debates.mode = ? THEN 1 ELSE 0 END) as sparring,
                COUNT(adjudications.id) as adjudicated,
                SUM(CASE WHEN adjudications.id IS NOT NULL AND debates.mode = ? THEN 1 ELSE 0 END) as tournament_reports,
                SUM(CASE WHEN adjudications.id IS NOT NULL AND debates.mode = ? THEN 1 ELSE 0 END) as sparring_reports,
                AVG(adjudications.total_score) as avg_score,
                MAX(adjudications.total_score) as best_score,
                AVG(adjudications.matter_score) as avg_matter,
                AVG(adjudications.manner_score) as avg_manner,
                AVG(adjudications.method_score) as avg_method,
                SUM(CASE WHEN adjudications.id IS NOT NULL AND debates.difficulty = ? THEN 1 ELSE 0 END) as diff_beginner,
                SUM(CASE WHEN adjudications.id IS NOT NULL AND debates.difficulty = ? THEN 1 ELSE 0 END) as diff_intermediate,
                SUM(CASE WHEN adjudications.id IS NOT NULL AND debates.difficulty = ? THEN 1 ELSE 0 END) as diff_advanced,
                SUM(CASE WHEN adjudications.id IS NOT NULL AND debates.difficulty = ? THEN 1 ELSE 0 END) as diff_world_champion
            ', [
                DebateMode::Tournament->value,
                DebateMode::Sparring->value,
                DebateMode::Tournament->value,
                DebateMode::Sparring->value,
                'beginner',
                'intermediate',
                'advanced',
                'world_champion',
            ])
            ->first();

        $total = (int) ($agg->total ?? 0);
        $adjudicatedCount = (int) ($agg->adjudicated ?? 0);

        $stats = [
            'total' => $total,
            'tournament' => (int) ($agg->tournament ?? 0),
            'sparring' => (int) ($agg->sparring ?? 0),
            'adjudicated' => $adjudicatedCount,

            // The format split of the *reports*, kept apart from the
            // format split of the debates. A note sitting under the
            // reports count has to describe the same set the count
            // names — the two splits are different numbers, because a
            // debate in progress is counted in one and not the other.
            'tournament_reports' => (int) ($agg->tournament_reports ?? 0),
            'sparring_reports' => (int) ($agg->sparring_reports ?? 0),

            'in_progress' => $total - $adjudicatedCount,
            'avg_score' => $adjudicatedCount === 0
                ? null
                : (int) round((float) $agg->avg_score),
            'best_score' => $adjudicatedCount === 0
                ? null
                : (int) $agg->best_score,
        ];

        // The rubric average, so the dashboard can show *where* the points
        // come from rather than a bare total.
        $breakdown = $adjudicatedCount === 0 ? null : [
            'matter' => (int) round((float) $agg->avg_matter),
            'manner' => (int) round((float) $agg->avg_manner),
            'method' => (int) round((float) $agg->avg_method),
        ];

        // The score trend. Oldest first, so the line reads left to right
        // as time passing. Only scored debates carry a score.
        $trend = $adjudicatedCount === 0
            ? []
            : $user->debates()
                ->join('adjudications', 'debates.id', '=', 'adjudications.debate_id')
                ->orderBy('debates.created_at', 'asc')
                ->select(['debates.id', 'debates.created_at', 'adjudications.total_score'])
                ->get()
                ->map(fn (Debate $debate) => [
                    'id' => $debate->id,
                    'score' => (int) $debate->total_score,
                    'label' => $debate->created_at->format('d M'),
                ])
                ->values()
                ->all();

        // How the reports split by difficulty. Every difficulty is listed
        // even when it has no reports yet: a bar chart whose axis changes
        // shape between visits is harder to read, not easier.
        $difficultyCounts = [
            'beginner' => (int) ($agg->diff_beginner ?? 0),
            'intermediate' => (int) ($agg->diff_intermediate ?? 0),
            'advanced' => (int) ($agg->diff_advanced ?? 0),
            'world_champion' => (int) ($agg->diff_world_champion ?? 0),
        ];

        $byDifficulty = collect(self::DIFFICULTIES)
            ->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
                'count' => $difficultyCounts[$key] ?? 0,
            ])
            ->values()
            ->all();

        // How the reports split by format.
        $byFormat = [
            ['key' => 'tournament', 'label' => 'Tournament', 'count' => $stats['tournament_reports']],
            ['key' => 'sparring',   'label' => 'Sparring',   'count' => $stats['sparring_reports']],
        ];

        // The four most recent debates. Four is enough to show a shape
        // without turning the page into a second copy of the history
        // page, which lists every one of them.
        $recentDebates = $user->debates()
            ->with(['motion', 'persona', 'adjudication'])
            ->orderBy('created_at', 'desc')
            ->limit(4)
            ->get();

        // The debate the user was last in, so "Continue" can point at it.
        $resumable = $recentDebates->first(fn (Debate $debate) => $debate->status !== DebateStatus::Adjudicated);
        if (! $resumable && $stats['in_progress'] > 0) {
            $resumable = $user->debates()
                ->where('status', '!=', DebateStatus::Adjudicated)
                ->orderBy('created_at', 'desc')
                ->first();
        }

        return view('dashboard', [
            'user' => $user,
            'stats' => $stats,
            'breakdown' => $breakdown,
            'trend' => $trend,
            'byDifficulty' => $byDifficulty,
            'byFormat' => $byFormat,
            'recentDebates' => $recentDebates,
            'resumable' => $resumable,
            'criteria' => self::CRITERIA,
        ]);
    }
}
