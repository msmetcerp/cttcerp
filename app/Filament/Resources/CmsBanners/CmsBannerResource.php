<?php

namespace App\Filament\Resources\CmsBanners;

use App\Filament\Resources\CmsBanners\Pages\ListCmsBanners;
use App\Models\CmsBanner;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CmsBannerResource extends Resource
{
    protected static ?string $model = CmsBanner::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|\UnitEnum|null $navigationGroup = 'Website CMS';

    protected static ?int $navigationSort = 8;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Banners';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Media (Photo or Video)')
                ->description('Choose whether this slide is a Photo or a Video background.')
                ->schema([
                    Select::make('media_type')
                        ->label('Media Type')
                        ->options([
                            'image' => 'Photo / Image',
                            'video' => 'Background Video',
                        ])
                        ->default('image')
                        ->live()
                        ->required(),
                    FileUpload::make('image_path')
                        ->label('Banner Photo')
                        ->image()
                        ->disk('public')
                        ->directory('cms/banners')
                        ->visibility('public')
                        ->visible(fn ($get) => ($get('media_type') ?? 'image') === 'image')
                        ->columnSpanFull(),
                    FileUpload::make('video_path')
                        ->label('Upload Video (MP4 / WebM / OGG)')
                        ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/ogg'])
                        ->disk('public')
                        ->directory('cms/banners/videos')
                        ->visibility('public')
                        ->visible(fn ($get) => $get('media_type') === 'video')
                        ->columnSpanFull(),
                    TextInput::make('video_url')
                        ->label('Or External Video Direct URL')
                        ->url()
                        ->placeholder('https://example.com/video.mp4')
                        ->visible(fn ($get) => $get('media_type') === 'video')
                        ->columnSpanFull(),
                ])->columns(2),

            Section::make('Writeups & Text (Optional override for this slide)')
                ->description('Leave blank to use the default homepage writeups from Website Settings.')
                ->schema([
                    TextInput::make('badge')
                        ->label('Badge Text')
                        ->placeholder('e.g. ADMISSIONS 2026'),
                    TextInput::make('title')
                        ->label('Main Title / Heading')
                        ->placeholder('e.g. Welcome to Central Tool Room & Training Centre, Bhubaneswar'),
                    TextInput::make('subtitle')
                        ->label('Subheading / Programs')
                        ->placeholder('e.g. Diploma | Post Diploma | Postgraduate | Certificate')
                        ->columnSpanFull(),
                    TextInput::make('note')
                        ->label('Highlight Note')
                        ->placeholder('e.g. Skill Loan enabled for eligible programs')
                        ->columnSpanFull(),
                ])->columns(2),

            Section::make('Call-To-Action Buttons')
                ->schema([
                    TextInput::make('button_text')
                        ->label('Primary Button Text')
                        ->placeholder('e.g. Apply Now'),
                    TextInput::make('link_url')
                        ->label('Primary Button Link URL')
                        ->placeholder('e.g. /admission'),
                    TextInput::make('button2_text')
                        ->label('Secondary Button Text')
                        ->placeholder('e.g. Explore Courses'),
                    TextInput::make('button2_url')
                        ->label('Secondary Button Link URL')
                        ->placeholder('e.g. /courses'),
                ])->columns(2),

            Section::make('Timer & Ordering')
                ->schema([
                    TextInput::make('duration')
                        ->label('Slide Timer / Duration (seconds)')
                        ->numeric()
                        ->placeholder('e.g. 5 (leave empty for global timer)')
                        ->helperText('How many seconds this slide stays on screen before advancing.'),
                    TextInput::make('sort')
                        ->label('Display Order')
                        ->numeric()
                        ->default(0),
                    Toggle::make('is_active')
                        ->label('Active on Website')
                        ->default(true),
                ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Preview')
                    ->disk('public'),
                TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->default('Default Hero Title')
                    ->description(fn (CmsBanner $record): ?string => $record->subtitle),
                TextColumn::make('media_type')
                    ->label('Media')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'video' => 'warning',
                        default => 'info',
                    })
                    ->formatStateUsing(fn (?string $state): string => strtoupper($state ?? 'image')),
                TextColumn::make('duration')
                    ->label('Timer')
                    ->suffix('s')
                    ->placeholder('Default'),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('sort')
                    ->label('Order')
                    ->sortable(),
            ])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCmsBanners::route('/')];
    }
}
