<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Collection;

class FormSubmissionsExport implements FromCollection, WithHeadings, WithMapping
{
    protected $submissions;
    protected $form;

    public function __construct($submissions, $form)
    {
        $this->submissions = $submissions;
        $this->form = $form;
    }

    public function collection()
    {
        return $this->submissions;
    }

    public function headings(): array
    {
        $headings = ['Timestamp'];
        foreach ($this->form->fields as $field) {
            $headings[] = $field['data']['label'] ?? 'Question';
        }
        return $headings;
    }

    public function map($submission): array
    {
        $data = [$submission->created_at->toDateTimeString()];
        foreach ($this->form->fields as $index => $field) {
            $key = "q_" . $index;
            $value = $submission->content[$key] ?? '';
            
            if (is_array($value)) {
                $value = implode(', ', $value);
            }
            
            $data[] = $value;
        }
        return $data;
    }
}
