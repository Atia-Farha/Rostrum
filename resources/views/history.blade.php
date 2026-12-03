@extends('layouts.app')

@section('title', 'Session Records | Rostrum')

{{--
    The record table.

    A history page is a ledger, not a gallery. Every row is one debate
    session, and the reader arrives with one question — "what have I run,
    and how did it go?" — so the table is built to answer that in a
    single pass:

        1. the motion        what was debated (the record's own name)
        2. the metadata      format, side and band, as quiet tags
        3. the opponent      who argued against you
        4. the date          when it happened
        5. the status        adjudicated, or still running
        6. the score         the mark, with a meter under it
        7. the actions       open the report, or the arena

    Six columns, not eight. Format, side and difficulty used to have
    columns of their own, which squeezed the motion — the one thing
    being scanned for — into a narrow gutter and left every row reading
    as a table of metadata with the subject buried in it. They travel
    under the motion now, as tags, where they inform the name instead
    of competing with it.

    The page's own header carries no statistics. The overview already
    owns those, and a page that states the same fact twice in two
    shapes reads as clutter rather than as emphasis.
--}}

@section('content')

<div class="surf surf--wide">

    {{-- ── Header ──────────────────────────────────────────────────────── --}}
    <div class="surf-head">
        <div class="surf-head-body">
            <span class="surf-eyebrow">Records</span>
            <h1 class="surf-title">Debate History</h1>
            <p class="surf-subtitle">
                Every session on record, with its adjudication score and transcript.
            </p>
        </div>

        <div class="surf-head-actions">
            <a href="{{ route('setup') }}" class="surf-btn surf-btn-primary">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                New Debate
            </a>
        </div>
    </div>

    {{-- ── The ledger ──────────────────────────────────────────────────── --}}
    <div class="surf-panel">

        <div class="surf-panel-head">
            <h2 class="surf-panel-title">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/></svg>
                Sessions
            </h2>
            @php $totalCount = $tournamentCount + $sparringCount; @endphp
            <span class="surf-panel-meta" aria-live="polite">
                {{ $totalCount }} {{ \Illuminate\Support\Str::plural('session', $totalCount) }}
            </span>
        </div>

        {{-- Toolbar: filter by format (tabs), then search/status/sort (form) --}}
        <div class="surf-toolbar">
            <div class="surf-segment" role="tablist" aria-label="Filter by debate format">
                <a href="{{ route('history.index', array_merge(request()->query(), ['tab' => 'tournament'])) }}" role="tab" class="surf-segment-btn {{ request('tab', $defaultTab) === 'tournament' ? 'is-active' : '' }}" aria-selected="{{ request('tab', $defaultTab) === 'tournament' ? 'true' : 'false' }}" aria-controls="history-sessions-panel">
                    Tournament
                    <span class="surf-segment-count">{{ $tournamentCount }}</span>
                </a>
                <a href="{{ route('history.index', array_merge(request()->query(), ['tab' => 'sparring'])) }}" role="tab" class="surf-segment-btn {{ request('tab', $defaultTab) === 'sparring' ? 'is-active' : '' }}" aria-selected="{{ request('tab', $defaultTab) === 'sparring' ? 'true' : 'false' }}" aria-controls="history-sessions-panel">
                    Sparring
                    <span class="surf-segment-count">{{ $sparringCount }}</span>
                </a>
            </div>

            <form method="GET" action="{{ route('history.index') }}" id="history-filters" class="surf-toolbar-filters">
                <input type="hidden" name="tab" value="{{ request('tab', $defaultTab) }}">

                <div class="surf-search">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search by motion…" aria-label="Search debates by motion" onchange="this.form.submit()">
                    @if(request('search'))
                        <a href="{{ route('history.index', array_merge(request()->except('search'), ['tab' => request('tab', $defaultTab)])) }}" class="surf-search-clear" aria-label="Clear search">&times;</a>
                    @endif
                </div>

                <div class="surf-field">
                    <select name="status" class="surf-select" aria-label="Filter by status" onchange="this.form.submit()">
                        <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All statuses</option>
                        <option value="adjudicated" {{ request('status') === 'adjudicated' ? 'selected' : '' }}>Adjudicated</option>
                        <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In progress</option>
                    </select>
                    <svg class="surf-field-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                </div>

                <div class="surf-field surf-sort-field">
                    <label class="surf-sr-only" for="history-sort">Sort sessions</label>
                    <select id="history-sort" name="sort" class="surf-select" aria-label="Sort sessions" onchange="this.form.submit()">
                        <option value="newest" {{ request('sort', 'newest') === 'newest' ? 'selected' : '' }}>Newest first</option>
                        <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Oldest first</option>
                        <option value="highest" {{ request('sort') === 'highest' ? 'selected' : '' }}>Highest score</option>
                        <option value="lowest" {{ request('sort') === 'lowest' ? 'selected' : '' }}>Lowest score</option>
                    </select>
                    <svg class="surf-field-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                </div>
            </form>
        </div>

        <div id="history-sessions-panel" role="tabpanel">
        @if($debates->isEmpty())

            {{-- Nothing on record at all. It is a status region, so a
                 reader who lands here is told why the page is empty
                 rather than being left to work it out. --}}
            <div class="surf-empty" role="status">
                <div class="surf-empty-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="16" x2="8" y1="13" y2="13"/>
                        <line x1="16" x2="8" y1="17" y2="17"/>
                    </svg>
                </div>
                @if ($defaultTab === 'tournament')
                    <h3 class="surf-empty-title">No tournament sessions yet</h3>
                    <p class="surf-empty-text">
                        Tournament rounds are judged on Matter, Manner and Method and produce a full adjudication report.
                    </p>
					<div class="surf-empty-action">
						<a href="{{ route('setup') }}" class="surf-btn surf-btn-primary">Start Tournament Debate</a>
					</div>
                @else
                    <h3 class="surf-empty-title">No sparring sessions yet</h3>
                    <p class="surf-empty-text">
                        Sparring rounds are informal and free-flowing, good for practising quick argument construction.
                    </p>
					<div class="surf-empty-action">
						<a href="{{ route('setup') }}" class="surf-btn surf-btn-primary">Start Sparring Debate</a>
					</div>
                @endif
            </div>

        @else

            <div class="surf-table-wrap">
                <table class="surf-table surf-table--records">
                    <caption class="surf-sr-only">
                        Every debate session on record, with its opponent, date, status and adjudication score.
                    </caption>
                    <thead>
                        <tr>
                            <th scope="col" class="col-primary">Motion</th>
                            <th scope="col" class="col-person">Opponent</th>

                            {{-- Two sortable columns. The header is the
                                 control, so the sort direction is
                                 announced by the screen reader through
                                 aria-sort rather than only drawn. --}}
                            <th scope="col" class="col-date"
                                aria-sort="{{ request('sort', 'newest') === 'oldest' ? 'ascending' : (request('sort', 'newest') === 'newest' ? 'descending' : 'none') }}">
                                <button type="submit"
                                        form="history-filters"
                                        name="sort"
                                        value="{{ request('sort', 'newest') === 'newest' ? 'oldest' : 'newest' }}"
                                        class="surf-sort {{ in_array(request('sort', 'newest'), ['newest', 'oldest']) ? 'is-active' : '' }} {{ request('sort', 'newest') === 'newest' ? 'is-desc' : '' }}">
                                    Date
                                    <svg class="surf-sort-icon" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="18 15 12 9 6 15"/></svg>
                                </button>
                            </th>

                            <th scope="col" class="col-status">Status</th>

                            <th scope="col" class="is-numeric col-score"
                                aria-sort="{{ in_array(request('sort'), ['highest', 'lowest']) ? (request('sort') === 'highest' ? 'descending' : 'ascending') : 'none' }}">
                                <button type="submit"
                                        form="history-filters"
                                        name="sort"
                                        value="{{ request('sort') === 'highest' ? 'lowest' : 'highest' }}"
                                        class="surf-sort surf-sort--numeric {{ in_array(request('sort'), ['highest', 'lowest']) ? 'is-active' : '' }} {{ request('sort') === 'highest' ? 'is-desc' : '' }}">
                                    Score
                                    <svg class="surf-sort-icon" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="18 15 12 9 6 15"/></svg>
                                </button>
                            </th>

                            <th scope="col" class="col-actions"><span class="surf-sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($debates as $debate)
                        @php
                            $motionText = $debate->motion->textFor($debate->language);
                            $adj        = $debate->adjudication;
                            $isBn       = $debate->language === 'bn';
                            $fontStyle  = $isBn ? "font-family:'Noto Sans Bengali',sans-serif;" : '';
                            $href       = $adj
                                ? route('debates.feedback', $debate->id)
                                : route('debates.show', $debate->id);
                        @endphp

                        <tr data-mode="{{ $debate->mode->value }}"
                            data-status="{{ $adj ? 'adjudicated' : 'in_progress' }}"
                            data-motion="{{ $motionText }}"
                            data-score="{{ $adj ? $adj->total_score : '' }}"
                            data-created="{{ $debate->created_at->getTimestamp() }}">

                            <td data-label="" class="col-primary">
                                <a href="{{ $href }}" class="surf-cell-primary surf-cell-clamp" style="{{ $fontStyle }}">{{ $motionText }}</a>

                                {{-- The facts that belong to the record but
                                     not to its name. A tag rather than a
                                     column, so the motion keeps the room. --}}
                                <span class="surf-record-meta">
                                    <span class="surf-tag">{{ ucfirst($debate->mode->value) }}</span>
                                    <span class="surf-tag">{{ ucfirst($debate->user_side) }}</span>
                                    <span class="surf-tag">{{ ucfirst(str_replace('_', ' ', $debate->difficulty)) }}</span>

                                    {{-- The language is tagged only when it
                                         is not the default. English is
                                         every session's baseline and
                                         repeating it on every row is
                                         noise; a Bangla session is worth
                                         naming. --}}
                                    @if ($isBn)
                                        <span class="surf-tag">Bangla</span>
                                    @endif
                                </span>
                            </td>

                            <td data-label="Opponent" class="col-person">{{ $debate->persona->name }}</td>

                            <td data-label="Date" class="col-date">
                                {{-- The date and the time are wrapped in
                                     one box so the stacked layout cannot
                                     split them across the row. --}}
                                <time class="surf-cell-date"
                                      datetime="{{ $debate->created_at->toIso8601ZuluString() }}"
                                      data-local-datetime>
                                    <span data-local-date>{{ $debate->created_at->format('d M Y') }}</span>
                                    <span class="surf-cell-sub" data-local-time>{{ $debate->created_at->format('H:i') }}</span>
                                </time>
                            </td>

                            <td data-label="Status" class="col-status">
                                @if ($adj)
                                    <span class="surf-pill surf-pill--done">Adjudicated</span>
                                @else
                                    <span class="surf-pill surf-pill--live">In progress</span>
                                @endif
                            </td>

                            <td data-label="Score" class="is-numeric col-score">
                                @if ($adj)
                                    {{-- The figure is the score; the meter
                                         under it says where that figure
                                         sits between zero and a hundred.
                                         The meter supports the number
                                         rather than replacing it. --}}
                                    <span class="surf-score-cell">
                                        <span class="surf-score">
                                            <span class="surf-score-value">{{ $adj->total_score }}</span>
                                            <span class="surf-score-denom">/100</span>
                                        </span>
                                        <span class="surf-meter" role="presentation">
                                            <span class="surf-meter-fill" style="width: {{ $adj->total_score }}%;"></span>
                                        </span>
                                    </span>
                                @else
                                    <span class="surf-cell-status" aria-label="Not yet scored">&mdash;</span>
                                @endif
                            </td>

                            <td data-label="" class="col-actions">
                                <div class="surf-row-actions">
                                    @if ($adj)
                                        {{-- The report is the destination
                                             worth a label: it is what the
                                             reader came to this row for.
                                             The arena beside it is a
                                             second look at the same
                                             session, so it carries an
                                             icon and a name for the
                                             screen reader instead of
                                             another word. --}}
                                        <a href="{{ route('debates.feedback', $debate->id) }}" class="surf-btn surf-btn-secondary surf-btn-sm">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                            Report
                                        </a>
                                        <a href="{{ route('debates.show', $debate->id) }}" class="surf-btn surf-btn-outline surf-btn-sm surf-btn-icon" title="Open the arena" aria-label="Open the arena for {{ \Illuminate\Support\Str::limit($motionText, 60) }}">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                        </a>
                                    @else
                                        <a href="{{ route('debates.show', $debate->id) }}" class="surf-btn surf-btn-primary surf-btn-sm">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                            Resume
                                        </a>
                                    @endif

                                    @if(in_array($debate->id, $deletableIds, true))
                                    <form action="{{ route('debates.destroy', $debate->id) }}" method="POST"
                                          x-ref="deleteForm{{ $loop->index }}"
                                          style="display:contents;"
                                          @submit.prevent="confirmAction({
                                              title: 'Delete Debate Session',
                                              message: 'Are you sure you want to permanently delete this debate session? This action cannot be undone.',
                                              confirmText: 'Delete Session'
                                          }).then(() => $refs.deleteForm{{ $loop->index }}.submit())">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="surf-btn surf-btn-danger surf-btn-sm surf-btn-icon" title="Delete session" aria-label="Delete session: {{ \Illuminate\Support\Str::limit($motionText, 60) }}">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <polyline points="3 6 5 6 21 6"/>
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                            </svg>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Empty state for filtered results (no matches on current page) --}}
            @if($debates->total() > 0 && $debates->count() === 0)
            <div class="surf-empty" role="status">
                <div class="surf-empty-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                </div>
                <h3 class="surf-empty-title">No sessions match your filters</h3>
                <p class="surf-empty-text">Try adjusting your search or status filter, or clear filters to see all sessions.</p>
                <div class="surf-empty-action">
                    <a href="{{ route('history.index', ['tab' => request('tab', $defaultTab)]) }}" class="surf-btn surf-btn-secondary">Clear filters</a>
                    <a href="{{ route('setup') }}" class="surf-btn surf-btn-primary">New Debate</a>
                </div>
            </div>
            @endif

            {{-- Table footer with pagination --}}
            <div class="surf-table-foot">
                <span class="surf-table-foot-meta" aria-live="polite">
                    Showing {{ $debates->firstItem() ?? 0 }} to {{ $debates->lastItem() ?? 0 }} of {{ $debates->total() }} sessions
                </span>

                {{-- Pagination links --}}
                @if($debates->hasPages())
                <div class="surf-pagination" role="navigation" aria-label="Pagination">
                    {{-- Previous --}}
                    @if($debates->onFirstPage())
                        <span class="surf-page-link surf-page-link--disabled" aria-disabled="true">&laquo; Previous</span>
                    @else
                        <a href="{{ $debates->previousPageUrl() }}" class="surf-page-link" rel="prev">&laquo; Previous</a>
                    @endif

                    {{-- Page numbers --}}
                    @foreach($debates->getUrlRange(1, $debates->lastPage()) as $page => $url)
                        @if($page === $debates->currentPage())
                            <span class="surf-page-link surf-page-link--current" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="surf-page-link">{{ $page }}</a>
                        @endif
                    @endforeach

                    {{-- Next --}}
                    @if($debates->onLastPage())
                        <span class="surf-page-link surf-page-link--disabled" aria-disabled="true">Next &raquo;</span>
                    @else
                        <a href="{{ $debates->nextPageUrl() }}" class="surf-page-link" rel="next">Next &raquo;</a>
                    @endif
                </div>
                @endif
            </div>

        @endif
        </div>
    </div>

</div>

@endsection
