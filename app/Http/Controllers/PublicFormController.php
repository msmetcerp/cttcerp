<?php

namespace App\Http\Controllers;

use App\Filament\Resources\Forms\Schemas\FormForm;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Room;
use Illuminate\Http\Request;

class PublicFormController extends Controller
{
    public function show(Request $request, $slug)
    {
        $form = Form::where('slug', $slug)->where('is_active', true)->firstOrFail();

        if ($form->requires_auth && !auth()->check()) {
            session()->put('url.intended', url()->full());
            return redirect('/admin/login');
        }

        // Security check for Capacity Planning: Must have Room Number in URL (except for Super Admins)
        $isSuperAdmin = auth()->check() && auth()->user()->hasRole('super_admin');
        if ($slug === 'cttc-capacity-planning' && !$request->has('q_0') && !$isSuperAdmin) {
            return redirect('/');
        }

        return view('public.forms.show', compact('form'));
    }

    public function login($slug)
    {
        session()->put('url.intended', route('forms.show', $slug));
        return redirect('/admin/login');
    }

    public function submit(Request $request, $slug)
    {
        $form = Form::where('slug', $slug)->where('is_active', true)->firstOrFail();
        
        if ($form->requires_auth && !auth()->check()) {
            return redirect('/admin/login');
        }

        $content = $request->except('_token');
        $content = $this->persistCreatedDatabaseOptions($form, $content, $request);
        
        FormSubmission::create([
            'form_id' => $form->id,
            'user_id' => auth()->id(),
            'content' => $content,
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'Thank you! Your response has been recorded.');
    }

    /**
     * When "Allow add new" is enabled, save typed options into form_custom_options.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    protected function persistCreatedDatabaseOptions(Form $form, array $content, Request $request): array
    {
        foreach (array_values($form->fields ?? []) as $index => $field) {
            $type = $field['type'] ?? null;
            $data = $field['data'] ?? [];
            $fieldKey = $data['id'] ?? ('q_'.$index);

            if (empty($data['allow_create_new'])) {
                continue;
            }

            $usesDatabase = in_array($type, ['database_dropdown', 'searchable_select'], true)
                || (($type === 'dropdown') && (($data['options_source'] ?? 'manual') === 'database'));

            if (! $usesDatabase || empty($data['table_name']) || empty($data['column_name'])) {
                continue;
            }

            $submitted = $content[$fieldKey] ?? null;

            if (! is_string($submitted) && ! is_numeric($submitted)) {
                continue;
            }

            $submitted = trim((string) $submitted);

            if ($submitted === '') {
                continue;
            }

            $centreId = $this->resolveCentreIdForOption($request, $data, $content, $fieldKey);

            $content[$fieldKey] = FormForm::ensureCustomOption(
                $form,
                $fieldKey,
                $data,
                $submitted,
                $centreId,
                auth()->id()
            );
        }

        return $content;
    }

    /**
     * @param  array<string, mixed>  $fieldData
     * @param  array<string, mixed>  $content
     */
    protected function resolveCentreIdForOption(Request $request, array $fieldData, array $content, string $fieldKey): ?int
    {
        if ($request->filled('centre_id')) {
            return (int) $request->input('centre_id');
        }

        $sourceTable = (string) ($fieldData['table_name'] ?? '');
        $label = strtolower((string) ($fieldData['label'] ?? ''));
        $isRoomField = $sourceTable === 'rooms' || str_contains($label, 'lab/room') || str_contains($label, 'room');

        if (! $isRoomField) {
            return null;
        }

        $roomName = $content[$fieldKey] ?? null;
        if (! is_string($roomName) && ! is_numeric($roomName)) {
            return null;
        }

        $room = Room::query()
            ->where('name', trim((string) $roomName))
            ->whereNotNull('centre_id')
            ->first();

        return $room?->centre_id;
    }
}
