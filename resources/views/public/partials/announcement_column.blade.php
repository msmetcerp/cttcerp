@php
    $data = $dataByCentre[$centre->id];
    $showChooseButton = $showChooseButton ?? false;
    $selectedIds = array_values(array_filter($selectedIds ?? [$centre->id]));
    $chooseQuery = ['choose' => 1];
    if ($selectedIds !== []) {
        $chooseQuery['centres'] = implode(',', $selectedIds);
    }
    $chooseUrl = route('public.announcements', $chooseQuery);
@endphp
<h2 class="section-title">
    <img src="{{ asset('images/cttc_logo.png') }}" alt="Logo" />
    <span>{{ strtoupper($centre->name) }}</span>
    @if ($showChooseButton)
        <a
            href="{{ $chooseUrl }}"
            class="choose-centre-btn"
            title="Choose centres"
            onclick="event.stopPropagation();"
        >
            Choose centre
        </a>
    @endif
</h2>

<div class="centre-column-scroll">
    <div class="divide-y divide-zinc-800">
        @forelse($data['rooms'] as $item)
            <div class="lab-card {{ !empty($item['submissions']) ? 'from-form' : (!$item['running_schedules']->isEmpty() ? 'running' : 'available') }}">
                <div class="room-name">
                    <span>{{ $item['room']->name }}</span>
                    @if(!empty($item['submissions']))
                        <span class="status-badge status-form">LIVE ({{ count($item['submissions']) }})</span>
                    @elseif(!$item['running_schedules']->isEmpty())
                        <span class="status-badge status-running">Occupied ({{ $item['running_schedules']->count() }})</span>
                    @endif
                </div>

                @if(!empty($item['submissions']))
                    @foreach($item['submissions'] as $sub)
                        <div class="{{ !$loop->first ? 'entry-divider' : '' }}">
                            <div class="subject-name text-blue-400">{{ strtoupper($sub->content['q_5'] ?? 'COURSE NOT SPECIFIED') }}</div>
                            <div class="details space-y-1">
                                <div><span class="text-zinc-500">FACULTY:</span> {{ $sub->content['q_1'] ?? 'N/A' }}</div>
                                <div>
                                    <span class="text-zinc-500">SHIFT:</span> {{ $sub->content['q_2'] ?? 'N/A' }}
                                    <span class="ml-2 text-yellow-500 font-bold">({{ $sub->content['q_3'] ?? '' }} - {{ $sub->content['q_4'] ?? '' }})</span>
                                </div>
                                <div class="text-emerald-500 font-bold">
                                    TRAINEES/JOB NUMBER: {{ $sub->content['q_6'] ?? '0' }}
                                    @if(filled($sub->content['q_7'] ?? null))
                                        / {{ $sub->content['q_7'] }}
                                    @endif
                                </div>
                                <div class="text-[10px] text-zinc-600 italic">Reported at {{ $sub->created_at->format('H:i') }}</div>
                            </div>
                        </div>
                    @endforeach
                @elseif(!$item['running_schedules']->isEmpty())
                    @foreach($item['running_schedules'] as $sched)
                        <div class="{{ !$loop->first ? 'entry-divider' : '' }}">
                            <div class="subject-name">{{ $sched->subject->name }}</div>
                            <div class="details">
                                <div>Time: {{ \Carbon\Carbon::parse($sched->timeSlot->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($sched->timeSlot->end_time)->format('H:i') }}</div>
                                <div>Faculty: {{ $sched->faculty->name }}</div>
                                <div>Batch: {{ $sched->batch ?? 'N/A' }}</div>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="details text-zinc-700 italic">No classes running</div>
                @endif
            </div>
        @empty
            <div class="p-8 text-center text-zinc-600">No rooms configured for this center.</div>
        @endforelse
    </div>
    <div class="h-32"></div>
</div>
