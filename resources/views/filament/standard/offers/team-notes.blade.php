<div class="space-y-5 text-sm">
    <section class="space-y-2">
        <h3 class="font-medium">{{ __('offer_team_notes.notes_heading') }}</h3>
        @forelse ($notes as $note)
            <article class="rounded-lg border border-gray-200 p-3 dark:border-white/10" data-team-note>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    {{ $note->user?->display_name ?? __('offer_team_notes.former_member') }}
                    · {{ $note->created_at?->format('d.m.Y H:i') }}
                    @if ($note->rating !== null)
                        · <span class="text-warning-600" aria-label="{{ __('offer_team_notes.rating_aria', ['rating' => $note->rating]) }}">{{ $ratingLabels[$note->rating] }}</span>
                    @endif
                </p>
                @if ($note->body !== null)
                    <p class="mt-1 whitespace-pre-line">{{ $note->body }}</p>
                @endif
            </article>
        @empty
            <p class="text-gray-500 dark:text-gray-400">{{ __('offer_team_notes.no_notes') }}</p>
        @endforelse
    </section>

    <section class="space-y-2">
        <h3 class="font-medium">{{ __('offer_team_notes.watchlist_heading') }}</h3>
        @forelse ($history as $entry)
            <p data-watchlist-history>
                {{ $entry->description === $addedLabel ? __('offer_team_notes.watchlist_added') : __('offer_team_notes.watchlist_removed') }}
                {{ __('offer_team_notes.by', ['name' => $entry->causer?->display_name ?? __('offer_team_notes.former_member')]) }}
                · {{ $entry->created_at?->format('d.m.Y H:i') }}
            </p>
        @empty
            <p class="text-gray-500 dark:text-gray-400">{{ __('offer_team_notes.no_watchlist_history') }}</p>
        @endforelse
    </section>
</div>
