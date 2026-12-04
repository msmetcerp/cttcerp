<?php

namespace App\Filament\Resources\AttendanceTransactions\Pages;

use App\Filament\Resources\AttendanceTransactionResource;
use Filament\Resources\Pages\ListRecords;

class ListAttendanceTransactions extends ListRecords
{
    protected static string $resource = AttendanceTransactionResource::class;
}
