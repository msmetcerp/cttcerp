<?php

namespace App\Filament\Resources\CmsVideos;

use App\Filament\Resources\CmsVideos\Pages\ListCmsVideos;
use App\Models\CmsVideo;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CmsVideoResource extends Resource
{
    protected static ?string $model = CmsVideo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static string|\UnitEnum|null $navigationGroup = 'Website CMS';

    protected static ?int $navigationSort = 9;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Videos';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->columnSpanFull(),
            TextInput::make('youtube_url')->label('YouTube URL')->url()->columnSpanFull(),
            FileUpload::make('thumbnail_path')->image()->disk('public')->directory('cms/videos')->visibility('public')->columnSpanFull(),
            Toggle::make('is_active')->default(true),
            TextInput::make('sort')->numeric()->default(0),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('youtube_url')->limit(40),
                IconColumn::make('is_active')->boolean(),
            ])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCmsVideos::route('/')];
    }
}
