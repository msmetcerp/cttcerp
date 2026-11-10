<?php

namespace App\Filament\Resources\JobRoles\Actions;

use App\Filament\Resources\JobRoles\JobRoleResource;
use App\Models\JobRole;
use App\Support\JobRoleCriteriaOrdering;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class CopyJobRoleAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'copy';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Copy');
        $this->icon(Heroicon::OutlinedSquare2Stack);
        $this->color('gray');
        $this->modalHeading('Copy Job Role');
        $this->modalDescription('Create a new job role with all categories, specific skills, and assessment criteria copied from this role.');
        $this->modalSubmitActionLabel('Copy Job Role');
        $this->modalWidth('lg');
        $this->modalAutofocus();

        $this->authorize(function (JobRole $record): bool {
            $user = auth()->user();
            if (! $user) {
                return false;
            }

            return $user->can('replicate', $record) || $user->can('create', JobRole::class);
        });

        $this->fillForm(fn (JobRole $record): array => [
            'name' => static::generateUniqueCopyName($record->name),
        ]);

        $this->schema([
            TextInput::make('name')
                ->label('New Job Role Name')
                ->required()
                ->maxLength(255)
                ->default(fn (?JobRole $record): ?string => $record ? static::generateUniqueCopyName($record->name) : null)
                ->helperText('Job role name must be unique. Change the name to create a duplicate.')
                ->rule(function () {
                    return function (string $attribute, mixed $value, Closure $fail): void {
                        $name = mb_strtolower(trim((string) $value));

                        if ($name === '') {
                            return;
                        }

                        $exists = JobRole::query()
                            ->whereRaw('LOWER(TRIM(name)) = ?', [$name])
                            ->exists();

                        if ($exists) {
                            $fail('This job role already exists. Please use a different name.');
                        }
                    };
                }),
        ]);

        $this->action(function (JobRole $record, array $data, Action $action): void {
            $newName = trim((string) ($data['name'] ?? ''));

            if ($newName === '') {
                Notification::make()
                    ->title('Error')
                    ->body('Job role name cannot be empty.')
                    ->danger()
                    ->send();

                return;
            }

            if (JobRole::query()->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($newName)])->exists()) {
                Notification::make()
                    ->title('Error')
                    ->body('A job role with this name already exists. Please choose a different name.')
                    ->danger()
                    ->send();

                return;
            }

            $newRole = DB::transaction(function () use ($record, $newName): JobRole {
                $categoryOrder = $record->wiring_category_order ?: JobRoleCriteriaOrdering::categoryOrder($record);
                $skillOrders = $record->wiring_skill_orders;

                if (empty($skillOrders) && ! empty($categoryOrder)) {
                    $inferredSkills = [];
                    foreach ($categoryOrder as $catId) {
                        $skillsForCat = JobRoleCriteriaOrdering::skillOrder($record, (int) $catId);
                        if (! empty($skillsForCat)) {
                            $inferredSkills[(string) $catId] = $skillsForCat;
                        }
                    }
                    if (! empty($inferredSkills)) {
                        $skillOrders = $inferredSkills;
                    }
                }

                $newJobRole = JobRole::query()->create([
                    'name' => $newName,
                    'wiring_category_order' => $categoryOrder ?: null,
                    'wiring_skill_orders' => $skillOrders ?: null,
                ]);

                // Copy assessment criteria attachments with pivot marks & sort orders
                $criterias = $record->assessmentCriterias()->get();
                if ($criterias->isNotEmpty()) {
                    $syncData = [];
                    foreach ($criterias as $criteria) {
                        $syncData[$criteria->id] = [
                            'max_marks' => $criteria->pivot->max_marks,
                            'min_marks' => $criteria->pivot->min_marks,
                            'pass_marks' => $criteria->pivot->pass_marks,
                            'sort_order' => $criteria->pivot->sort_order,
                        ];
                    }
                    $newJobRole->assessmentCriterias()->sync($syncData);
                    JobRoleCriteriaOrdering::syncPivotSortOrders($newJobRole);
                }

                // Copy knowledge bank items
                $knowledgeBanks = $record->skillKnowledgeBanks()->get();
                foreach ($knowledgeBanks as $bank) {
                    $newJobRole->skillKnowledgeBanks()->create([
                        'title' => $bank->title,
                        'content' => $bank->content,
                        'sort_order' => $bank->sort_order,
                        'is_active' => $bank->is_active,
                    ]);
                }

                return $newJobRole;
            });

            Notification::make()
                ->title('Job role copied successfully')
                ->body("Created '{$newRole->name}' with all categories, specific skills, and criteria.")
                ->success()
                ->send();

            if ($action->getLivewire()) {
                $action->redirect(JobRoleResource::getUrl('edit', ['record' => $newRole]));
            }
        });
    }

    public static function generateUniqueCopyName(string $originalName): string
    {
        $baseName = trim($originalName);

        if (preg_match('/^(.*?)(?:\s*\((?:copy|copy\s+\d+)\))$/i', $baseName, $matches)) {
            $rootName = trim($matches[1]);
        } else {
            $rootName = $baseName;
        }

        $candidate = "{$rootName} (Copy)";
        $counter = 2;

        while (JobRole::query()->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($candidate)])->exists()) {
            $candidate = "{$rootName} (Copy {$counter})";
            $counter++;
        }

        return $candidate;
    }
}
