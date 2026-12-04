@php
    $record = $getRecord();
    $allProfiles = \App\Models\FaceProfile::where('student_id', $record->student_id)
        ->orderBy('version', 'desc')
        ->get();
@endphp

<div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1rem; width: 100%;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.75rem;">
        <div>
            <span style="font-size: 0.8rem; font-weight: 700; color: #111827;">All Biometric Profile Versions for this Student:</span>
            <span style="font-size: 0.75rem; color: #6b7280; display: block;">Click on any version to view its respective data, audit stamps, and 5 stored pose vectors.</span>
        </div>
        <span style="font-size: 0.75rem; background: #e0e7ff; color: #3730a3; font-weight: 600; padding: 0.15rem 0.5rem; border-radius: 9999px;">
            {{ $allProfiles->count() }} Total Versions
        </span>
    </div>

    <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
        @foreach($allProfiles as $p)
            @php
                $isCurrent = $p->id === $record->id;
                $isActive = $p->status === 'active';
            @endphp
            <a
                href="{{ parse_url(route('filament.admin.resources.face-profiles.view', ['record' => $p->id]), PHP_URL_PATH) }}"
                style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.45rem 0.85rem; border-radius: 0.5rem; text-decoration: none; font-size: 0.8rem; font-weight: 600; transition: all 0.15s ease-in-out;
                {{ $isCurrent 
                    ? 'border: 2px solid #10b981; background: #ecfdf5; color: #065f46; box-shadow: 0 1px 3px rgba(16, 185, 129, 0.2);' 
                    : 'border: 1px solid #d1d5db; background: #ffffff; color: #374151;' }}"
            >
                <span>Version {{ $p->version }}</span>
                <span
                    style="font-size: 0.65rem; padding: 0.1rem 0.4rem; border-radius: 9999px; text-transform: uppercase;
                    {{ $isActive ? 'background: #d1fae5; color: #065f46;' : 'background: #f3f4f6; color: #6b7280;' }}"
                >
                    {{ $p->status }}
                </span>
                @if($isCurrent)
                    <span style="font-size: 0.7rem; color: #059669;">● Viewing</span>
                @endif
            </a>
        @endforeach
    </div>
</div>
