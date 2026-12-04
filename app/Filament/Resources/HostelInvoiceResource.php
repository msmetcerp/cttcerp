<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HostelInvoices\Pages\CreateHostelInvoice;
use App\Filament\Resources\HostelInvoices\Pages\EditHostelInvoice;
use App\Filament\Resources\HostelInvoices\Pages\ListHostelInvoices;
use App\Models\BedAllocation;
use App\Models\HostelInvoice;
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
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HostelInvoiceResource extends Resource
{
    protected static ?string $model = HostelInvoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|\UnitEnum|null $navigationGroup = 'Hostel Management';

    protected static ?int $navigationSort = 8;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Invoice Header')
                    ->columns(2)
                    ->schema([
                        TextInput::make('invoice_number')
                            ->label('Invoice Number')
                            ->default(fn () => 'INV-HSTL-' . date('Ym') . '-' . strtoupper(substr(uniqid(), -4)))
                            ->disabled()
                            ->dehydrated()
                            ->required(),

                        Select::make('student_id')
                            ->label('Student')
                            ->options(fn () => Student::with('user')->get()->mapWithKeys(fn ($s) => [$s->id => "{$s->roll_no} - {$s->user?->name}"]))
                            ->searchable()
                            ->required(),

                        Select::make('bed_allocation_id')
                            ->label('Active Allocation')
                            ->options(fn () => BedAllocation::where('status', 'active')->pluck('academic_year', 'id'))
                            ->required(),

                        TextInput::make('academic_year')
                            ->default('2026-2027')
                            ->required(),

                        DatePicker::make('period_start')
                            ->label('Billing Start Date')
                            ->required(),

                        DatePicker::make('period_end')
                            ->label('Billing End Date')
                            ->required(),

                        DatePicker::make('due_date')
                            ->label('Payment Due Date')
                            ->required()
                            ->default(now()->addDays(15)),

                        Select::make('status')
                            ->options([
                                'unpaid' => 'Unpaid',
                                'partially_paid' => 'Partially Paid',
                                'paid' => 'Paid',
                                'overdue' => 'Overdue',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('unpaid')
                            ->required(),
                    ]),

                Section::make('Financial Totals')
                    ->columns(2)
                    ->schema([
                        TextInput::make('subtotal')
                            ->numeric()
                            ->prefix('₹')
                            ->default(0.00)
                            ->required(),

                        TextInput::make('concession_amount')
                            ->numeric()
                            ->prefix('₹')
                            ->default(0.00),

                        TextInput::make('tax_amount')
                            ->numeric()
                            ->prefix('₹')
                            ->default(0.00),

                        TextInput::make('late_fee_amount')
                            ->numeric()
                            ->prefix('₹')
                            ->default(0.00),

                        TextInput::make('total_amount')
                            ->numeric()
                            ->prefix('₹')
                            ->default(0.00)
                            ->required(),

                        TextInput::make('paid_amount')
                            ->numeric()
                            ->prefix('₹')
                            ->default(0.00),

                        TextInput::make('balance_amount')
                            ->numeric()
                            ->prefix('₹')
                            ->default(0.00),

                        Textarea::make('notes')
                            ->columnSpanFull()
                            ->rows(2),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Invoice #')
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

                TextColumn::make('due_date')
                    ->date()
                    ->sortable(),

                TextColumn::make('total_amount')
                    ->money('INR')
                    ->sortable(),

                TextColumn::make('paid_amount')
                    ->money('INR')
                    ->sortable(),

                TextColumn::make('balance_amount')
                    ->money('INR')
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'partially_paid' => 'warning',
                        'overdue' => 'danger',
                        'unpaid' => 'info',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'unpaid' => 'Unpaid',
                        'partially_paid' => 'Partially Paid',
                        'paid' => 'Paid',
                        'overdue' => 'Overdue',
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
            'index' => ListHostelInvoices::route('/'),
            'create' => CreateHostelInvoice::route('/create'),
            'edit' => EditHostelInvoice::route('/{record}/edit'),
        ];
    }
}
