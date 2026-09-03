@extends('site.layout', ['title' => 'Courses | CTTC'])

@section('content')
<section class="inner-hero">
    <div class="container">
        <p class="crumb"><a href="{{ route('site.home') }}">Home</a> / Courses</p>
        <h1>Training courses</h1>
    </div>
</section>
<div class="container page-shell">
    @php $labels = ['LT' => 'Long Term', 'MT' => 'Medium Term', 'ST' => 'Short Term']; @endphp
    @forelse($courses as $type => $items)
        <h3 style="color:var(--navy);">{{ $labels[$type] ?? $type }}</h3>
        <div class="cards" style="margin-bottom:22px;">
            @foreach($items as $course)
                <div class="card">
                    <h3>{{ $course->name }}</h3>
                    <p class="muted">{{ $course->code }} @if($course->duration_days) · {{ $course->duration_days }} days @endif</p>
                    @if($course->description)
                        <p>{{ $course->description }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    @empty
        <p>No public courses yet.</p>
    @endforelse
    <p><a class="btn btn-ghost" href="{{ route('site.page', 'admission') }}">Admission procedure</a></p>
</div>
@endsection
