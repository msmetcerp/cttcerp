<?php

namespace App\Filament\Resources\CmsGalleryAlbums;

use App\Filament\Resources\CmsGalleryAlbums\Pages\ListCmsGalleryAlbums;
use App\Models\CmsGalleryAlbum;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CmsGalleryAlbumResource extends Resource
{
    protected static ?string $model = CmsGalleryAlbum::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|\UnitEnum|null $navigationGroup = 'Website CMS';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Gallery';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set, $get) => filled($get('slug')) ? null : $set('slug', Str::slug((string) $state))),
            TextInput::make('slug')->required()->unique(ignoreRecord: true),
            Textarea::make('description')->rows(2)->columnSpanFull(),
            FileUpload::make('cover_path')->image()->disk('public')->directory('cms/gallery')->visibility('public')->columnSpanFull(),
            Repeater::make('photos')
                ->relationship()
                ->schema([
                    FileUpload::make('image_path')->image()->required()->disk('public')->directory('cms/gallery')->visibility('public'),
                    TextInput::make('caption'),
                    TextInput::make('sort')->numeric()->default(0),
                ])
                ->columns(3)
                ->columnSpanFull()
                ->defaultItems(0),
            Toggle::make('is_published')->default(true),
            TextInput::make('sort')->numeric()->default(0),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('photos_count')->counts('photos')->label('Photos'),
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
        return ['index' => ListCmsGalleryAlbums::route('/')];
    }
}
