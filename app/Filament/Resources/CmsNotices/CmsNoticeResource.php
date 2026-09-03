<?php

namespace App\Filament\Resources\CmsNotices;

use App\Filament\Resources\CmsNotices\Pages\CreateCmsNotice;
use App\Filament\Resources\CmsNotices\Pages\EditCmsNotice;
use App\Filament\Resources\CmsNotices\Pages\ListCmsNotices;
use App\Models\CmsNotice;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CmsNoticeResource extends Resource
{
    protected static ?string $model = CmsNotice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|\UnitEnum|null $navigationGroup = 'Website CMS';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Notices & Ads';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                Select::make('type')->options(CmsNotice::TYPES)->required()->default('advertisement'),
                TextInput::make('title')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set, $get) => filled($get('slug')) ? null : $set('slug', Str::slug((string) $state))),
                TextInput::make('slug')->required()->unique(ignoreRecord: true),
                DatePicker::make('published_on')->default(now()),
                DatePicker::make('expires_on'),
                TextInput::make('external_url')->url()->columnSpanFull(),
                FileUpload::make('file_path')
                    ->label('Attachment (PDF / image)')
                    ->disk('public')
                    ->directory('cms/notices')
                    ->visibility('public')
                    ->columnSpanFull(),
                RichEditor::make('body')->columnSpanFull(),
                Toggle::make('is_featured')->label('Show on homepage'),
                Toggle::make('is_published')->default(true),
                TextInput::make('sort')->numeric()->default(0),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')->badge()->formatStateUsing(fn ($state) => CmsNotice::TYPES[$state] ?? $state),
                TextColumn::make('title')->searchable()->limit(50),
                TextColumn::make('published_on')->date('d-m-Y')->sortable(),
                IconColumn::make('is_featured')->boolean()->label('Home'),
                IconColumn::make('is_published')->boolean()->label('Live'),
            ])
            ->filters([
                SelectFilter::make('type')->options(CmsNotice::TYPES),
            ])
            ->defaultSort('published_on', 'desc')
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCmsNotices::route('/'),
            'create' => CreateCmsNotice::route('/create'),
            'edit' => EditCmsNotice::route('/{record}/edit'),
        ];
    }
}
