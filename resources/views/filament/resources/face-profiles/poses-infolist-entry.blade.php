@php
    $record = $getRecord();
    $poseMeta = [
        'FRONTAL' => [
            'title' => '1. Frontal Neutral',
            'desc' => 'Straight ahead (0° yaw, 0° pitch)',
            'slot' => 'Primary Reference',
        ],
        'LEFT_15' => [
            'title' => '2. Slight Left (-15°)',
            'desc' => 'Turned left ~15° for angle invariance',
            'slot' => 'Yaw Tolerance',
        ],
        'RIGHT_15' => [
            'title' => '3. Slight Right (+15°)',
            'desc' => 'Turned right ~15° for angle invariance',
            'slot' => 'Yaw Tolerance',
        ],
        'PITCH_10' => [
            'title' => '4. Chin Up/Down (±10°)',
            'desc' => 'Elevated / tilted pitch for height variance',
            'slot' => 'Pitch Tolerance',
        ],
        'VARIANT_GLASSES' => [
            'title' => '5. Variant / Glasses',
            'desc' => 'Natural variant with everyday eyewear',
            'slot' => 'Accessory Robustness',
        ],
    ];
@endphp

<div style="display: flex; flex-direction: column; gap: 1.5rem; width: 100%;">
    {{-- Header Banner --}}
    <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 0.85rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
        <div>
            <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: #111827;">
                Captured 5-Angle Face Photos &amp; Biometric Vectors (Version {{ $record->version }})
            </h4>
            <span style="font-size: 0.75rem; color: #6b7280;">
                All 5 guided angles captured via UVC/WebRTC webcam and extracted as 128-D OpenCV SFace vectors.
            </span>
        </div>
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <span style="background: #dcfce7; color: #15803d; font-size: 0.75rem; font-weight: 700; padding: 0.2rem 0.6rem; border-radius: 9999px;">
                {{ $record->embeddings->count() }} Poses Stored
            </span>
            <span style="background: #e0f2fe; color: #0369a1; font-size: 0.75rem; font-weight: 700; padding: 0.2rem 0.6rem; border-radius: 9999px;">
                AES-256-GCM Envelope
            </span>
        </div>
    </div>

    {{-- 5 Poses Visual Photo Cards Grid --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
        @foreach($poseMeta as $pkey => $meta)
            @php
                $emb = $record->embeddings->firstWhere('pose_type', $pkey);
                $isEnrolled = (bool) $emb;
                $quality = $emb ? (float) ($emb->quality_score ?? 0.9) : 0;
                $qualityPct = round($quality * 100);
                $photoUrl = $record->getPosePhotoUrl($pkey);
            @endphp
            <div style="background: #ffffff; border: 1px solid {{ $isEnrolled ? '#a7f3d0' : '#e5e7eb' }}; border-radius: 0.75rem; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 0 2px 4px rgba(0,0,0,0.04); transition: transform 0.15s ease-in-out;">
                {{-- Captured Photo Frame --}}
                <div style="position: relative; width: 100%; height: 160px; background: #030712; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                    @if($photoUrl)
                        <img
                            src="{{ $photoUrl }}"
                            alt="{{ $meta['title'] }}"
                            style="width: 100%; height: 100%; object-fit: cover; display: block;"
                        />
                        <div style="position: absolute; top: 0.5rem; right: 0.5rem;">
                            <span style="background: rgba(16, 185, 129, 0.9); color: #ffffff; font-size: 0.65rem; font-weight: 700; padding: 0.15rem 0.45rem; border-radius: 9999px; backdrop-filter: blur(4px);">
                                {{ $qualityPct }}% Quality
                            </span>
                        </div>
                        <div style="position: absolute; bottom: 0; left: 0; right: 0; background: linear-gradient(to top, rgba(0,0,0,0.85) 0%, transparent 100%); padding: 0.6rem 0.6rem 0.35rem; display: flex; justify-content: space-between; align-items: flex-end;">
                            <span style="color: #ffffff; font-size: 0.7rem; font-weight: 700;">
                                {{ $meta['slot'] }}
                            </span>
                            <a
                                href="{{ $photoUrl }}"
                                target="_blank"
                                style="color: #67e8f9; font-size: 0.65rem; text-decoration: none; font-weight: 600;"
                            >
                                Full Frame &nearr;
                            </a>
                        </div>
                    @else
                        <div style="color: #6b7280; text-align: center; padding: 1rem;">
                            <svg fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" style="width: 2.25rem; height: 2.25rem; margin: 0 auto 0.25rem;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z" />
                            </svg>
                            <span style="font-size: 0.75rem; font-weight: 600; display: block;">No Image</span>
                        </div>
                    @endif
                </div>

                {{-- Pose Card Body --}}
                <div style="padding: 0.75rem 0.85rem; display: flex; flex-direction: column; gap: 0.5rem;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 0.8rem; font-weight: 700; color: #111827;">{{ $meta['title'] }}</span>
                            <span style="font-size: 0.65rem; font-weight: 700; padding: 0.1rem 0.4rem; border-radius: 9999px; {{ $isEnrolled ? 'background: #d1fae5; color: #065f46;' : 'background: #f3f4f6; color: #9ca3af;' }}">
                                {{ $isEnrolled ? 'ENROLLED' : 'PENDING' }}
                            </span>
                        </div>
                        <span style="font-size: 0.65rem; color: #6b7280; display: block; line-height: 1.3; margin-top: 0.2rem;">
                            {{ $meta['desc'] }}
                        </span>
                    </div>

                    <div style="padding-top: 0.4rem; border-top: 1px dashed #f3f4f6; display: grid; grid-template-columns: 1fr 1fr; gap: 0.25rem; font-size: 0.7rem;">
                        <div>
                            <span style="color: #6b7280; font-size: 0.65rem; display: block;">Sharpness:</span>
                            <strong style="color: #111827;">{{ $emb ? number_format((float) ($emb->blur_laplacian ?? 0), 1) : '-' }}</strong>
                        </div>
                        <div>
                            <span style="color: #6b7280; font-size: 0.65rem; display: block;">Head Pose:</span>
                            <strong style="color: #111827;">
                                @if($emb)
                                    Y: {{ $emb->yaw_deg > 0 ? '+' : '' }}{{ round($emb->yaw_deg, 1) }}°
                                @else
                                    -
                                @endif
                            </strong>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Comprehensive 5-Angle Vector Embeddings Table with Image Column --}}
    <div style="border: 1px solid #e5e7eb; border-radius: 0.75rem; overflow: hidden; background: #ffffff; width: 100%; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
        <div style="background: #f9fafb; padding: 0.75rem 1rem; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span style="font-size: 0.85rem; font-weight: 700; color: #111827;">
                    Enrolled 5-Angle Facial Vectors (Version {{ $record->version }})
                </span>
                <span style="background: #dcfce7; color: #15803d; font-size: 0.7rem; font-weight: 600; padding: 0.1rem 0.45rem; border-radius: 9999px;">
                    {{ $record->embeddings->count() }} Poses Stored
                </span>
            </div>
            <span style="font-size: 0.75rem; color: #6b7280;">128-D OpenCV SFace Vectors &bull; AES-256-GCM Envelope</span>
        </div>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.75rem; text-align: left;">
                <thead>
                    <tr style="background: #f3f4f6; color: #4b5563; border-bottom: 1px solid #e5e7eb;">
                        <th style="padding: 0.6rem 1rem; font-weight: 600; width: 60px;">Image</th>
                        <th style="padding: 0.6rem 1rem; font-weight: 600;">Pose Type &amp; Angle</th>
                        <th style="padding: 0.6rem 1rem; font-weight: 600;">Quality Score</th>
                        <th style="padding: 0.6rem 1rem; font-weight: 600;">Laplacian Sharpness</th>
                        <th style="padding: 0.6rem 1rem; font-weight: 600;">Head Pose Angles</th>
                        <th style="padding: 0.6rem 1rem; font-weight: 600;">KMS Key &amp; Envelope</th>
                        <th style="padding: 0.6rem 1rem; font-weight: 600;">Vector UUID</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($poseMeta as $pkey => $meta)
                        @php
                            $emb = $record->embeddings->firstWhere('pose_type', $pkey);
                            $quality = $emb ? (float) ($emb->quality_score ?? 0.9) : 0;
                            $qualityPct = round($quality * 100);
                            $photoUrl = $record->getPosePhotoUrl($pkey);
                        @endphp
                        <tr style="border-bottom: 1px solid #f3f4f6;">
                            {{-- Image Column --}}
                            <td style="padding: 0.5rem 1rem;">
                                @if($photoUrl)
                                    <a href="{{ $photoUrl }}" target="_blank">
                                        <img
                                            src="{{ $photoUrl }}"
                                            alt="{{ $meta['title'] }}"
                                            style="width: 44px; height: 44px; object-fit: cover; border-radius: 0.375rem; border: 1px solid #d1d5db; display: block;"
                                        />
                                    </a>
                                @else
                                    <div style="width: 44px; height: 44px; border-radius: 0.375rem; background: #f3f4f6; display: flex; align-items: center; justify-content: center; color: #9ca3af; font-size: 0.65rem;">
                                        N/A
                                    </div>
                                @endif
                            </td>
                            <td style="padding: 0.65rem 1rem; font-weight: 600; color: #111827;">
                                <div>{{ $meta['title'] }}</div>
                                <span style="font-size: 0.65rem; color: #6b7280; font-weight: 400;">{{ $meta['desc'] }}</span>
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
</div>
