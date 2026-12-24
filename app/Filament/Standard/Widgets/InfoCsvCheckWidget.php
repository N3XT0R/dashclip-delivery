<?php

declare(strict_types=1);

namespace App\Filament\Standard\Widgets;

use App\DTO\Import\InfoCsvProblemDto;
use App\Services\InfoCsvValidationService;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
use Filament\Widgets\Widget;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Checks an info CSV before the submitter packs and uploads a large archive.
 *
 * The file is only read: nothing is stored and no import is started. The check that
 * every named video is part of the archive needs the videos and stays with the upload.
 */
final class InfoCsvCheckWidget extends Widget implements HasForms
{
    use InteractsWithForms;

    /** Largest CSV accepted for the check, in kilobytes. */
    private const int MAX_SIZE_KB = 1024;

    protected string $view = 'filament.standard.widgets.info-csv-check';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var list<string>|null translated problems of the last check, null before the first check */
    public ?array $problems = null;

    public function mount(): void
    {
        $this->form->fill();
    }

    /**
     * @param Schema $schema
     * @return Schema
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('csv')
                    ->label(__('webdav.csv_check.file'))
                    ->helperText(__('webdav.csv_check.file_hint'))
                    ->storeFiles(false)
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                    ->maxSize(self::MAX_SIZE_KB)
                    ->required()
                    ->afterStateUpdated(fn (): null => $this->problems = null),
            ])
            ->statePath('data');
    }

    /**
     * Validate the uploaded file and keep the translated problems for the view.
     *
     * @param InfoCsvValidationService $validation
     * @return void
     */
    public function check(InfoCsvValidationService $validation): void
    {
        /** @var TemporaryUploadedFile $file */
        $file = $this->form->getState()['csv'];

        $problems = $validation->validateWithoutVideos($file->getClientOriginalName(), $file->get());

        $this->problems = array_map(static fn (InfoCsvProblemDto $problem): string => $problem->message(), $problems);
    }
}
