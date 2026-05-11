<?php

namespace App\Filament\Resources\FormSubmissions\Pages;

use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

use App\Models\Form;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListFormSubmissions extends ListRecords
{
    protected static string $resource = FormSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('export_excel')
                ->label('Export to Excel')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->action(function () {
                    $activeTab = $this->activeTab;
                    
                    if (!$activeTab || $activeTab === 'all') {
                        \Filament\Notifications\Notification::make()
                            ->title('Please select a specific form tab first to export.')
                            ->warning()
                            ->send();
                        return;
                    }

                    $form = Form::where('slug', $activeTab)->first();
                    if ($form) {
                        return \Maatwebsite\Excel\Facades\Excel::download(
                            new \App\Exports\FormSubmissionsExport($form->submissions, $form),
                            "{$form->slug}-responses.xlsx"
                        );
                    }
                }),
            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Widgets\FormSubmissionOverview::class,
        ];
    }

    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make('All Submissions')
                ->icon('heroicon-o-list-bullet'),
        ];

        $forms = Form::all();

        foreach ($forms as $form) {
            $tabs[$form->slug] = Tab::make($form->title)
                ->icon('heroicon-o-document-text')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('form_id', $form->id))
                ->badge($form->submissions()->count())
                ->badgeColor('primary');
        }

        return $tabs;
    }
}
