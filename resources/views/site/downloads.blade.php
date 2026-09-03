@extends('site.layout', ['title' => 'Downloads | CTTC'])

@section('content')
<section class="inner-hero">
    <div class="container">
        <p class="crumb"><a href="{{ route('site.home') }}">Home</a> / Downloads</p>
        <h1>Downloads</h1>
    </div>
</section>
<div class="container page-shell">
    @forelse($downloads as $category => $items)
        <h3 style="color:var(--navy);">{{ $category }}</h3>
        <div class="cards" style="margin-bottom:22px;">
            @foreach($items as $file)
                <div class="card">
                    <h3>{{ $file->title }}</h3>
                    @if($file->description)<p class="muted">{{ $file->description }}</p>@endif
                    @if($file->fileUrl())
                        <p><a class="btn btn-ghost" href="{{ $file->fileUrl() }}" target="_blank" rel="noopener">Open</a></p>
                    @endif
                </div>
            @endforeach
        </div>
    @empty
        <p>No downloads yet.</p>
    @endforelse
</div>
@endsection
