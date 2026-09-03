@extends('site.layout', ['title' => ($page->meta_title ?: $page->title).' | CTTC', 'description' => $page->meta_description ?: $page->excerpt])

@section('content')
<section class="inner-hero">
    <div class="container">
        <p class="crumb"><a href="{{ route('site.home') }}">Home</a> / {{ $page->title }}</p>
        <h1>{{ $page->title }}</h1>
    </div>
</section>
<div class="container page-shell">
    <article class="prose">{!! $page->body !!}</article>
</div>
@endsection
