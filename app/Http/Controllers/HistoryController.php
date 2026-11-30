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

        // Build base query with all filters except tab (tab is applied for pagination only)
        $baseQuery = Debate::with(['motion', 'persona', 'adjudication'])
            ->where('user_id', $userId);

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

        // Determine default tab from full filtered results (before tab filter)
        $hasTournament = (clone $baseQuery)->where('mode', DebateMode::Tournament)->exists();
        $hasSparring = (clone $baseQuery)->where('mode', DebateMode::Sparring)->exists();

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

        // Apply tab filter for pagination
        $tab = $request->get('tab');
        if ($tab && in_array($tab, ['tournament', 'sparring'], true)) {
            $baseQuery->where('mode', DebateMode::tryFrom($tab));
        }

        // Apply server-side sorting
        $sort = $request->get('sort', 'newest');
        $query = clone $baseQuery;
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

        // Get filtered counts for tab badges (with search/status filters, without tab filter)
        $tournamentCount = (clone $baseQuery)->where('mode', DebateMode::Tournament)->count();
        $sparringCount = (clone $baseQuery)->where('mode', DebateMode::Sparring)->count();

        // Get all deletable IDs from filtered results (all pages)
        $deletableIds = (clone $baseQuery)->pluck('id')->all();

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