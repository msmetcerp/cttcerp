@extends('site.layout', ['title' => 'Search | CTTC'])

@section('content')
<section class="inner-hero">
    <div class="container">
        <p class="crumb"><a href="{{ route('site.home') }}">Home</a> / Search</p>
        <h1>Search results{{ $q !== '' ? ' for “'.$q.'”' : '' }}</h1>
    </div>
</section>
<div class="container page-shell">
    @if($q === '')
        <p>Type a keyword in the header search.</p>
    @else
        <h3 style="color:var(--navy);">Pages</h3>
        @forelse($pages as $page)
            <div class="notice-row">
                <a href="{{ route('site.page', $page->slug) }}"><strong>{{ $page->title }}</strong></a>
            </div>
        @empty
            <p class="muted">No matching pages.</p>
        @endforelse
        <h3 style="color:var(--navy); margin-top:24px;">Notices</h3>
        @forelse($notices as $notice)
            <div class="notice-row">
                <a href="{{ route('site.notice', $notice->slug) }}"><strong>{{ $notice->title }}</strong></a>
            </div>
        @empty
            <p class="muted">No matching notices.</p>
        @endforelse
    @endif
</div>
@endsection
