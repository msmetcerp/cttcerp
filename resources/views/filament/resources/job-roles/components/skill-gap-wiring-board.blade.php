@php
    $jobRoleId = (int) request()->route('record');
@endphp

@if($jobRoleId)
    @livewire('skill-gap-wiring-board', ['jobRoleId' => $jobRoleId], key('skill-gap-wiring-' . $jobRoleId))
@endif
