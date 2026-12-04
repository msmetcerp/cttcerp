<?php

namespace App\Filament\Resources\HostelPayments\Pages;

use App\Filament\Resources\HostelPaymentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateHostelPayment extends CreateRecord
{
    protected static string $resource = HostelPaymentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['collected_by'] = auth()->id();
        return $data;
    }

    protected function afterCreate(): void
    {
        $payment = $this->getRecord();
        $invoice = $payment->invoice;

        if ($invoice && $payment->status === 'successful') {
            $invoice->paid_amount += $payment->amount;
            $invoice->balance_amount = max(0, $invoice->total_amount - $invoice->paid_amount);

            if ($invoice->balance_amount <= 0) {
                $invoice->status = 'paid';
            } elseif ($invoice->paid_amount > 0) {
                $invoice->status = 'partially_paid';
            }
            $invoice->save();
        }
    }
}
