<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages\MyOffers\Table;

use App\Application\Assignment\AddOfferTeamNote;
use App\Exceptions\Offer\InvalidOfferTeamNoteException;
use App\Exceptions\Offer\OfferTeamAccessDeniedException;
use App\Models\Assignment;
use App\Models\OfferTeamNote;
use App\Repository\OfferTeamNoteRepository;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;

/**
 * Internal comments and ratings of an offer for the channel team, next to the history of the shared
 * watchlist. Nothing here changes the offer itself.
 */
final readonly class TeamNotesActionFactory
{
    public function make(): Action
    {
        return Action::make('team_notes')
            ->label(__('offer_team_notes.action'))
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('gray')
            ->modalHeading(__('offer_team_notes.heading'))
            ->modalDescription(__('offer_team_notes.description'))
            ->modalSubmitActionLabel(__('offer_team_notes.submit'))
            ->modalContent(static fn (Assignment $record): View => self::content($record))
            ->schema([
                Textarea::make('body')
                    ->label(__('offer_team_notes.fields.body'))
                    ->rows(3)
                    ->maxLength(OfferTeamNote::MAX_BODY_LENGTH),
                Select::make('rating')
                    ->label(__('offer_team_notes.fields.rating'))
                    ->placeholder(__('offer_team_notes.fields.no_rating'))
                    ->options(self::ratingOptions()),
            ])
            ->action(static function (Assignment $record, array $data, Action $action): void {
                $rating = ($data['rating'] ?? null) === null || $data['rating'] === '' ? null : (int) $data['rating'];

                try {
                    app(AddOfferTeamNote::class)->handle($record, auth()->user(), $data['body'] ?? null, $rating);
                } catch (InvalidOfferTeamNoteException $exception) {
                    $statePath = $action->getLivewire()
                        ->getSchema($action->getLivewire()->getMountedActionSchemaName())
                        ->getStatePath();

                    throw ValidationException::withMessages([$statePath.'.'.$exception->field => __($exception->translationKey)]);
                } catch (OfferTeamAccessDeniedException) {
                    Notification::make()->title(__('offer_team_notes.access_denied'))->danger()->send();

                    return;
                }

                Notification::make()->title(__('offer_team_notes.saved'))->success()->send();
            });
    }

    /**
     * @return array<int, string> rating => label
     */
    public static function ratingOptions(): array
    {
        $options = [];
        for ($rating = OfferTeamNote::MAX_RATING; $rating >= OfferTeamNote::MIN_RATING; $rating--) {
            $options[$rating] = str_repeat('★', $rating).str_repeat('☆', OfferTeamNote::MAX_RATING - $rating);
        }

        return $options;
    }

    private static function content(Assignment $record): View
    {
        $repository = app(OfferTeamNoteRepository::class);

        return view('filament.standard.offers.team-notes', [
            'notes' => $repository->forAssignment($record),
            'history' => $repository->watchlistHistory($record),
            'addedLabel' => OfferTeamNoteRepository::WATCHLIST_ADDED,
            'ratingLabels' => self::ratingOptions(),
        ]);
    }
}
