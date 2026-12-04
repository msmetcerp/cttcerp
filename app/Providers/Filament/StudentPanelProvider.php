<?php

namespace App\Providers\Filament;

use App\Filament\Resources\AttendanceTransactionResource;
use App\Filament\Resources\HostelAttendanceResource;
use App\Filament\Resources\HostelGatePassResource;
use App\Filament\Resources\HostelInvoiceResource;
use App\Filament\Resources\HostelPaymentResource;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class StudentPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('student')
            ->path('student')
            ->login()
            ->profile()
            ->brandName('CTTC Hostel Student Portal')
            ->colors([
                'primary' => Color::Emerald,
            ])
            ->pages([
                Dashboard::class,
            ])
            ->resources([
                AttendanceTransactionResource::class,
                HostelAttendanceResource::class,
                HostelGatePassResource::class,
                HostelInvoiceResource::class,
                HostelPaymentResource::class,
            ])
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
