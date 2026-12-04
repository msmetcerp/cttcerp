<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HostelNoDuesCertificates\Pages\CreateHostelNoDuesCertificate;
use App\Filament\Resources\HostelNoDuesCertificates\Pages\EditHostelNoDuesCertificate;
use App\Filament\Resources\HostelNoDuesCertificates\Pages\ListHostelNoDuesCertificates;
use App\Models\BedAllocation;
use App\Models\HostelNoDuesCertificate;
use App\Models\Student;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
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
use Illuminate\Database\Eloquent\Builder;

class HostelNoDuesCertificateResource extends Resource
{
    protected static ?string $model = HostelNoDuesCertificate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Hostel Management';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('No Dues Clearance Form')
                    ->columns(2)
                    ->schema([
                        TextInput::make('certificate_number')
                            ->label('Certificate #')
                            ->default(fn () => 'NDC-HSTL-' . date('Y') . '-' . strtoupper(substr(uniqid(), -5)))
                            ->disabled()
                            ->dehydrated()
                            ->required(),

                        Select::make('student_id')
                            ->label('Student')
                            ->options(fn () => Student::with('user')->get()->mapWithKeys(fn ($s) => [$s->id => "{$s->roll_no} - {$s->user?->name}"]))
                            ->searchable()
                            ->required(),

                        Select::make('bed_allocation_id')
                            ->label('Hostel Bed Allocation')
                            ->options(fn () => BedAllocation::pluck('academic_year', 'id'))
                            ->required(),

                        TextInput::make('academic_year')
                            ->default('2026-2027')
                            ->required(),

                        DatePicker::make('issue_date')
                            ->default(today())
                            ->required(),

                        Select::make('status')
                            ->options([
                                'pending' => 'Pending Clearance',
                                'cleared' => 'Cleared / No Dues Approved',
                                'rejected' => 'Rejected',
                            ])
                            ->default('pending')
                            ->required(),

                        TextInput::make('unpaid_dues_amount')
                            ->label('Unpaid Dues Balance (₹)')
                            ->numeric()
                            ->prefix('₹')
                            ->default(0.00),

                        TextInput::make('caution_deposit_refunded')
                            ->label('Caution Deposit Refunded (₹)')
                            ->numeric()
                            ->prefix('₹')
                            ->default(0.00),
                    ]),

                Section::make('Departmental Approvals')
                    ->columns(2)
                    ->schema([
                        Toggle::make('warden_clearance')
                            ->label('Warden Asset / Room Handover Clearance')
                            ->default(false),

                        Toggle::make('accountant_clearance')
                            ->label('Accounts / Finance Fee Clearance')
                            ->default(false),

                        Textarea::make('remarks')
                            ->columnSpanFull()
                            ->rows(3),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('certificate_number')
                    ->label('Certificate #')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('student.roll_no')
                    ->label('Roll No')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('student.user.name')
                    ->label('Student')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('issue_date')
                    ->date()
                    ->sortable(),

                IconColumn::make('warden_clearance')
                    ->label('Warden')
                    ->boolean(),

                IconColumn::make('accountant_clearance')
                    ->label('Accounts')
                    ->boolean(),

                TextColumn::make('unpaid_dues_amount')
                    ->label('Unpaid Dues')
                    ->money('INR'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'cleared' => 'success',
                        'pending' => 'warning',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'cleared' => 'Cleared',
                        'rejected' => 'Rejected',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user) {
            return $query;
        }

        if ($user->hasRole(['Super Admin', 'Admin', 'super_admin', 'Director', 'accountant'])) {
            return $query;
        }

        if ($user->hasRole('hostel_warden')) {
            return $query->whereHas('bedAllocation.bed.room.floor.building', fn ($b) => $b->where('warden_id', $user->id));
        }

        if ($user->hasRole('student')) {
            return $query->where('student_id', $user->student?->id ?? 0);
        }

        if ($user->hasRole('parent')) {
            return $query->whereIn('student_id', $user->getVerifiedWardIds());
        }

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHostelNoDuesCertificates::route('/'),
            'create' => CreateHostelNoDuesCertificate::route('/create'),
            'edit' => EditHostelNoDuesCertificate::route('/{record}/edit'),
        ];
    }
}
