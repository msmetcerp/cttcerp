<?php

namespace App\Filament\Resources\AuditLogs\Pages;

use App\Filament\Resources\AuditLogResource;
use App\Services\SmartAttendance\AuditChainService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListAuditLogs extends ListRecords
{
    protected static string $resource = AuditLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('verifyHashChainIntegrity')
                ->label('Verify Hash Chain Integrity')
                ->icon('heroicon-o-shield-check')
                ->color('success')
                ->action(function (): void {
                    if (! class_exists(AuditChainService::class)) {
                        Notification::make()
                            ->title('AuditChainService is not registered.')
                            ->warning()
                            ->send();

                        return;
                    }

                    $result = app(AuditChainService::class)->verifyIntegrity();
                    $isValid = (bool) ($result['valid'] ?? $result['intact'] ?? false);
                    $checked = $result['checked'] ?? $result['total_records'] ?? $result['count'] ?? 0;

                    if ($isValid) {
                        Notification::make()
                            ->title('Hash Chain Integrity Verified')
                            ->body("All {$checked} forensic audit log rows passed SHA-256 chain verification with zero tampering.")
                            ->success()
                            ->send();
                    } else {
                        $brokenId = $result['broken_at_id'] ?? $result['first_invalid_id'] ?? 'unknown';
                        Notification::make()
                            ->title('TAMPER ALERT: Hash Chain Broken!')
                            ->body("Integrity check failed at audit row #{$brokenId} (checked {$checked} rows).")
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
        ];
    }
}
