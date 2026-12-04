<x-filament-panels::page>
    <style>
        .enroll-desk-root { width: 100%; font-family: inherit; }
        .enroll-desk-root * { box-sizing: border-box; }
        .enroll-split-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
            width: 100%;
        }
        @media (min-width: 1024px) {
            .enroll-split-grid {
                grid-template-columns: 1.05fr 1.15fr;
            }
        }
        .cam-viewport-enroll {
            position: relative;
            width: 100%;
            aspect-ratio: 4 / 3;
            background: #030712;
            border-radius: 0.75rem;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #1f2937;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
        }
        .cam-viewport-enroll video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        /* Biometric HUD Reticles */
        .hud-corner {
            position: absolute;
            width: 24px;
            height: 24px;
            border-color: #d97706;
            pointer-events: none;
            z-index: 10;
        }
        .hud-tl { top: 14px; left: 14px; border-top: 3px solid; border-left: 3px solid; }
        .hud-tr { top: 14px; right: 14px; border-top: 3px solid; border-right: 3px solid; }
        .hud-bl { bottom: 14px; left: 14px; border-bottom: 3px solid; border-left: 3px solid; }
        .hud-br { bottom: 14px; right: 14px; border-bottom: 3px solid; border-right: 3px solid; }
        .hud-oval-enroll {
            position: absolute;
            width: 170px;
            height: 230px;
            border-radius: 50%;
            border: 2px dashed rgba(217, 119, 6, 0.85);
            pointer-events: none;
            z-index: 10;
            box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.28);
            transition: all 0.2s ease;
        }
        .pulse-scanner-amber {
            animation: scanPulseAmber 2.5s infinite ease-in-out;
        }
        @keyframes scanPulseAmber {
            0% { transform: scale(0.98); opacity: 0.75; border-color: rgba(217, 119, 6, 0.7); }
            50% { transform: scale(1.02); opacity: 1; border-color: rgba(245, 158, 11, 1); }
            100% { transform: scale(0.98); opacity: 0.75; border-color: rgba(217, 119, 6, 0.7); }
        }
    </style>

    <div
        x-data="faceEnrollmentDeskComponent()"
        x-init="initStation()"
        class="enroll-desk-root space-y-6"
    >
        {{-- Status Notification Banner --}}
        @if($statusMessage)
            @if($statusLevel === 'success')
                <div style="background: #ecfdf5; border: 1.5px solid #10b981; border-radius: 0.85rem; padding: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span style="display: flex; align-items: center; justify-content: center; width: 1.75rem; height: 1.75rem; border-radius: 9999px; background: #10b981; color: #ffffff; font-weight: 800;">✓</span>
                            <span style="font-size: 1.1rem; font-weight: 800; color: #065f46;">Face Enrollment Completed &amp; Profile Activated</span>
                        </div>
                        <p style="font-size: 0.9rem; font-weight: 600; color: #047857; margin-top: 0.35rem; margin-bottom: 0.5rem;">
                            {{ $statusMessage }}
                        </p>
                        <div style="display: flex; flex-wrap: wrap; gap: 0.4rem;">
                            <span style="background: #d1fae5; color: #065f46; font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.55rem; border-radius: 9999px;">5 Angles Verified</span>
                            <span style="background: #d1fae5; color: #065f46; font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.55rem; border-radius: 9999px;">AES-256-GCM Encrypted</span>
                            <span style="background: #d1fae5; color: #065f46; font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.55rem; border-radius: 9999px;">DPDP Act Consent Granted</span>
                            <span style="background: #d1fae5; color: #065f46; font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.55rem; border-radius: 9999px;">SFace 128-D Vector Indexed</span>
                        </div>
                    </div>
                    <a
                        href="{{ route('filament.admin.resources.face-profiles.index') }}"
                        style="display: inline-flex; align-items: center; gap: 0.35rem; background: #059669; color: #ffffff; padding: 0.5rem 1rem; border-radius: 0.5rem; font-size: 0.8rem; font-weight: 700; text-decoration: none;"
                    >
                        View in Face Profiles &rarr;
                    </a>
                </div>
            @elseif($statusLevel === 'danger')
                <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 0.75rem; padding: 1rem 1.25rem; color: #991b1b; font-size: 0.85rem; font-weight: 600;">
                    <strong>Enrollment Blocked:</strong> {{ $statusMessage }}
                </div>
            @elseif($statusLevel === 'warning')
                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 0.75rem; padding: 1rem 1.25rem; color: #92400e; font-size: 0.85rem; font-weight: 600;">
                    <strong>Attention:</strong> {{ $statusMessage }}
                </div>
            @else
                <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 0.75rem; padding: 1rem 1.25rem; color: #1e40af; font-size: 0.85rem; font-weight: 600;">
                    {{ $statusMessage }}
                </div>
            @endif
        @endif

        {{-- Top Executive Control Bar: Student Selector & Identity Dossier --}}
        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.85rem; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); display: flex; flex-direction: column; gap: 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div style="display: flex; align-items: center; gap: 0.6rem;">
                    <span style="display: flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; border-radius: 0.5rem; background: #d97706; color: #ffffff;">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width: 1.35rem; height: 1.35rem;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                        </svg>
                    </span>
                    <div>
                        <h2 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #111827;">
                            Resident Face Enrollment &amp; Verification Desk
                        </h2>
                        <span style="font-size: 0.75rem; color: #6b7280; font-weight: 600;">
                            SCR-05 &bull; 5-Angle Biometric Registration Station &bull; OpenCV YuNet + SFace 128-D
                        </span>
                    </div>
                </div>

                {{-- Reason Dropdown --}}
                <div style="min-width: 220px;">
                    <label style="display: block; font-size: 0.7rem; font-weight: 700; color: #4b5563; margin-bottom: 0.2rem;">Enrollment Reason</label>
                    <select wire:model="enrollmentReason" style="width: 100%; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.45rem 0.75rem; font-size: 0.8rem; background: #f9fafb; font-weight: 600;">
                        <option value="INITIAL">Initial Onboarding</option>
                        <option value="APPEARANCE_CHANGE">Appearance Change (Beard/Glasses/Injury)</option>
                        <option value="QUALITY_DRIFT">Quality Drift Refresh</option>
                        <option value="ANNUAL_RENEWAL">Annual Biometric Renewal</option>
                    </select>
                </div>
            </div>

            {{-- Student Lookup Input --}}
            <div style="display: grid; grid-template-columns: 1fr; gap: 0.75rem;">
                <div>
                    <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #374151; margin-bottom: 0.25rem;">
                        Select Resident Student for Biometric Enrollment
                    </label>
                    <select
                        wire:model="selectedStudentId"
                        onchange="@this.set('selectedStudentId', this.value)"
                        style="width: 100%; border: 1.5px solid #d1d5db; border-radius: 0.5rem; padding: 0.6rem 0.85rem; font-size: 0.9rem; background: #ffffff; font-weight: 600;"
                    >
                        <option value="">-- Choose Resident Student (Roll No / Name) --</option>
                        @foreach($this->students as $student)
                            <option value="{{ $student->id }}">
                                {{ $student->roll_no }} — {{ $student->user?->name }} (Consent: {{ $student->biometric_consent_status }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Resident Quick Dossier Card (if student selected) --}}
            @if($this->selectedStudent)
                @php
                    $st = $this->selectedStudent;
                    $activeProfile = $st->activeFaceProfile;
                @endphp
                <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 0.65rem; padding: 0.85rem 1.25rem; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 1.5rem; font-size: 0.8rem;">
                        <div>
                            <span style="color: #6b7280; font-size: 0.7rem; display: block;">Student Name:</span>
                            <strong style="color: #111827; font-size: 0.95rem;">{{ $st->user?->name }}</strong>
                        </div>
                        <div>
                            <span style="color: #6b7280; font-size: 0.7rem; display: block;">Roll Number:</span>
                            <strong style="color: #111827;">{{ $st->roll_no }}</strong>
                        </div>
                        <div>
                            <span style="color: #6b7280; font-size: 0.7rem; display: block;">Hostel / Room:</span>
                            <strong style="color: #111827;">{{ $st->activeAllocation?->bed?->room?->floor?->building?->name ?? 'Main Building' }} / Room {{ $st->activeAllocation?->bed?->room?->room_number ?? '11' }}</strong>
                        </div>
                        <div>
                            <span style="color: #6b7280; font-size: 0.7rem; display: block;">DPDP Consent:</span>
                            <span style="display: inline-block; padding: 0.15rem 0.5rem; border-radius: 9999px; font-weight: 700; font-size: 0.7rem; {{ $st->biometric_consent_status === 'GRANTED' ? 'background: #dcfce7; color: #166534;' : 'background: #fef3c7; color: #92400e;' }}">
                                {{ $st->biometric_consent_status }}
                            </span>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        @if($activeProfile)
                            <span style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 0.75rem; font-weight: 700; padding: 0.35rem 0.75rem; border-radius: 0.5rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                <span style="width: 0.5rem; height: 0.5rem; border-radius: 9999px; background: #10b981;"></span>
                                Registered Profile (v{{ $activeProfile->version }})
                            </span>
                            @if(! $isUpdatingProfile)
                                <button
                                    type="button"
                                    wire:click="startReEnrollment"
                                    style="border: none; background: #d97706; color: #ffffff; font-size: 0.75rem; font-weight: 700; padding: 0.4rem 0.85rem; border-radius: 0.5rem; cursor: pointer;"
                                >
                                    Re-Enroll New Photos
                                </button>
                            @else
                                <button
                                    type="button"
                                    wire:click="cancelReEnrollment"
                                    style="border: 1px solid #d1d5db; background: #ffffff; color: #4b5563; font-size: 0.75rem; font-weight: 700; padding: 0.4rem 0.75rem; border-radius: 0.5rem; cursor: pointer;"
                                >
                                    Cancel Re-Enrollment
                                </button>
                            @endif
                        @else
                            <span style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; font-size: 0.75rem; font-weight: 700; padding: 0.35rem 0.75rem; border-radius: 0.5rem;">
                                New Student &bull; No Profile Yet
                            </span>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        {{-- MAIN SPLIT DESK ENROLLMENT TERMINAL --}}
        @if($this->selectedStudent && (! $this->selectedStudent->activeFaceProfile || $isUpdatingProfile))
            @php
                $poseDefs = [
                    'FRONTAL' => ['title' => '1. Frontal Neutral', 'slot' => 'Primary Reference', 'target' => 'Yaw: 0°, Pitch: 0°', 'hint' => 'Look straight into the lens with neutral expression'],
                    'LEFT_15' => ['title' => '2. Slight Left (-15°)', 'slot' => 'Yaw Angle Invariance', 'target' => 'Turn head left ~15°', 'hint' => 'Turn head gently left ~15° for angle tolerance'],
                    'RIGHT_15' => ['title' => '3. Slight Right (+15°)', 'slot' => 'Yaw Angle Invariance', 'target' => 'Turn head right ~15°', 'hint' => 'Turn head gently right ~15° for angle tolerance'],
                    'PITCH_10' => ['title' => '4. Chin Up/Down (±10°)', 'slot' => 'Pitch Angle Invariance', 'target' => 'Elevate chin ~10°', 'hint' => 'Tilt chin slightly up ~10° for height variance'],
                    'VARIANT_GLASSES' => ['title' => '5. Variant / Glasses', 'slot' => 'Accessory Robustness', 'target' => 'With everyday glasses ON', 'hint' => 'Wear daily spectacles or secondary natural pose'],
                ];
                $activeDef = $poseDefs[$activeCaptureSlot] ?? $poseDefs['FRONTAL'];
            @endphp

            <div class="enroll-split-grid">
                {{-- ================================================================= --}}
                {{-- LEFT PANE: Where People Will Show The Face (Live Camera Viewport) --}}
                {{-- ================================================================= --}}
                <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.85rem; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); display: flex; flex-direction: column; gap: 1rem;">
                    {{-- Header & Camera Switch --}}
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width: 1.25rem; height: 1.25rem; color: #d97706;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z" />
                            </svg>
                            <h3 style="margin: 0; font-size: 1rem; font-weight: 800; color: #111827;">
                                Enrollment Camera Viewfinder
                            </h3>
                        </div>

                        <button
                            type="button"
                            @click="cameraActive ? stopCamera() : startCamera()"
                            style="border: none; border-radius: 0.375rem; padding: 0.35rem 0.75rem; font-size: 0.75rem; font-weight: 700; cursor: pointer; transition: all 0.15s ease;"
                            :style="cameraActive ? 'background: #dc2626; color: #ffffff;' : 'background: #111827; color: #ffffff;'"
                            x-text="cameraActive ? 'Stop Camera' : 'Start Enrollment Camera'"
                        ></button>
                    </div>

                    {{-- Camera Viewport with HUD --}}
                    <div class="cam-viewport-enroll">
                        <video x-ref="video" autoplay playsinline muted></video>
                        <canvas x-ref="canvas" style="display: none;"></canvas>

                        <div class="hud-corner hud-tl"></div>
                        <div class="hud-corner hud-tr"></div>
                        <div class="hud-corner hud-bl"></div>
                        <div class="hud-corner hud-br"></div>

                        {{-- Oval Guide --}}
                        <div class="hud-oval-enroll pulse-scanner-amber"></div>

                        {{-- Top Active Pose Indicator Pill --}}
                        <div style="position: absolute; top: 12px; left: 0; right: 0; display: flex; justify-content: center; pointer-events: none; z-index: 15;">
                            <span style="background: rgba(0, 0, 0, 0.75); color: #fbbf24; font-size: 0.75rem; font-weight: 800; padding: 0.25rem 0.85rem; border-radius: 9999px; backdrop-filter: blur(4px); border: 1.5px solid #d97706; letter-spacing: 0.03em;">
                                ● TARGET ANGLE: {{ $activeDef['title'] }}
                            </span>
                        </div>

                        {{-- Bottom HUD Overlay --}}
                        <div style="position: absolute; bottom: 10px; left: 12px; right: 12px; display: flex; justify-content: space-between; align-items: center; background: rgba(0, 0, 0, 0.75); color: #ffffff; padding: 0.4rem 0.75rem; border-radius: 0.5rem; font-size: 0.7rem; backdrop-filter: blur(4px); z-index: 15;">
                            <span x-text="cameraStatus" style="font-weight: 600;"></span>
                            <span style="color: #fbbf24; font-family: monospace;">{{ $activeDef['target'] }}</span>
                        </div>
                    </div>

                    {{-- Large Single Action Capture Button --}}
                    <div>
                        <button
                            type="button"
                            @click="captureActiveSlot()"
                            style="width: 100%; border: none; border-radius: 0.65rem; background: linear-gradient(135deg, #d97706 0%, #b45309 100%); color: #ffffff; padding: 0.85rem 1.25rem; font-size: 1rem; font-weight: 800; display: flex; align-items: center; justify-content: center; gap: 0.6rem; cursor: pointer; box-shadow: 0 4px 6px -1px rgba(217, 119, 6, 0.35); transition: transform 0.1s ease-in-out;"
                            onmouseover="this.style.opacity='0.95'"
                            onmouseout="this.style.opacity='1'"
                        >
                            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" style="width: 1.35rem; height: 1.35rem;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z" />
                            </svg>
                            <span>CAPTURE {{ strtoupper($activeDef['title']) }} (SPACE)</span>
                        </button>
                    </div>

                    {{-- Angle Navigation Selector Pills --}}
                    <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 0.65rem; padding: 0.75rem 1rem;">
                        <span style="display: block; font-size: 0.75rem; font-weight: 700; color: #374151; margin-bottom: 0.5rem;">
                            Step-by-Step Angle Selector (Click to switch capture slot):
                        </span>
                        <div style="display: flex; flex-wrap: wrap; gap: 0.4rem;">
                            @foreach($poseDefs as $pKey => $pMeta)
                                @php
                                    $isCaptured = !empty($capturedPoses[$pKey]);
                                    $isSelected = $activeCaptureSlot === $pKey;
                                    $qStatus = $poseQualityStatus[$pKey] ?? null;
                                    $isPass = $qStatus && ($qStatus['passed'] ?? false);
                                @endphp
                                <button
                                    type="button"
                                    wire:click="setActiveCaptureSlot('{{ $pKey }}')"
                                    style="border-radius: 0.375rem; padding: 0.35rem 0.65rem; font-size: 0.75rem; font-weight: 700; cursor: pointer; transition: all 0.15s ease;
                                    {{ $isSelected 
                                        ? 'border: 2px solid #d97706; background: #fef3c7; color: #92400e;' 
                                        : ($isPass ? 'border: 1px solid #a7f3d0; background: #ecfdf5; color: #065f46;' : 'border: 1px solid #d1d5db; background: #ffffff; color: #4b5563;') }}"
                                >
                                    <span>{{ $pMeta['title'] }}</span>
                                    @if($isPass)
                                        <span style="color: #059669; margin-left: 0.25rem;">✓</span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Real-time Quality Guidance Notice --}}
                    @php
                        $activeQStatus = $poseQualityStatus[$activeCaptureSlot] ?? null;
                    @endphp
                    @if($activeQStatus && !($activeQStatus['passed'] ?? false))
                        <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 0.5rem; padding: 0.65rem 0.85rem; font-size: 0.75rem; color: #92400e; display: flex; align-items: flex-start; gap: 0.5rem;">
                            <span style="font-size: 1rem;">⚠️</span>
                            <div>
                                <strong style="display: block;">Quality Guidance for {{ $activeDef['title'] }}:</strong>
                                <span>{{ $activeQStatus['message'] }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- ================================================================= --}}
                {{-- RIGHT PANE: On The Right Side The Face Will Be Shown And All      --}}
                {{-- ================================================================= --}}
                <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.85rem; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); display: flex; flex-direction: column; justify-content: space-between; gap: 1.25rem;">
                    <div>
                        {{-- Top Section: Primary Face Showcase (Active Profile or Frontal Neutral) --}}
                        <div style="border-radius: 0.75rem; border: 1px solid #e5e7eb; background: #f9fafb; padding: 1rem; margin-bottom: 1.25rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; padding-bottom: 0.5rem; border-bottom: 1px solid #e5e7eb;">
                                <div>
                                    <h4 style="margin: 0; font-size: 0.95rem; font-weight: 800; color: #111827;">
                                        Enrolled Resident Face Profile &amp; Identity
                                    </h4>
                                    <span style="font-size: 0.7rem; color: #6b7280;">
                                        Reference Face Frame &bull; AES-256-GCM Envelope &bull; SFace 128-D
                                    </span>
                                </div>
                                @if($this->selectedStudent->activeFaceProfile)
                                    <span style="background: #dcfce7; color: #15803d; font-size: 0.7rem; font-weight: 800; padding: 0.2rem 0.6rem; border-radius: 9999px;">
                                        Active v{{ $this->selectedStudent->activeFaceProfile->version }}
                                    </span>
                                @else
                                    <span style="background: #fef3c7; color: #92400e; font-size: 0.7rem; font-weight: 800; padding: 0.2rem 0.6rem; border-radius: 9999px;">
                                        Pending Enrollment
                                    </span>
                                @endif
                            </div>

                            <div style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                                {{-- Primary Large Photo Display --}}
                                @php
                                    $primaryPhoto = !empty($capturedPoses['FRONTAL']) 
                                        ? 'data:image/jpeg;base64,' . $capturedPoses['FRONTAL'] 
                                        : ($this->selectedStudent->activeFaceProfile?->photo_url ?? null);
                                @endphp
                                <div style="width: 130px; height: 160px; border-radius: 0.65rem; overflow: hidden; background: #030712; border: 2.5px solid {{ $primaryPhoto ? '#10b981' : '#d1d5db' }}; flex-shrink: 0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); position: relative;">
                                    @if($primaryPhoto)
                                        <img src="{{ $primaryPhoto }}" alt="Primary Face" style="width: 100%; height: 100%; object-fit: cover; display: block;" />
                                        <div style="position: absolute; bottom: 0; inset-x: 0; background: rgba(0,0,0,0.75); color: #ffffff; font-size: 0.65rem; text-align: center; padding: 0.2rem;">
                                            Frontal Neutral
                                        </div>
                                    @else
                                        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; color: #9ca3af; padding: 0.5rem; text-align: center;">
                                            <svg fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" style="width: 2rem; height: 2rem; margin-bottom: 0.25rem;">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                            </svg>
                                            <span style="font-size: 0.65rem;">Capture Frontal</span>
                                        </div>
                                    @endif
                                </div>

                                {{-- Resident Details Dossier --}}
                                <div style="flex: 1; min-width: 200px; display: flex; flex-direction: column; gap: 0.4rem; font-size: 0.8rem;">
                                    <div>
                                        <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #111827;">
                                            {{ $this->selectedStudent->user?->name }}
                                        </h3>
                                        <span style="font-size: 0.75rem; color: #6b7280;">
                                            Roll No: <strong style="color: #111827;">{{ $this->selectedStudent->roll_no }}</strong>
                                        </span>
                                    </div>
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.4rem; margin-top: 0.25rem; font-size: 0.75rem;">
                                        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.375rem; padding: 0.4rem 0.6rem;">
                                            <span style="color: #6b7280; font-size: 0.65rem; display: block;">Hostel:</span>
                                            <strong style="color: #111827;">{{ $this->selectedStudent->activeAllocation?->bed?->room?->floor?->building?->name ?? 'Main Building' }}</strong>
                                        </div>
                                        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.375rem; padding: 0.4rem 0.6rem;">
                                            <span style="color: #6b7280; font-size: 0.65rem; display: block;">Room / Bed:</span>
                                            <strong style="color: #111827;">Room {{ $this->selectedStudent->activeAllocation?->bed?->room?->room_number ?? '11' }}</strong>
                                        </div>
                                    </div>
                                    <div style="margin-top: 0.25rem; display: flex; gap: 0.4rem; flex-wrap: wrap;">
                                        <span style="background: #e0f2fe; color: #0369a1; font-size: 0.65rem; font-weight: 700; padding: 0.15rem 0.5rem; border-radius: 9999px;">
                                            DPDP Act v1.2-2026
                                        </span>
                                        <span style="background: #fef3c7; color: #92400e; font-size: 0.65rem; font-weight: 700; padding: 0.15rem 0.5rem; border-radius: 9999px;">
                                            AES-256-GCM Envelope
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 5-Angle Captured Face Gallery Grid --}}
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.6rem;">
                                <span style="font-size: 0.85rem; font-weight: 800; color: #111827;">
                                    5-Angle Face Gallery
                                </span>
                                <span style="font-size: 0.75rem; color: #059669; font-weight: 700;">
                                    {{ count(array_filter($capturedPoses)) }} / 5 Angles Stored
                                </span>
                            </div>

                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 0.6rem;">
                                @foreach($poseDefs as $pKey => $pMeta)
                                    @php
                                        $hasCap = !empty($capturedPoses[$pKey]);
                                        $qStatus = $poseQualityStatus[$pKey] ?? null;
                                        $isPass = $qStatus && ($qStatus['passed'] ?? false);
                                        $isFail = $qStatus && !($qStatus['passed'] ?? false);
                                        $scoreVal = $qStatus['score'] ?? null;
                                    @endphp
                                    <div style="background: #ffffff; border: 1.5px solid {{ $isPass ? '#10b981' : ($isFail ? '#f59e0b' : '#e5e7eb') }}; border-radius: 0.65rem; overflow: hidden; display: flex; flex-direction: column;">
                                        {{-- Image Frame --}}
                                        <div style="position: relative; width: 100%; height: 110px; background: #030712; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                                            @if($hasCap)
                                                <img src="data:image/jpeg;base64,{{ $capturedPoses[$pKey] }}" alt="{{ $pKey }}" style="width: 100%; height: 100%; object-fit: cover;" />
                                                <div style="position: absolute; top: 0.35rem; right: 0.35rem;">
                                                    <span style="background: rgba(16, 185, 129, 0.95); color: #ffffff; font-size: 0.6rem; font-weight: 700; padding: 0.1rem 0.35rem; border-radius: 9999px;">
                                                        {{ $scoreVal ? $scoreVal . '%' : 'OK' }}
                                                    </span>
                                                </div>
                                            @else
                                                <div style="color: #9ca3af; text-align: center; padding: 0.5rem; font-size: 0.7rem;">
                                                    <span>Pending</span>
                                                </div>
                                            @endif
                                        </div>

                                        {{-- Card Footer --}}
                                        <div style="padding: 0.45rem 0.55rem; background: #fafafa; border-top: 1px solid #f3f4f6; display: flex; flex-direction: column; gap: 0.25rem;">
                                            <span style="font-size: 0.7rem; font-weight: 700; color: #111827; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                {{ $pMeta['title'] }}
                                            </span>

                                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.2rem;">
                                                @if($hasCap)
                                                    <button
                                                        type="button"
                                                        wire:click="clearPoseFrame('{{ $pKey }}')"
                                                        style="border: none; background: #fee2e2; color: #991b1b; border-radius: 0.25rem; font-size: 0.65rem; font-weight: 700; padding: 0.15rem 0.4rem; cursor: pointer;"
                                                    >
                                                        Retake
                                                    </button>
                                                @else
                                                    <button
                                                        type="button"
                                                        wire:click="setActiveCaptureSlot('{{ $pKey }}')"
                                                        style="border: none; background: #d97706; color: #ffffff; border-radius: 0.25rem; font-size: 0.65rem; font-weight: 700; padding: 0.15rem 0.4rem; cursor: pointer;"
                                                    >
                                                        Target
                                                    </button>
                                                @endif
                                                <span style="font-size: 0.6rem; color: #6b7280;">{{ $isPass ? 'Verified' : 'Wait' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Activation & Submission Action --}}
                    <div style="padding-top: 0.75rem; border-top: 1px solid #e5e7eb;">
                        <button
                            type="button"
                            wire:click="submitEnrollment"
                            style="width: 100%; border: none; border-radius: 0.65rem; background: linear-gradient(135deg, #059669 0%, #047857 100%); color: #ffffff; padding: 0.85rem 1.25rem; font-size: 1rem; font-weight: 800; display: flex; align-items: center; justify-content: center; gap: 0.5rem; cursor: pointer; box-shadow: 0 4px 6px -1px rgba(5, 150, 105, 0.3);"
                        >
                            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" style="width: 1.25rem; height: 1.25rem;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z" />
                            </svg>
                            <span>{{ $this->selectedStudent?->activeFaceProfile ? 'VALIDATE QUALITY & ACTIVATE PROFILE (v' . ($this->selectedStudent->activeFaceProfile->version + 1) . ')' : 'VALIDATE QUALITY & ACTIVATE FACE PROFILE' }}</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Collapsible DPDP Act Consent & Non-Biometric Alternative Section --}}
            <div x-data="{ showConsent: false }" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.85rem; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <div
                    @click="showConsent = !showConsent"
                    style="padding: 0.85rem 1.25rem; background: #f9fafb; display: flex; justify-content: space-between; align-items: center; cursor: pointer; user-select: none;"
                >
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width: 1.15rem; height: 1.15rem; color: #059669;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-2.48-5.722a48.474 48.474 0 00-6.772 1.353.75.75 0 00-.548.721v6.702c0 5.485 3.86 10.158 9.07 11.458a.75.75 0 00.36 0c5.21-1.3 9.07-5.973 9.07-11.458V9.104a.75.75 0 00-.548-.721 48.474 48.474 0 00-6.772-1.353l-.97-.243a.75.75 0 00-.36 0l-.97.243z" />
                        </svg>
                        <span style="font-size: 0.85rem; font-weight: 700; color: #111827;">
                            DPDP Act 2023 Itemized Consent &amp; Non-Biometric Alternative (RPwD / Opt-Out)
                        </span>
                    </div>
                    <span style="font-size: 0.75rem; color: #6b7280; font-weight: 600;" x-text="showConsent ? 'Hide Compliance Notice ▲' : 'Show Compliance Notice ▼'"></span>
                </div>

                <div x-show="showConsent" style="padding: 1.25rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.25rem; font-size: 0.8rem; border-top: 1px solid #e5e7eb;">
                    {{-- DPDP Notice --}}
                    <div>
                        <h5 style="margin: 0 0 0.5rem; font-size: 0.85rem; font-weight: 700; color: #111827;">Data Fiduciary Privacy Notice</h5>
                        <p style="color: #6b7280; font-size: 0.75rem; line-height: 1.4; margin: 0 0 0.75rem;">
                            Templates are extracted as 128-D OpenCV SFace vectors encrypted with AES-256-GCM, used solely for hostel safety &amp; attendance, and purged within 7 days of hostel exit.
                        </p>
                        <div style="display: flex; flex-direction: column; gap: 0.4rem;">
                            <label style="display: flex; align-items: flex-start; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" wire:model="consentBiometric" style="margin-top: 0.15rem; accent-color: #d97706;">
                                <span style="font-size: 0.75rem;">1. Explicit Biometric Face Authentication Consent</span>
                            </label>
                            <label style="display: flex; align-items: flex-start; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" wire:model="consentGps" style="margin-top: 0.15rem; accent-color: #d97706;">
                                <span style="font-size: 0.75rem;">2. On-Tap Gate Verification Consent</span>
                            </label>
                            <label style="display: flex; align-items: flex-start; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" wire:model="consentParentAlerts" style="margin-top: 0.15rem; accent-color: #d97706;">
                                <span style="font-size: 0.75rem;">3. Automated Guardian Notifications Consent</span>
                            </label>
                        </div>
                    </div>

                    {{-- Non-Biometric Alternative --}}
                    <div>
                        <h5 style="margin: 0 0 0.5rem; font-size: 0.85rem; font-weight: 700; color: #111827;">Non-Biometric Alternative (PIN Fallback)</h5>
                        <p style="color: #6b7280; font-size: 0.75rem; line-height: 1.4; margin: 0 0 0.75rem;">
                            Any resident may decline biometrics under DPDP Section 6(1) and RPwD Act 2016 without penalty and register a 6-digit PIN.
                        </p>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                            <input type="password" wire:model="nonBiometricPin" maxlength="6" placeholder="6-digit PIN" style="border: 1px solid #d1d5db; border-radius: 0.375rem; padding: 0.4rem 0.6rem; font-size: 0.75rem;">
                            <input type="password" wire:model="nonBiometricPinConfirm" maxlength="6" placeholder="Confirm PIN" style="border: 1px solid #d1d5db; border-radius: 0.375rem; padding: 0.4rem 0.6rem; font-size: 0.75rem;">
                        </div>
                        <button type="button" wire:click="saveNonBiometricOptOut" style="margin-top: 0.5rem; border: 1px solid #d1d5db; background: #ffffff; color: #374151; padding: 0.35rem 0.75rem; border-radius: 0.375rem; font-size: 0.75rem; font-weight: 600; cursor: pointer;">
                            Enroll Non-Biometric PIN
                        </button>
                    </div>
                </div>
            </div>
        @elseif(! $this->selectedStudent)
            <div style="padding: 3rem 1.5rem; text-align: center; background: #ffffff; border: 2px dashed #d1d5db; border-radius: 0.85rem;">
                <div style="width: 4rem; height: 4rem; border-radius: 9999px; background: #fef3c7; color: #d97706; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                    <svg fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" style="width: 2.25rem; height: 2.25rem;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                    </svg>
                </div>
                <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #111827;">Select a Resident Student</h3>
                <p style="margin: 0.35rem auto 0; max-width: 26rem; font-size: 0.85rem; color: #6b7280; line-height: 1.4;">
                    Please choose a student from the lookup dropdown above to activate the enrollment camera and register their 5-angle biometric face vectors.
                </p>
            </div>
        @endif
    </div>

    <script>
        function faceEnrollmentDeskComponent() {
            return {
                stream: null,
                cameraActive: false,
                cameraStatus: 'Starting desk camera...',

                initStation() {
                    this.startCamera();

                    window.addEventListener('keydown', (e) => {
                        if (e.code === 'Space' && e.target.tagName !== 'INPUT' && e.target.tagName !== 'TEXTAREA' && e.target.tagName !== 'SELECT') {
                            e.preventDefault();
                            this.captureActiveSlot();
                        }
                    });
                },

                async startCamera() {
                    try {
                        this.stream = await navigator.mediaDevices.getUserMedia({
                            video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } },
                            audio: false
                        });
                        this.$refs.video.srcObject = this.stream;
                        this.cameraActive = true;
                        this.cameraStatus = 'UVC / WebRTC Active (720p)';
                    } catch (e) {
                        this.cameraStatus = 'Camera unavailable: ' + e.message;
                    }
                },

                stopCamera() {
                    if (this.stream) {
                        this.stream.getTracks().forEach(t => t.stop());
                        this.stream = null;
                    }
                    this.cameraActive = false;
                    this.cameraStatus = 'Camera paused';
                },

                async captureActiveSlot() {
                    const video = this.$refs.video;
                    const canvas = this.$refs.canvas;
                    if (!this.cameraActive || !video.videoWidth) {
                        alert('Start the enrollment camera first.');
                        return;
                    }
                    const vw = video.videoWidth || 640;
                    const vh = video.videoHeight || 480;
                    const scale = Math.min(1.0, 640 / vw);
                    canvas.width = Math.round(vw * scale);
                    canvas.height = Math.round(vh * scale);
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                    const b64 = canvas.toDataURL('image/jpeg', 0.85).split(',')[1];
                    const activeSlot = @this.activeCaptureSlot || 'FRONTAL';
                    await @this.call('storePoseFrame', activeSlot, b64);
                }
            };
        }
    </script>
</x-filament-panels::page>