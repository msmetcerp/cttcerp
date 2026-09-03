@extends('site.layout', ['title' => $heading.' | CTTC'])

@section('content')
<section class="inner-hero">
    <div class="container">
        <p class="crumb"><a href="{{ route('site.home') }}">Home</a> / {{ $heading }}</p>
        <h1>{{ $heading }}</h1>
    </div>
</section>
<div class="container page-shell">
    @forelse($notices as $item)
        <div class="notice-row">
            <div>
                <a href="{{ route('site.notice', $item->slug) }}"><strong>{{ $item->title }}</strong></a>
            </div>
            <span class="muted">{{ optional($item->published_on)->format('d M Y') }}</span>
        </div>
    @empty
        <p>No items published yet.</p>
    @endforelse
    <div style="margin-top:16px; display:flex; gap:12px;">
        @if($notices->onFirstPage() === false)
            <a class="btn btn-navy" href="{{ $notices->previousPageUrl() }}">Previous</a>
        @endif
        @if($notices->hasMorePages())
            <a class="btn btn-ghost" href="{{ $notices->nextPageUrl() }}">Next</a>
        @endif
    </div>
</div>
@endsection
