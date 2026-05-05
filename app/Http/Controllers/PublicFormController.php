<?php

namespace App\Http\Controllers;

use App\Models\Form;
use App\Models\FormSubmission;
use Illuminate\Http\Request;

class PublicFormController extends Controller
{
    public function show($slug)
    {
        $form = Form::where('slug', $slug)->where('is_active', true)->firstOrFail();
        return view('public.forms.show', compact('form'));
    }

    public function submit(Request $request, $slug)
    {
        $form = Form::where('slug', $slug)->where('is_active', true)->firstOrFail();
        
        // Simple validation can be added here based on $form->fields
        
        FormSubmission::create([
            'form_id' => $form->id,
            'user_id' => auth()->id(),
            'content' => $request->except('_token'),
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'Thank you! Your response has been recorded.');
    }
}
