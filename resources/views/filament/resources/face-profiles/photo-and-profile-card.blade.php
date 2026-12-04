@php
    $record = $getRecord();
    $student = $record->student;
    $allocation = $student?->activeAllocation;
    $room = $allocation?->bed?->room;
    $floor = $room?->floor;
    $building = $floor?->building;
    $photoUrl = $record->photo_url;
@endphp

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; width: 100%; align-items: start;">
    {{-- Left: Enrolled Face Photo Card --}}
    <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; display: flex; flex-direction: column; align-items: center; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div style="position: relative; width: 220px; height: 260px; border-radius: 0.75rem; overflow: hidden; background: #030712; border: 3px solid {{ $record->status === 'active' ? '#10b981' : '#9ca3af' }}; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
            @if($photoUrl)
                <img
                    src="{{ $photoUrl }}"
                    alt="Student Face Reference (v{{ $record->version }})"
                    style="width: 100%; height: 100%; object-fit: cover; display: block;"
                />
                <div style="position: absolute; bottom: 0; left: 0; right: 0; background: linear-gradient(to top, rgba(0,0,0,0.85) 0%, transparent 100%); padding: 0.75rem 0.5rem 0.5rem; text-align: center;">
                    <span style="color: #ffffff; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.025em; display: block;">
                        Frontal Neutral Pose (v{{ $record->version }})
                    </span>
                    <span style="color: #a7f3d0; font-size: 0.65rem; font-weight: 600;">
                        OpenCV SFace 128-D Reference
                    </span>
                </div>
            @else
                <div style="width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #9ca3af; padding: 1rem;">
                    <svg fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" style="width: 3.5rem; height: 3.5rem; margin-bottom: 0.5rem;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                    </svg>
                    <span style="font-size: 0.8rem; font-weight: 600;">No Photo Stored</span>
                    <span style="font-size: 0.7rem; color: #6b7280; margin-top: 0.25rem;">Captured as 128-D vector only</span>
                </div>
            @endif
        </div>

        <div style="margin-top: 0.85rem; display: flex; flex-wrap: wrap; gap: 0.4rem; justify-content: center;">
            <span style="background: {{ $record->status === 'active' ? '#d1fae5' : '#f3f4f6' }}; color: {{ $record->status === 'active' ? '#065f46' : '#4b5563' }}; font-weight: 700; font-size: 0.7rem; padding: 0.2rem 0.6rem; border-radius: 9999px; text-transform: uppercase;">
                {{ $record->status }}
            </span>
            <span style="background: #e0f2fe; color: #0369a1; font-weight: 600; font-size: 0.7rem; padding: 0.2rem 0.6rem; border-radius: 9999px;">
                AES-256-GCM
            </span>
            <span style="background: #fef3c7; color: #92400e; font-weight: 600; font-size: 0.7rem; padding: 0.2rem 0.6rem; border-radius: 9999px;">
                Version {{ $record->version }}
            </span>
        </div>

        @if($photoUrl)
            <a
                href="{{ $photoUrl }}"
                target="_blank"
                style="margin-top: 0.6rem; font-size: 0.75rem; color: #2563eb; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 0.25rem;"
            >
                Open High-Res Photo &nearr;
            </a>
        @endif
    </div>

    {{-- Right: Student & Residence Detailed Card --}}
    <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f3f4f6;">
            <div>
                <h3 style="margin: 0; font-size: 1.25rem; font-weight: 800; color: #111827;">
                    {{ $student?->user?->name ?? 'Student' }}
                </h3>
                <span style="font-size: 0.8rem; color: #6b7280;">
                    Roll No: <strong style="color: #111827;">{{ $student?->roll_no }}</strong> &bull; Batch: {{ $student?->batch ?? 'N/A' }}
                </span>
            </div>

            <div>
                @php
                    $mvState = $student?->current_movement_status;
                @endphp
                <span style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 700; font-size: 0.75rem; padding: 0.3rem 0.75rem; border-radius: 9999px;
                    {{ $mvState === 'INSIDE' ? 'background: #dcfce7; color: #166534;' : ($mvState === 'OUTSIDE' ? 'background: #fef3c7; color: #92400e;' : 'background: #f3f4f6; color: #374151;') }}">
                    <span style="width: 0.5rem; height: 0.5rem; border-radius: 9999px; background: {{ $mvState === 'INSIDE' ? '#22c55e' : '#f59e0b' }};"></span>
                    Currently {{ $mvState ?? 'UNKNOWN' }} Hostel
                </span>
            </div>
        </div>

        {{-- Residential & Contact Details Grid --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem; font-size: 0.8rem;">
            <div style="background: #f9fafb; border: 1px solid #f3f4f6; border-radius: 0.5rem; padding: 0.6rem 0.75rem;">
                <span style="color: #6b7280; font-size: 0.7rem; display: block;">Hostel Building:</span>
                <strong style="color: #111827;">{{ $building?->name ?? 'Main Building' }}</strong>
            </div>

            <div style="background: #f9fafb; border: 1px solid #f3f4f6; border-radius: 0.5rem; padding: 0.6rem 0.75rem;">
                <span style="color: #6b7280; font-size: 0.7rem; display: block;">Room &amp; Floor:</span>
                <strong style="color: #111827;">Room {{ $room?->room_number ?? '11' }} (Floor {{ $floor?->floor_number ?? '1' }})</strong>
            </div>

            <div style="background: #f9fafb; border: 1px solid #f3f4f6; border-radius: 0.5rem; padding: 0.6rem 0.75rem;">
                <span style="color: #6b7280; font-size: 0.7rem; display: block;">Email:</span>
                <strong style="color: #111827;">{{ $student?->user?->email ?? 'N/A' }}</strong>
            </div>

            <div style="background: #f9fafb; border: 1px solid #f3f4f6; border-radius: 0.5rem; padding: 0.6rem 0.75rem;">
                <span style="color: #6b7280; font-size: 0.7rem; display: block;">Age &amp; Minor Status:</span>
                <strong style="color: {{ $student?->is_minor ? '#d97706' : '#059669' }};">
                    {{ $student?->is_minor ? 'Minor (<18)' : 'Adult (18+)' }}
                </strong>
            </div>

            <div style="background: #f9fafb; border: 1px solid #f3f4f6; border-radius: 0.5rem; padding: 0.6rem 0.75rem;">
                <span style="color: #6b7280; font-size: 0.7rem; display: block;">DPDP Biometric Consent:</span>
                <strong style="color: {{ $student?->biometric_consent_status === 'GRANTED' ? '#059669' : '#d97706' }};">
                    {{ $student?->biometric_consent_status ?? 'PENDING' }}
                </strong>
            </div>

            <div style="background: #f9fafb; border: 1px solid #f3f4f6; border-radius: 0.5rem; padding: 0.6rem 0.75rem;">
                <span style="color: #6b7280; font-size: 0.7rem; display: block;">Twin PIN Guard:</span>
                <strong style="color: {{ $record->twin_disambiguation_required ? '#d97706' : '#6b7280' }};">
                    {{ $record->twin_disambiguation_required ? 'Enabled (PIN + Face)' : 'Standard (Face Only)' }}
                </strong>
            </div>
        </div>

        {{-- Governance Quick Bar --}}
        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 0.5rem; padding: 0.75rem 1rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
            <div>
                <span style="font-size: 0.75rem; color: #166534; font-weight: 700; display: block;">
                    Approved by Warden: {{ $record->approvedByWarden?->name ?? 'System Admin' }}
                </span>
                <span style="font-size: 0.7rem; color: #15803d;">
                    Approval Date: {{ $record->approved_at?->format('d M Y, h:i A') ?? $record->created_at?->format('d M Y, h:i A') }}
                </span>
            </div>

            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <a
                    href="{{ parse_url(\App\Filament\Pages\FaceEnrollmentStation::getUrl(['student_id' => $record->student_id]), PHP_URL_PATH) }}?student_id={{ $record->student_id }}"
                    style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.75rem; font-weight: 600; color: #ffffff; background: #d97706; border-radius: 0.375rem; padding: 0.35rem 0.75rem; text-decoration: none;"
                >
                    Update / Re-Enroll
                </a>
            </div>
        </div>
    </div>
</div>
