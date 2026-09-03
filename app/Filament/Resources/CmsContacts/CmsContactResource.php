<?php

namespace App\Filament\Resources\CmsContacts;

use App\Filament\Resources\CmsContacts\Pages\ListCmsContacts;
use App\Models\CmsContact;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CmsContactResource extends Resource
{
    protected static ?string $model = CmsContact::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static string|\UnitEnum|null $navigationGroup = 'Website CMS';

    protected static ?int $navigationSort = 7;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Centres & Phones';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')->options(CmsContact::TYPES)->required()->default('centre'),
            TextInput::make('name')->required(),
            TextInput::make('phone'),
            TextInput::make('email')->email(),
            Textarea::make('address')->rows(2)->columnSpanFull(),
            Textarea::make('extra')->label('Notes')->rows(2)->columnSpanFull(),
            Toggle::make('is_active')->default(true),
            TextInput::make('sort')->numeric()->default(0),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')->badge()->formatStateUsing(fn ($state) => CmsContact::TYPES[$state] ?? $state),
                TextColumn::make('name')->searchable(),
                TextColumn::make('phone'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([SelectFilter::make('type')->options(CmsContact::TYPES)])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCmsContacts::route('/')];
    }
}
