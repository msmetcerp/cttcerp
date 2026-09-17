<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\ChoosesSkillGapVendorScope;
use App\Support\SkillGapAuthorization;
use Filament\Pages\Dashboard as BaseDashboard;
use Livewire\Attributes\On;

class Dashboard extends BaseDashboard
{
    use ChoosesSkillGapVendorScope;

    public function mount(): void
    {
        $user = auth()->user();

        if (
            $user && (
                SkillGapAuthorization::isSuperAdmin($user)
                || SkillGapAuthorization::canAssess($user)
                || SkillGapAuthorization::hasAssignedAssessments($user)
            )
        ) {
            $this->restoreOrInitializeVendorScope();
        }
    }

    public function getSubheading(): ?string
    {
        $user = auth()->user();

        if (
            ! $user || ! (
                SkillGapAuthorization::isSuperAdmin($user)
                || SkillGapAuthorization::canAssess($user)
                || SkillGapAuthorization::hasAssignedAssessments($user)
            )
        ) {
            return null;
        }

        return 'Showing: ' . $this->getSelectedVendorLabel() . '.';
    }

    protected function getHeaderActions(): array
    {
        $user = auth()->user();

        if (
            ! $user || ! (
                SkillGapAuthorization::isSuperAdmin($user)
                || SkillGapAuthorization::canAssess($user)
                || SkillGapAuthorization::hasAssignedAssessments($user)
            )
        ) {
            return [];
        }

        return [
            $this->chooseVendorHeaderAction(),
        ];
    }

    #[On('open-choose-vendor')]
    public function openChooseVendorModal(): void
    {
        $this->mountAction('chooseVendor');
    }
}
