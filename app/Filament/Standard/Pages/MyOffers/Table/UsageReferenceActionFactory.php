<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages\MyOffers\Table;

use App\Application\Assignment\UpdateUsageReferenceUseCase;
use App\Exceptions\Assignment\InvalidUsageReferenceException;
use App\Exceptions\Assignment\UsageReferenceNotEditableException;
use App\Enum\StatusEnum;
use App\Models\Assignment;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Illuminate\Validation\ValidationException;

final readonly class UsageReferenceActionFactory
{
    /** Build a focused action that never submits the existing note form. */
    public function make(): Action
    {
        return Action::make('edit_usage_reference')
            ->label(__('my_offers.usage.edit'))
            // the table loads the downloads with each row; saving checks the downloaded scope again
            ->visible(fn (?Assignment $record): bool => $record !== null
                && $record->status === StatusEnum::PICKEDUP->value
                && $record->downloads->isNotEmpty())
            ->fillForm(fn (Assignment $record): array => [
                'usage_reference' => $record->usage_reference,
                'usage_video_url' => $record->usage_video_url,
            ])
            ->schema([
                TextInput::make('usage_reference')->label(__('my_offers.usage.reference')),
                TextInput::make('usage_video_url')->label(__('my_offers.usage.video_url')),
            ])
            ->action(function (Assignment $record, array $data, Action $action): void {
                try {
                    app(UpdateUsageReferenceUseCase::class)->handle(
                        $record->getKey(),
                        $data['usage_reference'] ?? null,
                        $data['usage_video_url'] ?? null
                    );
                    $record->refresh();
                } catch (InvalidUsageReferenceException $exception) {
                    throw ValidationException::withMessages([
                        $action->getLivewire()
                            ->getSchema($action->getLivewire()->getMountedActionSchemaName())
                            ->getStatePath().'.'.$exception->field => __($exception->translationKey),
                    ]);
                } catch (UsageReferenceNotEditableException) {
                    throw ValidationException::withMessages([
                        $action->getLivewire()
                            ->getSchema($action->getLivewire()->getMountedActionSchemaName())
                            ->getStatePath().'.usage_reference' => __('my_offers.usage.not_editable'),
                    ]);
                }
            });
    }
}
