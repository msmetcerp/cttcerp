@extends('site.layout', ['title' => 'Team CTTC'])

@section('content')
<section class="inner-hero">
    <div class="container">
        <p class="crumb"><a href="{{ route('site.home') }}">Home</a> / Team CTTC</p>
        <h1>Team CTTC</h1>
    </div>
</section>
<div class="container page-shell">
    <div class="cards">
        @forelse($members as $member)
            <div class="card">
                @if($member->photoUrl())
                    <img src="{{ $member->photoUrl() }}" alt="{{ $member->name }}" style="width:96px;height:96px;object-fit:cover;border-radius:12px;">
                @endif
                <h3>{{ $member->name }}</h3>
                <p>{{ $member->designation }}</p>
                <p class="muted">{{ $member->address }}</p>
                @if($member->phone)<p>Ph: {{ $member->phone }}</p>@endif
                @if($member->email)<p><a href="mailto:{{ $member->email }}">{{ $member->email }}</a></p>@endif
            </div>
        @empty
            <p>Team profiles can be added from the dashboard.</p>
        @endforelse
    </div>
</div>
@endsection
