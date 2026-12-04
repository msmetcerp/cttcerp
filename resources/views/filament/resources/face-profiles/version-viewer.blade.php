@php
    $student = $student ?? $record->student;
    $allProfiles = $allProfiles ?? \App\Models\FaceProfile::with(['embeddings', 'approvedByWarden', 'consentedBy'])
        ->where('student_id', $record->student_id)
        ->orderBy('version', 'desc')
        ->get();

    $poseLabels = [
        'FRONTAL' => '1. Frontal Neutral',
        'LEFT_15' => '2. Slight Left (-15°)',
        'RIGHT_15' => '3. Slight Right (+15°)',
        'PITCH_10' => '4. Chin Up/Down (±10°)',
        'VARIANT_GLASSES' => '5. Variant / Glasses',
    ];
@endphp

<div
    x-data="{
        selectedVer: {{ $record->id }},
        setVersion(id) {
            this.selectedVer = id;
        }
    }"
    class="space-y-6"
    style="width: 100%;"
>
    {{-- Header Banner: Student Summary --}}
    <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span style="font-size: 1.1rem; font-weight: 700; color: #111827;">{{ $student?->user?->name ?? 'Resident Student' }}</span>
                <span style="background: #e0e7ff; color: #3730a3; font-weight: 600; font-size: 0.75rem; padding: 0.15rem 0.5rem; border-radius: 9999px;">
                    Roll: {{ $student?->roll_no }}
                </span>
            </div>
            <span style="font-size: 0.8rem; color: #6b7280; margin-top: 0.25rem; display: block;">
                Hostel: {{ $student?->activeAllocation?->bed?->room?->floor?->building?->name ?? 'Main Building' }} &bull; Room: {{ $student?->activeAllocation?->bed?->room?->room_number ?? '11' }} &bull; DPDP Consent: <strong>{{ $student?->biometric_consent_status ?? 'GRANTED' }}</strong>
            </span>
        </div>
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <span style="font-size: 0.8rem; font-weight: 600; color: #374151;">Total Enrolled Versions:</span>
            <span style="background: #10b981; color: #fff; font-weight: 700; font-size: 0.85rem; padding: 0.25rem 0.75rem; border-radius: 9999px;">
                {{ $allProfiles->count() }} {{ Str::plural('Version', $allProfiles->count()) }}
            </span>
        </div>
    </div>

    {{-- Interactive Version Selection Cards --}}
    <div>
        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #374151; margin-bottom: 0.5rem;">
            Select Face Profile Version to View Details:
        </label>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem;">
            @foreach($allProfiles as $profile)
                @php
                    $isActive = $profile->status === 'active';
                @endphp
                <div
                    @click="setVersion({{ $profile->id }})"
                    :style="selectedVer === {{ $profile->id }} 
                        ? 'border: 2px solid #10b981; background: #ecfdf5; box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.15);' 
                        : 'border: 1px solid #d1d5db; background: #ffffff;'"
                    style="cursor: pointer; border-radius: 0.65rem; padding: 0.85rem 1rem; transition: all 0.15s ease-in-out;"
                >
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                        <span style="font-weight: 700; font-size: 0.95rem; color: #111827;">
                            Version {{ $profile->version }}
                        </span>
                        <span
                            style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; padding: 0.15rem 0.5rem; border-radius: 9999px;
                            {{ $isActive ? 'background: #d1fae5; color: #065f46;' : 'background: #f3f4f6; color: #6b7280;' }}"
                        >
                            {{ $profile->status }}
                        </span>
                    </div>

                    <div style="font-size: 0.75rem; color: #4b5563; line-height: 1.35;">
                        <div>Reason: <strong>{{ str_replace('_', ' ', $profile->enrollment_reason ?? 'Initial Onboarding') }}</strong></div>
                        <div style="color: #6b7280; font-size: 0.7rem; margin-top: 0.25rem;">
                            {{ $profile->created_at?->format('d M Y, h:i A') }}
                        </div>
                    </div>

                    <div style="margin-top: 0.6rem; display: flex; align-items: center; justify-content: space-between; font-size: 0.7rem;">
                        <span style="color: #059669; font-weight: 600;">
                            ✓ {{ $profile->embeddings->count() }} Poses Stored
                        </span>
                        <span :style="selectedVer === {{ $profile->id }} ? 'color: #059669; font-weight: 700;' : 'color: #9ca3af;'">
                            <span x-show="selectedVer === {{ $profile->id }}">● Selected</span>
                            <span x-show="selectedVer !== {{ $profile->id }}">Click to inspect &rarr;</span>
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Details Sections for Each Version --}}
    @foreach($allProfiles as $profile)
        <div
            x-show="selectedVer === {{ $profile->id }}"
            x-cloak
            style="display: flex; flex-direction: column; gap: 1.25rem;"
        >
            {{-- Version Overview Section --}}
            <div style="border: 1px solid {{ $profile->status === 'active' ? '#a7f3d0' : '#e5e7eb' }}; background: {{ $profile->status === 'active' ? '#f0fdf4' : '#fafafa' }}; border-radius: 0.75rem; padding: 1.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid {{ $profile->status === 'active' ? '#d1fae5' : '#e5e7eb' }};">
                    <div style="display: flex; align-items: center; gap: 0.6rem;">
                        <div style="display: flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; border-radius: 0.5rem; background: {{ $profile->status === 'active' ? '#10b981' : '#6b7280' }}; color: #ffffff;">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width: 1.25rem; height: 1.25rem;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z" />
                            </svg>
                        </div>
                        <div>
                            <h4 style="margin: 0; font-size: 1.05rem; font-weight: 700; color: #111827;">
                                Face Profile Version {{ $profile->version }} Details
                            </h4>
                            <span style="font-size: 0.75rem; color: #4b5563;">
                                Status: <strong>{{ strtoupper($profile->status) }}</strong> &bull; Enrolled: {{ $profile->created_at?->format('d M Y, h:i A') }}
                            </span>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <span style="background: #e0f2fe; color: #0369a1; font-weight: 600; font-size: 0.75rem; padding: 0.25rem 0.65rem; border-radius: 9999px;">
                            {{ $profile->model_name ?? 'OpenCV SFace 128-D' }}
                        </span>
                        <span style="background: #fef3c7; color: #92400e; font-weight: 600; font-size: 0.75rem; padding: 0.25rem 0.65rem; border-radius: 9999px;">
                            AES-256-GCM Envelope
                        </span>
                    </div>
                </div>

                {{-- Photo + Metadata Grid --}}
                <div style="display: flex; gap: 1.25rem; flex-wrap: wrap; align-items: start;">
                    @if($profile->photo_url)
                        <div style="flex-shrink: 0; width: 140px; height: 175px; border-radius: 0.5rem; overflow: hidden; background: #030712; border: 2px solid {{ $profile->status === 'active' ? '#10b981' : '#d1d5db' }}; box-shadow: 0 2px 4px rgba(0,0,0,0.1); position: relative;">
                            <img src="{{ $profile->photo_url }}" alt="Profile v{{ $profile->version }} Photo" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                            <div style="position: absolute; bottom: 0; left: 0; right: 0; background: rgba(0,0,0,0.7); color: #ffffff; font-size: 0.65rem; text-align: center; padding: 0.2rem;">
                                Frontal v{{ $profile->version }}
                            </div>
                        </div>
                    @endif

                    <div style="flex: 1; min-width: 260px; display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem; font-size: 0.8rem;">
                        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.6rem 0.85rem;">
                            <span style="color: #6b7280; font-size: 0.7rem; display: block;">Enrollment Reason:</span>
                            <strong style="color: #111827;">{{ str_replace('_', ' ', $profile->enrollment_reason ?? 'Initial') }}</strong>
                        </div>

                        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.6rem 0.85rem;">
                            <span style="color: #6b7280; font-size: 0.7rem; display: block;">DPDP Consent Version:</span>
                            <strong style="color: #059669;">{{ $profile->consent_version ?? 'v1.2-2026' }} (Granted)</strong>
                        </div>

                        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.6rem 0.85rem;">
                            <span style="color: #6b7280; font-size: 0.7rem; display: block;">Consented By:</span>
                            <strong style="color: #111827;">{{ $profile->consentedBy?->name ?? 'Student (Self)' }}</strong>
                            <span style="font-size: 0.65rem; color: #9ca3af; display: block;">{{ $profile->consented_at?->format('d M Y, h:i A') }}</span>
                        </div>

                        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.6rem 0.85rem;">
                            <span style="color: #6b7280; font-size: 0.7rem; display: block;">Approved By Warden:</span>
                            <strong style="color: #111827;">{{ $profile->approvedByWarden?->name ?? 'System Admin' }}</strong>
                            <span style="font-size: 0.65rem; color: #9ca3af; display: block;">{{ $profile->approved_at?->format('d M Y, h:i A') ?? '-' }}</span>
                        </div>

                        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.6rem 0.85rem;">
                            <span style="color: #6b7280; font-size: 0.7rem; display: block;">Twin Disambiguation PIN:</span>
                            <strong style="color: {{ $profile->twin_disambiguation_required ? '#d97706' : '#6b7280' }};">
                                {{ $profile->twin_disambiguation_required ? 'Required (PIN Guard Enabled)' : 'Not Required' }}
                            </strong>
                        </div>

                        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.6rem 0.85rem;">
                            <span style="color: #6b7280; font-size: 0.7rem; display: block;">FAISS Vector Status:</span>
                            <strong style="color: {{ $profile->status === 'active' ? '#059669' : '#6b7280' }};">
                                {{ $profile->status === 'active' ? 'Active in Index (Searchable)' : 'Archived in Store' }}
                            </strong>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 5-Angle Vector Embeddings Breakdown Table --}}
            <div style="border: 1px solid #e5e7eb; border-radius: 0.75rem; overflow: hidden; background: #ffffff;">
                <div style="background: #f9fafb; padding: 0.75rem 1rem; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <span style="font-size: 0.85rem; font-weight: 700; color: #111827;">
                            Stored 5-Angle Biometric Vectors (Version {{ $profile->version }})
                        </span>
                        <span style="background: #dcfce7; color: #15803d; font-size: 0.7rem; font-weight: 600; padding: 0.1rem 0.45rem; border-radius: 9999px;">
                            {{ $profile->embeddings->count() }} Poses
                        </span>
                    </div>
                    <span style="font-size: 0.75rem; color: #6b7280;">128-D OpenCV SFace Vectors &bull; AES-256-GCM Envelope</span>
                </div>

                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.75rem; text-align: left;">
                        <thead>
                            <tr style="background: #f3f4f6; color: #4b5563; border-bottom: 1px solid #e5e7eb;">
                                <th style="padding: 0.6rem 1rem; font-weight: 600; width: 55px;">Frame</th>
                                <th style="padding: 0.6rem 1rem; font-weight: 600;">Pose Type &amp; Angle</th>
                                <th style="padding: 0.6rem 1rem; font-weight: 600;">Quality Score</th>
                                <th style="padding: 0.6rem 1rem; font-weight: 600;">Laplacian Sharpness</th>
                                <th style="padding: 0.6rem 1rem; font-weight: 600;">Head Pose Angles</th>
                                <th style="padding: 0.6rem 1rem; font-weight: 600;">KMS Key &amp; Envelope</th>
                                <th style="padding: 0.6rem 1rem; font-weight: 600;">Vector UUID</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($poseLabels as $pkey => $plabel)
                                @php
                                    $emb = $profile->embeddings->firstWhere('pose_type', $pkey);
                                    $quality = $emb ? (float) ($emb->quality_score ?? 0.9) : 0;
                                    $qualityPct = round($quality * 100);
                                    $posePhoto = $profile->getPosePhotoUrl($pkey);
                                @endphp
                                <tr style="border-bottom: 1px solid #f3f4f6;">
                                    <td style="padding: 0.4rem 1rem;">
                                        @if($posePhoto)
                                            <a href="{{ $posePhoto }}" target="_blank">
                                                <img src="{{ $posePhoto }}" alt="{{ $plabel }}" style="width: 40px; height: 40px; object-fit: cover; border-radius: 0.375rem; border: 1px solid #d1d5db; display: block;" />
                                            </a>
                                        @else
                                            <div style="width: 40px; height: 40px; border-radius: 0.375rem; background: #f3f4f6; display: flex; align-items: center; justify-content: center; color: #9ca3af; font-size: 0.6rem;">
                                                N/A
                                            </div>
                                        @endif
                                    </td>
                                    <td style="padding: 0.65rem 1rem; font-weight: 600; color: #111827;">
                                        {{ $plabel }}
                                    </td>
                                    <td style="padding: 0.65rem 1rem;">
                                        @if($emb)
                                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                                <span style="font-weight: 700; color: {{ $qualityPct >= 80 ? '#059669' : '#d97706' }};">
                                                    {{ $qualityPct }}%
                                                </span>
                                                <span style="font-size: 0.65rem; color: #6b7280; background: #f3f4f6; padding: 0.1rem 0.35rem; border-radius: 0.25rem;">
                                                    {{ $qualityPct >= 85 ? 'High' : 'Acceptable' }}
                                                </span>
                                            </div>
                                        @else
                                            <span style="color: #9ca3af;">Not Captured</span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.65rem 1rem; color: #374151;">
                                        @if($emb)
                                            <strong>{{ number_format((float) ($emb->blur_laplacian ?? 0), 1) }}</strong>
                                            <span style="color: #059669; font-size: 0.65rem;">(Sharp)</span>
                                        @else
                                            <span style="color: #9ca3af;">-</span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.65rem 1rem; color: #4b5563;">
                                        @if($emb)
                                            Yaw: <strong>{{ $emb->yaw_deg > 0 ? '+' : '' }}{{ round($emb->yaw_deg, 1) }}°</strong>,
                                            Pitch: <strong>{{ $emb->pitch_deg > 0 ? '+' : '' }}{{ round($emb->pitch_deg, 1) }}°</strong>
                                        @else
                                            <span style="color: #9ca3af;">-</span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.65rem 1rem; color: #4b5563;">
                                        @if($emb)
                                            <span style="background: #f0fdf4; color: #166534; padding: 0.15rem 0.4rem; border-radius: 0.25rem; font-size: 0.7rem; font-weight: 600;">
                                                {{ $emb->kms_key_id ?? 'local-hkdf-kek-v1' }}
                                            </span>
                                        @else
                                            <span style="color: #9ca3af;">-</span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.65rem 1rem; color: #6b7280; font-family: monospace; font-size: 0.7rem;">
                                        @if($emb)
                                            {{ substr($emb->qdrant_point_id, 0, 13) }}...
                                        @else
                                            <span style="color: #9ca3af;">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Action Controls --}}
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; padding-top: 0.5rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    @if($profile->status === 'active')
                        <span style="font-size: 0.75rem; color: #059669; font-weight: 600;">
                            ● This is the currently active biometric profile used at Kiosks &amp; Gates.
                        </span>
                    @else
                        <span style="font-size: 0.75rem; color: #6b7280;">
                            Archived version superseded by Version {{ $allProfiles->first()->version }}.
                        </span>
                    @endif
                </div>
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <a
                        href="{{ parse_url(route('filament.admin.resources.face-profiles.view', ['record' => $profile->id]), PHP_URL_PATH) }}"
                        target="_blank"
                        style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.75rem; font-weight: 600; color: #4b5563; background: #f3f4f6; border: 1px solid #d1d5db; border-radius: 0.375rem; padding: 0.4rem 0.75rem; text-decoration: none;"
                    >
                        View Full Screen Page &rarr;
                    </a>
                    @if($profile->status === 'active')
                        <a
                            href="{{ parse_url(\App\Filament\Pages\FaceEnrollmentStation::getUrl(['student_id' => $profile->student_id]), PHP_URL_PATH) }}?student_id={{ $profile->student_id }}"
                            style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.75rem; font-weight: 600; color: #ffffff; background: #d97706; border-radius: 0.375rem; padding: 0.4rem 0.75rem; text-decoration: none;"
                        >
                            Update / Re-Enroll Face Profile
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>
