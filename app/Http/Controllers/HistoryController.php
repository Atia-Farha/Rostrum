<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\DebateMode;
use App\Models\Debate;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    /**
     * GET /dashboard/history — View the signed-in user's past debates.
     *
     * The list contains every debate the account owns, and nothing else.
     *
     * The seeded demo debate belongs to the demo account alone. It is
     * deliberately not shared: an account's history is a record of that
     * account's own practice, and putting somebody else's debate in it
     * would make the record a lie. A newly registered account therefore
     * opens on an empty ledger.
     */
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $perPage = 15;

        // Build base filter query without eager loads so aggregate/ID queries stay lean.
        $baseQuery = Debate::query()->where('user_id', $userId);

        // Apply server-side filters if provided
        if ($request->filled('status') && $request->status !== 'all') {
            $status = $request->status;
            if ($status === 'adjudicated') {
                $baseQuery->adjudicated();
            } elseif ($status === 'in_progress') {
                $baseQuery->inProgress();
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $baseQuery->whereHas('motion', function ($q) use ($search) {
                $q->where('text_en', 'like', "%{$search}%")
                  ->orWhere('text_bn', 'like', "%{$search}%");
            });
        }

        // Compute per-mode counts in one GROUP BY query before applying the tab filter.
        $modeCounts = (clone $baseQuery)
            ->selectRaw('mode, COUNT(*) as aggregate')
            ->groupBy('mode')
            ->pluck('aggregate', 'mode');

        $tournamentCount = (int) ($modeCounts[DebateMode::Tournament->value] ?? 0);
        $sparringCount = (int) ($modeCounts[DebateMode::Sparring->value] ?? 0);
        $hasTournament = $tournamentCount > 0;
        $hasSparring = $sparringCount > 0;

        $requestedTab = $request->get('tab');
        if ($requestedTab && in_array($requestedTab, ['tournament', 'sparring'], true)) {
            $defaultTab = $requestedTab;
        } elseif ($hasTournament) {
            $defaultTab = 'tournament';
        } elseif ($hasSparring) {
            $defaultTab = 'sparring';
        } else {
            $defaultTab = 'tournament';
        }

        // Apply tab filter for pagination and deletable IDs
        if ($requestedTab && in_array($requestedTab, ['tournament', 'sparring'], true)) {
            $baseQuery->where('mode', DebateMode::tryFrom($requestedTab));
        }

        // Get all deletable IDs from filtered results (all pages)
        $deletableIds = (clone $baseQuery)->pluck('id')->all();

        // Apply server-side sorting and eager loads for the paginated list
        $sort = $request->get('sort', 'newest');
        $query = (clone $baseQuery)->with(['motion', 'persona', 'adjudication']);
        match ($sort) {
            'oldest' => $query->orderBy('created_at', 'asc'),
            'highest' => $query->leftJoin('adjudications', 'debates.id', '=', 'adjudications.debate_id')
                ->orderBy('adjudications.total_score', 'desc')
                ->select('debates.*'),
            'lowest' => $query->leftJoin('adjudications', 'debates.id', '=', 'adjudications.debate_id')
                ->orderBy('adjudications.total_score', 'asc')
                ->select('debates.*'),
            default => $query->orderBy('created_at', 'desc'),
        };

        $debates = $query->paginate($perPage)->withQueryString();

        return view('history', compact(
            'debates', 'defaultTab', 'tournamentCount', 'sparringCount', 'deletableIds'
        ));
    }

    /**
     * DELETE /debates/{debate} — Delete a debate.
     * Child records (rounds, turns, rewrites, adjudication) are removed
     * automatically via ON DELETE CASCADE.
     *
     * Authorization is enforced by the `can:delete,debate` route middleware,
     * which resolves to App\Policies\DebatePolicy.
     */
    public function destroy(Request $request, Debate $debate)
    {
        $debate->delete();

        return redirect()->route('history.index')->with('success', 'Debate session deleted.');
    }
}