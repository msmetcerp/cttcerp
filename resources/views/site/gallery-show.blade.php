@extends('site.layout', ['title' => $album->title.' | Gallery'])

@section('content')
<section class="inner-hero">
    <div class="container">
        <p class="crumb"><a href="{{ route('site.home') }}">Home</a> / <a href="{{ route('site.gallery') }}">Gallery</a></p>
        <h1>{{ $album->title }}</h1>
    </div>
</section>
<div class="container page-shell">
    @if($album->description)<p>{{ $album->description }}</p>@endif
    <div class="gallery-grid">
        @foreach($album->photos as $photo)
            <a href="{{ $photo->imageUrl() }}" target="_blank" rel="noopener">
                <img src="{{ $photo->imageUrl() }}" alt="{{ $photo->caption }}">
                @if($photo->caption)<span>{{ $photo->caption }}</span>@endif
            </a>
        @endforeach
    </div>
</div>
@endsection
