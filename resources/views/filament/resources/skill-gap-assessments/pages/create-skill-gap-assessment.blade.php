<x-filament-panels::page>
    @if ($this->hasExistingAssessments)
        <style>
            .sga-existing-card {
                overflow: hidden;
                border: 1px solid #e5e7eb;
                border-radius: 12px;
                background: #fff;
                box-shadow: 0 1px 3px rgba(0, 0, 0, .06);
            }
            .sga-existing-header {
                padding: 20px 24px;
                border-bottom: 1px solid #e5e7eb;
                background: #fffbeb;
            }
            .sga-existing-header h3 {
                margin: 0;
                color: #92400e;
                font-size: 18px;
                font-weight: 700;
                line-height: 1.4;
            }
            .sga-existing-header p {
                margin: 6px 0 0;
                color: #4b5563;
                font-size: 14px;
                line-height: 1.55;
            }
            .sga-existing-content { padding: 20px 24px 24px; }
            .sga-existing-table-wrap {
                width: 100%;
                overflow-x: auto;
                border: 1px solid #e5e7eb;
                border-radius: 9px;
            }
            .sga-existing-table {
                width: 100%;
                min-width: 720px;
                border-collapse: collapse;
                table-layout: fixed;
                font-size: 14px;
            }
            .sga-existing-table th {
                padding: 11px 14px;
                border-bottom: 1px solid #e5e7eb;
                background: #f9fafb;
                color: #374151;
                font-weight: 600;
                text-align: left;
                white-space: nowrap;
            }
            .sga-existing-table td {
                padding: 13px 14px;
                color: #374151;
                vertical-align: middle;
            }
            .sga-existing-table th:nth-child(1) { width: 27%; }
            .sga-existing-table th:nth-child(2) { width: 12%; }
            .sga-existing-table th:nth-child(3) { width: 18%; }
            .sga-existing-table th:nth-child(4) { width: 20%; }
            .sga-existing-table th:nth-child(5) { width: 23%; }
            .sga-existing-assessor {
                color: #111827 !important;
                font-weight: 600;
            }
            .sga-existing-status {
                display: inline-block;
                padding: 3px 9px;
                border-radius: 999px;
                background: #fef3c7;
                color: #92400e;
                font-size: 12px;
                font-weight: 600;
            }
            .sga-existing-view { text-align: right; white-space: nowrap; }
            .sga-existing-actions {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 10px;
                margin-top: 18px;
            }
            .dark .sga-existing-card {
                border-color: rgba(255, 255, 255, .1);
                background: #111827;
            }
            .dark .sga-existing-header {
                border-color: rgba(255, 255, 255, .1);
                background: rgba(245, 158, 11, .08);
            }
            .dark .sga-existing-header h3 { color: #fbbf24; }
            .dark .sga-existing-header p,
            .dark .sga-existing-table td { color: #d1d5db; }
            .dark .sga-existing-table-wrap { border-color: rgba(255, 255, 255, .1); }
            .dark .sga-existing-table th {
                border-color: rgba(255, 255, 255, .1);
                background: rgba(255, 255, 255, .04);
                color: #e5e7eb;
            }
            .dark .sga-existing-assessor { color: #fff !important; }
            @media (max-width: 640px) {
                .sga-existing-header,
                .sga-existing-content { padding: 16px; }
            }
        </style>

        <div class="sga-existing-card">
            <div class="sga-existing-header">
                    <h3>
                        Assessment already started
                    </h3>
                    <p>
                        Another assessor has already started an assessment
                        @if ($employeeName)
                            for <strong>{{ $employeeName }}</strong>
                        @endif
                        . You can view the existing assessment or start a new one.
                    </p>
            </div>

            <div class="sga-existing-content">
                    <div class="sga-existing-table-wrap">
                        <table class="sga-existing-table">
                            <thead>
                                <tr>
                                    <th>Started by</th>
                                    <th>Status</th>
                                    <th>Assessment date</th>
                                    <th>Last updated</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($existingAssessments as $existing)
                                    <tr>
                                        <td class="sga-existing-assessor">
                                            {{ $existing['assessor_name'] }}
                                        </td>
                                        <td>
                                            <span class="sga-existing-status">{{ $existing['status'] }}</span>
                                        </td>
                                        <td>
                                            {{ $existing['assessment_date'] ?? '—' }}
                                        </td>
                                        <td>
                                            {{ $existing['updated_at'] ?? '—' }}
                                        </td>
                                        <td class="sga-existing-view">
                                            <x-filament::button
                                                tag="a"
                                                size="sm"
                                                color="gray"
                                                :href="\App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource::getUrl('edit', ['record' => $existing['id']])"
                                            >
                                                View existing
                                            </x-filament::button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="sga-existing-actions">
                        <x-filament::button
                            tag="a"
                            color="primary"
                            :href="\App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource::getUrl('create') . '?assignment=' . $assignmentId . '&force=1'"
                        >
                            Start a new assessment anyway
                        </x-filament::button>

                        <x-filament::button
                            tag="a"
                            color="gray"
                            :href="\App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource::getUrl('index')"
                        >
                            Cancel
                        </x-filament::button>
                    </div>
            </div>
        </div>
    @else
        @livewire('skill-gap-assessment-form', ['assignmentId' => $assignmentId])
    @endif
</x-filament-panels::page>
