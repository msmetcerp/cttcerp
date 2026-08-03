<?php

use App\Models\Form;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $form = Form::query()->where('slug', 'cttc-capacity-planning')->first();

        if (! $form) {
            return;
        }

        $fields = $form->fields ?? [];

        $hasJobNumber = collect($fields)->contains(
            fn (array $field): bool => str_contains(strtolower((string) ($field['data']['label'] ?? '')), 'job number')
        );

        if ($hasJobNumber) {
            return;
        }

        $fields[] = [
            'type' => 'text_input',
            'data' => [
                'label' => 'JOB NUMBER',
                'placeholder' => 'Enter job number',
                'required' => false,
            ],
        ];

        $form->fields = $fields;
        $form->save();
    }

    public function down(): void
    {
        $form = Form::query()->where('slug', 'cttc-capacity-planning')->first();

        if (! $form) {
            return;
        }

        $form->fields = collect($form->fields ?? [])
            ->reject(fn (array $field): bool => str_contains(strtolower((string) ($field['data']['label'] ?? '')), 'job number'))
            ->values()
            ->all();

        $form->save();
    }
};
