<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\EventCategories;

use App\Models\EventCategory;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class EventCategoryResource extends Resource
{
    protected static ?string $model = EventCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('filament.admin.navigation.media');
    }

    public static function getModelLabel(): string
    {
        return __('event_categories.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('event_categories.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            self::name('de'),
            self::name('en'),
            TextInput::make('slug')
                ->label(__('event_categories.fields.slug'))
                ->helperText(__('event_categories.hints.slug'))
                ->required()
                ->maxLength(60)
                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                ->unique(ignoreRecord: true),
            Toggle::make('is_active')
                ->label(__('event_categories.fields.is_active'))
                ->helperText(__('event_categories.hints.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name_de')->label(__('event_categories.fields.name_de'))->searchable(),
                TextColumn::make('name_en')->label(__('event_categories.fields.name_en'))->searchable(),
                TextColumn::make('slug')->label(__('event_categories.fields.slug')),
                TextColumn::make('clips_count')->label(__('event_categories.fields.clips'))->counts('clips'),
                IconColumn::make('is_active')->label(__('event_categories.fields.is_active'))->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEventCategories::route('/'),
            'create' => Pages\CreateEventCategory::route('/create'),
            'edit' => Pages\EditEventCategory::route('/{record}/edit'),
        ];
    }

    /** Commas and semicolons separate values in the info CSV, so a name cannot contain them. */
    private static function name(string $locale): TextInput
    {
        return TextInput::make('name_' . $locale)
            ->label(__('event_categories.fields.name_' . $locale))
            ->required()
            ->maxLength(80)
            ->notRegex('/[,;]/')
            ->unique(ignoreRecord: true);
    }
}
