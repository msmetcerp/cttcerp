<?php

namespace App\Http\Controllers;

use App\Models\Form;
use App\Models\FormSubmission;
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
