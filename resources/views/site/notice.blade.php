@extends('site.layout', ['title' => $notice->title.' | CTTC'])

@section('content')
<section class="inner-hero">
    <div class="container">
        <p class="crumb"><a href="{{ route('site.home') }}">Home</a> / <a href="{{ route('site.notices', $notice->type) }}">{{ \App\Models\CmsNotice::TYPES[$notice->type] ?? 'Notice' }}</a></p>
        <h1>{{ $notice->title }}</h1>
    </div>
</section>
<div class="container page-shell">
    <article class="prose">
        <p class="muted">{{ optional($notice->published_on)->format('d M Y') }}</p>
        {!! $notice->body !!}
        @if($notice->fileUrl())
            <p><a class="btn btn-ghost" href="{{ $notice->fileUrl() }}" target="_blank" rel="noopener">Download / Open attachment</a></p>
        @endif
    </article>
</div>
@endsection
