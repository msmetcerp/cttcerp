<?php

namespace App\Filament\Resources\CmsLinks;

use App\Filament\Resources\CmsLinks\Pages\ListCmsLinks;
use App\Models\CmsLink;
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

class CmsLinkResource extends Resource
{
    protected static ?string $model = CmsLink::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static string|\UnitEnum|null $navigationGroup = 'Website CMS';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Useful Links';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('group')->options(CmsLink::GROUPS)->required()->default('important'),
            TextInput::make('title')->required(),
            TextInput::make('url')->required()->columnSpanFull(),
            Toggle::make('is_active')->default(true),
            TextInput::make('sort')->numeric()->default(0),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('group')->badge()->formatStateUsing(fn ($state) => CmsLink::GROUPS[$state] ?? $state),
                TextColumn::make('title')->searchable(),
                TextColumn::make('url')->limit(40),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([SelectFilter::make('group')->options(CmsLink::GROUPS)])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCmsLinks::route('/')];
    }
}
