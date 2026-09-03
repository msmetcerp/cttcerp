<?php

namespace App\Filament\Resources\CmsMenus;

use App\Filament\Resources\CmsMenus\Pages\ListCmsMenus;
use App\Models\CmsMenu;
use App\Models\CmsPage;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CmsMenuResource extends Resource
{
    protected static ?string $model = CmsMenu::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static string|\UnitEnum|null $navigationGroup = 'Website CMS';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'label';

    protected static ?string $navigationLabel = 'Menus';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('location')->options([
                'top' => 'Top bar',
                'main' => 'Main menu (sidebar)',
                'footer' => 'Footer',
            ])->required()->default('main'),
            TextInput::make('label')->required(),
            TextInput::make('url')->helperText('Leave empty if linking a CMS page. Use /contact, /admin, or full https:// URL.'),
            Select::make('page_id')->label('CMS page')->options(fn () => CmsPage::query()->orderBy('title')->pluck('title', 'id'))->searchable()->preload(),
            Select::make('parent_id')->label('Parent item')->relationship('parent', 'label')->searchable()->preload(),
            Toggle::make('is_external')->label('External link'),
            Toggle::make('open_in_new_tab'),
            Toggle::make('is_active')->default(true),
            TextInput::make('sort')->numeric()->default(0),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('location')->badge(),
                TextColumn::make('label')->searchable(),
                TextColumn::make('page.title')->placeholder('—'),
                TextColumn::make('url')->limit(30),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('sort')->sortable(),
            ])
            ->filters([SelectFilter::make('location')->options(['top' => 'Top', 'main' => 'Main', 'footer' => 'Footer'])])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCmsMenus::route('/')];
    }
}
