@extends('site.layout', ['title' => 'Contact Us | CTTC'])

@section('content')
<section class="inner-hero">
    <div class="container">
        <p class="crumb"><a href="{{ route('site.home') }}">Home</a> / Contact Us</p>
        <h1>Contact Us</h1>
        <p>{{ $cms->setting('working_hours') }} · {{ $cms->setting('weekly_holidays') }}</p>
    </div>
</section>
<div class="container page-shell">
    <div class="cards" style="margin-bottom:22px;">
        @foreach($centres as $centre)
            <div class="card">
                <h3>{{ $centre->name }}</h3>
                <p>{{ $centre->address }}</p>
                @if($centre->phone)<p>Phone: {{ $centre->phone }}</p>@endif
                @if($centre->email)<p>Email: <a href="mailto:{{ $centre->email }}">{{ $centre->email }}</a></p>@endif
                @if($centre->extra)<p class="muted">{{ $centre->extra }}</p>@endif
            </div>
        @endforeach
    </div>

    @if($departments->isNotEmpty())
        <article class="prose" style="margin-bottom:22px;">
            <h3>Direct numbers</h3>
            <table>
                <thead><tr><th>Department</th><th>Contact number</th></tr></thead>
                <tbody>
                @foreach($departments as $dept)
                    <tr><td>{{ $dept->name }}</td><td>{{ $dept->phone }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </article>
    @endif

    @if(session('status'))
        <div class="alert">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="errors">{{ $errors->first() }}</div>
    @endif
    <form class="enquiry" method="post" action="{{ route('site.contact.submit') }}">
        @csrf
        <h3 style="margin-top:0; color:var(--navy);">Send an enquiry</h3>
        <label>Name</label>
        <input name="name" value="{{ old('name') }}" required>
        <label>Email</label>
        <input type="email" name="email" value="{{ old('email') }}">
        <label>Phone</label>
        <input name="phone" value="{{ old('phone') }}">
        <label>Subject</label>
        <input name="subject" value="{{ old('subject') }}">
        <label>Message</label>
        <textarea name="message" rows="5" required>{{ old('message') }}</textarea>
        <p><button class="btn btn-ghost" type="submit">Submit</button></p>
    </form>
</div>
@endsection
