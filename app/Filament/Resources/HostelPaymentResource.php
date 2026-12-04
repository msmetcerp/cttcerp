<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HostelPayments\Pages\CreateHostelPayment;
use App\Filament\Resources\HostelPayments\Pages\EditHostelPayment;
use App\Filament\Resources\HostelPayments\Pages\ListHostelPayments;
use App\Models\HostelInvoice;
use App\Models\HostelPayment;
use App\Models\Student;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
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

class HostelPaymentResource extends Resource
{
    protected static ?string $model = HostelPayment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|\UnitEnum|null $navigationGroup = 'Hostel Management';

    protected static ?int $navigationSort = 9;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Payment Transaction')
                    ->columns(2)
                    ->schema([
                        TextInput::make('receipt_number')
                            ->label('Receipt Number')
                            ->default(fn () => 'REC-HSTL-' . date('Ym') . '-' . strtoupper(substr(uniqid(), -4)))
                            ->disabled()
                            ->dehydrated()
                            ->required(),

                        Select::make('invoice_id')
                            ->label('Hostel Invoice')
                            ->options(fn () => HostelInvoice::pluck('invoice_number', 'id'))
                            ->searchable()
                            ->required(),

                        Select::make('student_id')
                            ->label('Student')
                            ->options(fn () => Student::with('user')->get()->mapWithKeys(fn ($s) => [$s->id => "{$s->roll_no} - {$s->user?->name}"]))
                            ->searchable()
                            ->required(),

                        TextInput::make('amount')
                            ->label('Amount Paid (₹)')
                            ->numeric()
                            ->prefix('₹')
                            ->required(),

                        Select::make('payment_method')
                            ->options([
                                'online_gateway' => 'Online Gateway (Razorpay/BillDesk)',
                                'upi' => 'UPI Transfer',
                                'bank_transfer' => 'NEFT / RTGS',
                                'cash' => 'Cash at Counter',
                                'cheque' => 'Bank Cheque',
                                'pos' => 'Debit/Credit Card POS',
                            ])
                            ->default('online_gateway')
                            ->required(),

                        TextInput::make('transaction_reference')
                            ->label('Transaction Reference / UTR #')
                            ->maxLength(100),

                        DateTimePicker::make('payment_date')
                            ->label('Payment Date & Time')
                            ->default(now())
                            ->required(),

                        Select::make('status')
                            ->options([
                                'successful' => 'Successful',
                                'pending' => 'Pending Clearance',
                                'failed' => 'Failed',
                                'refunded' => 'Refunded',
                            ])
                            ->default('successful')
                            ->required(),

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
                TextColumn::make('receipt_number')
                    ->label('Receipt #')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('invoice.invoice_number')
                    ->label('Invoice #')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('student.roll_no')
                    ->label('Roll No')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('student.user.name')
                    ->label('Student')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('amount')
                    ->money('INR')
                    ->sortable(),

                TextColumn::make('payment_method')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('payment_date')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'successful' => 'success',
                        'pending' => 'warning',
                        'failed' => 'danger',
                        'refunded' => 'info',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('payment_method')
                    ->options([
                        'online_gateway' => 'Online Gateway',
                        'upi' => 'UPI',
                        'bank_transfer' => 'Bank Transfer',
                        'cash' => 'Cash',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'successful' => 'Successful',
                        'pending' => 'Pending',
                        'failed' => 'Failed',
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
            return $query->whereHas('invoice.bedAllocation.bed.room.floor.building', fn ($b) => $b->where('warden_id', $user->id));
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
            'index' => ListHostelPayments::route('/'),
            'create' => CreateHostelPayment::route('/create'),
            'edit' => EditHostelPayment::route('/{record}/edit'),
        ];
    }
}
