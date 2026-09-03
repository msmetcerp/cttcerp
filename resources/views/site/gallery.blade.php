@extends('site.layout', ['title' => 'Photo Gallery | CTTC'])

@section('content')
<section class="inner-hero">
    <div class="container">
        <p class="crumb"><a href="{{ route('site.home') }}">Home</a> / Photo Gallery</p>
        <h1>Photo Gallery</h1>
    </div>
</section>
<div class="container page-shell">
    <div class="gallery-grid">
        @forelse($albums as $album)
            <a href="{{ route('site.gallery.show', $album->slug) }}">
                @if($album->coverUrl())
                    <img src="{{ $album->coverUrl() }}" alt="{{ $album->title }}">
                @endif
                <span>{{ $album->title }}</span>
            </a>
        @empty
            <p>Create albums from Website CMS → Gallery.</p>
        @endforelse
    </div>
</div>
@endsection
