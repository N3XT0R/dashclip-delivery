<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\HelpLinks;

use App\Enum\Help\HelpPageEnum;
use App\Models\HelpLink;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class HelpLinkResource extends Resource
{
    protected static ?string $model = HelpLink::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('filament.admin.navigation.content');
    }

    public static function getModelLabel(): string
    {
        return __('help.links.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('help.links.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            self::title('de'),
            self::title('en'),
            self::url('de'),
            self::url('en'),
            Select::make('pages')
                ->label(__('help.links.fields.pages'))
                ->options(HelpPageEnum::class)
                ->multiple()
                ->required(),
            DateTimePicker::make('new_until')
                ->label(__('help.links.fields.new_until'))
                ->helperText(__('help.links.hints.new_until'))
                ->seconds(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title_' . (app()->getLocale() === 'de' ? 'de' : 'en'))
                    ->label(__('help.links.fields.title'))
                    ->searchable(),
                TextColumn::make('pages')->label(__('help.links.fields.pages'))->badge(),
                TextColumn::make('new_until')
                    ->label(__('help.links.fields.new_until'))
                    ->dateTime('d.m.Y, H:i')
                    ->placeholder('–')
                    ->sortable(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHelpLinks::route('/'),
            'create' => Pages\CreateHelpLink::route('/create'),
            'edit' => Pages\EditHelpLink::route('/{record}/edit'),
        ];
    }

    private static function title(string $locale): TextInput
    {
        return TextInput::make('title_' . $locale)
            ->label(__('help.links.fields.title_' . $locale))
            ->maxLength(255)
            ->required();
    }

    private static function url(string $locale): TextInput
    {
        return TextInput::make('url_' . $locale)
            ->label(__('help.links.fields.url_' . $locale))
            ->helperText(__('help.links.hints.url'))
            ->rule('url:https')
            ->maxLength(2048)
            ->required();
    }
}
