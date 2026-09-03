<?php

namespace App\Filament\Resources\CmsDownloads;

use App\Filament\Resources\CmsDownloads\Pages\ListCmsDownloads;
use App\Models\CmsDownload;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CmsDownloadResource extends Resource
{
    protected static ?string $model = CmsDownload::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static string|\UnitEnum|null $navigationGroup = 'Website CMS';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Downloads';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->columnSpanFull(),
            TextInput::make('category'),
            DatePicker::make('published_on')->default(now()),
            Textarea::make('description')->rows(2)->columnSpanFull(),
            FileUpload::make('file_path')->disk('public')->directory('cms/downloads')->visibility('public')->columnSpanFull(),
            TextInput::make('external_url')->url()->columnSpanFull(),
            Toggle::make('is_published')->default(true),
            TextInput::make('sort')->numeric()->default(0),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->limit(60),
                TextColumn::make('category')->badge(),
                IconColumn::make('is_published')->boolean(),
            ])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCmsDownloads::route('/')];
    }
}
