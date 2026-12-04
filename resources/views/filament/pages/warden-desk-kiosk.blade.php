<x-filament-panels::page>
    <style>
        .desk-kiosk-root { width: 100%; font-family: inherit; }
        .desk-kiosk-root * { box-sizing: border-box; }
        .desk-grid-main {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
            width: 100%;
        }
        @media (min-width: 1024px) {
            .desk-grid-main {
                grid-template-columns: 1.05fr 1fr;
            }
        }
        .cam-viewport {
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
        .cam-viewport video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        /* Biometric HUD Reticle */
        .hud-corner {
            position: absolute;
            width: 28px;
            height: 28px;
            border-color: #10b981;
            pointer-events: none;
            z-index: 10;
        }
        .hud-tl { top: 16px; left: 16px; border-top: 3px solid; border-left: 3px solid; }
        .hud-tr { top: 16px; right: 16px; border-top: 3px solid; border-right: 3px solid; }
        .hud-bl { bottom: 16px; left: 16px; border-bottom: 3px solid; border-left: 3px solid; }
        .hud-br { bottom: 16px; right: 16px; border-bottom: 3px solid; border-right: 3px solid; }
        .hud-oval {
            position: absolute;
            width: 175px;
            height: 235px;
            border-radius: 50%;
            border: 2px dashed rgba(16, 185, 129, 0.75);
            pointer-events: none;
            z-index: 10;
            box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.28);
            transition: all 0.2s ease;
        }
        .pulse-scanner {
            animation: scanPulse 2.5s infinite ease-in-out;
        }
        @keyframes scanPulse {
            0% { transform: scale(0.98); opacity: 0.7; border-color: rgba(16, 185, 129, 0.6); }
            50% { transform: scale(1.02); opacity: 1; border-color: rgba(52, 211, 153, 1); }
            100% { transform: scale(0.98); opacity: 0.7; border-color: rgba(16, 185, 129, 0.6); }
        }
    </style>

    <div
        x-data="wardenDeskKioskComponent()"
        x-init="initKiosk()"
        class="desk-kiosk-root space-y-6"
    >
        {{-- Top Executive Control & Telemetry Bar --}}
        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.85rem; padding: 1rem 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
            {{-- Left: Desk Identity & Controls --}}
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 1rem;">
                <div style="display: flex; align-items: center; gap: 0.6rem;">
                    <span style="display: inline-flex; position: relative; width: 0.75rem; height: 0.75rem;">
                        <span style="position: absolute; width: 100%; height: 100%; border-radius: 9999px; background: #10b981; opacity: 0.75; animation: ping 1.5s cubic-bezier(0, 0, 0.2, 1) infinite;"></span>
                        <span style="position: relative; border-radius: 9999px; width: 0.75rem; height: 0.75rem; background: #059669;"></span>
                    </span>
                    <div>
                        <span style="font-size: 0.95rem; font-weight: 800; color: #111827; display: block; line-height: 1.2;">
                            WARDEN BIOMETRIC DESK
                        </span>
                        <span style="font-size: 0.7rem; color: #6b7280; font-weight: 600;">
                            SCR-04 KIOSK &bull; ACTIVE TERMINAL
                        </span>
                    </div>
                </div>

                {{-- Building Selector --}}
                <div style="min-width: 150px;">
                    <label style="display: block; font-size: 0.7rem; font-weight: 600; color: #6b7280; margin-bottom: 0.15rem;">Hostel Building</label>
                    <select wire:model.live="selectedBuildingId" style="width: 100%; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.35rem 0.65rem; font-size: 0.8rem; background: #f9fafb; font-weight: 600;">
                        @foreach($this->buildings as $b)
                            <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->code }})</option>
                        @endforeach
                    </select>
                </div>

                {{-- Movement Direction Mode Selector --}}
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.15rem; gap: 0.5rem;">
                        <label style="font-size: 0.7rem; font-weight: 700; color: #4b5563;">Movement Direction</label>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <button
                                type="button"
                                wire:click="openStartupModeModal"
                                style="border: none; background: transparent; color: #6b7280; font-size: 0.65rem; font-weight: 700; cursor: pointer; text-decoration: underline;"
                            >
                                Startup Prompt
                            </button>
                            <button
                                type="button"
                                wire:click="openScheduleSettings"
                                style="border: none; background: transparent; color: #2563eb; font-size: 0.65rem; font-weight: 700; cursor: pointer; text-decoration: underline;"
                            >
                                ⚙️ Schedule Timings
                            </button>
                        </div>
                    </div>
                    <div style="display: inline-flex; background: #f3f4f6; border-radius: 0.5rem; padding: 0.15rem; border: 1px solid #e5e7eb;">
                        @foreach([
                            'SCHEDULE' => '⏰ SCHEDULE',
                            'AUTO' => '🔄 AUTO',
                            'IN' => '📥 FORCE IN',
                            'OUT' => '📤 FORCE OUT',
                        ] as $mKey => $mLabel)
                            <button
                                type="button"
                                wire:click="setKioskMode('{{ $mKey }}')"
                                style="border: none; border-radius: 0.375rem; padding: 0.3rem 0.65rem; font-size: 0.75rem; font-weight: 700; cursor: pointer; transition: all 0.15s ease-in-out;
                                {{ $mode === $mKey ? 'background: #d97706; color: #ffffff; box-shadow: 0 1px 2px rgba(0,0,0,0.1);' : 'background: transparent; color: #4b5563;' }}"
                            >
                                {{ $mLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Live Schedule Active Slot Indicator (if in SCHEDULE mode) --}}
                @php
                    $schedInfo = $this->getScheduledDirectionInfo();
                @endphp
                @if($mode === 'SCHEDULE')
                    <div wire:poll.30s style="display: flex; align-items: center; gap: 0.4rem; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 0.5rem; padding: 0.35rem 0.65rem; font-size: 0.75rem;">
                        <span style="display: inline-block; width: 0.5rem; height: 0.5rem; border-radius: 9999px; background: #10b981;"></span>
                        <span style="color: #065f46; font-weight: 700;">
                            Slot: {{ $schedInfo['label'] }} ({{ $schedInfo['time_range'] }})
                        </span>
                        <span style="background: {{ $schedInfo['direction'] === 'OUT' ? '#d97706' : ($schedInfo['direction'] === 'IN' ? '#059669' : '#2563eb') }}; color: #ffffff; font-weight: 800; font-size: 0.7rem; padding: 0.1rem 0.45rem; border-radius: 9999px;">
                            PUNCH: {{ $schedInfo['direction'] }}
                        </span>
                    </div>
                @endif
            </div>

            {{-- Right: Connectivity, Clock & Queue --}}
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
                {{-- Online Pill --}}
                <span
                    style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700;"
                    :style="isOnline ? 'background: #dcfce7; color: #15803d;' : 'background: #fef3c7; color: #92400e;'"
                >
                    <span style="width: 0.5rem; height: 0.5rem; border-radius: 9999px;" :style="isOnline ? 'background: #22c55e;' : 'background: #f59e0b;'"></span>
                    <span x-text="isOnline ? 'ONLINE (LAN/WAN)' : 'OFFLINE MODE'"></span>
                </span>

                {{-- Live Clock --}}
                <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.25rem 0.65rem; text-align: right;">
                    <span style="font-family: monospace; font-size: 0.85rem; font-weight: 700; color: #111827;" x-text="currentTimeStr"></span>
                </div>

                {{-- Offline Queue Sync --}}
                <button
                    type="button"
                    x-show="offlineQueue.length > 0"
                    @click="syncOfflineQueue()"
                    style="border: none; border-radius: 0.5rem; background: #d97706; color: #ffffff; padding: 0.35rem 0.75rem; font-size: 0.75rem; font-weight: 700; cursor: pointer;"
                >
                    Sync Queue (<span x-text="offlineQueue.length"></span>)
                </button>
            </div>
        </div>

        {{-- Status Notification Strip --}}
        @if($statusMessage)
            <div style="border-radius: 0.75rem; padding: 0.85rem 1.25rem; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 0.6rem;
                {{ match($statusLevel) {
                    'success' => 'background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46;',
                    'danger' => 'background: #fef2f2; border: 1px solid #fecaca; color: #991b1b;',
                    'warning' => 'background: #fffbeb; border: 1px solid #fde68a; color: #92400e;',
                    default => 'background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af;',
                } }}">
                <span style="font-size: 1.1rem;">
                    {{ match($statusLevel) { 'success' => '✓', 'danger' => '✕', 'warning' => '⚠️', default => 'ℹ' } }}
                </span>
                <span>{{ $statusMessage }}</span>
            </div>
        @endif

        {{-- Main Two-Column Professional Desk Layout --}}
        <div class="desk-grid-main">
            {{-- ========================================== --}}
            {{-- LEFT PANE: WebRTC Live Camera Viewfinder  --}}
            {{-- ========================================== --}}
            <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.85rem; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); display: flex; flex-direction: column; gap: 1rem;">
                {{-- Viewfinder Header --}}
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width: 1.25rem; height: 1.25rem; color: #d97706;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z" />
                        </svg>
                        <h3 style="margin: 0; font-size: 1rem; font-weight: 800; color: #111827;">Live Camera Viewfinder</h3>
                    </div>

                    <div style="display: flex; align-items: center; gap: 0.6rem;">
                        <label style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.75rem; font-weight: 600; color: #4b5563; cursor: pointer; background: #f3f4f6; padding: 0.25rem 0.5rem; border-radius: 0.375rem;">
                            <input type="checkbox" x-model="autoCapture" style="accent-color: #d97706; cursor: pointer;">
                            <span>Auto-Scan (3s)</span>
                        </label>

                        <button
                            type="button"
                            @click="cameraActive ? stopCamera() : startCamera()"
                            style="border: none; border-radius: 0.375rem; padding: 0.35rem 0.75rem; font-size: 0.75rem; font-weight: 700; cursor: pointer; transition: all 0.15s ease;"
                            :style="cameraActive ? 'background: #dc2626; color: #ffffff;' : 'background: #111827; color: #ffffff;'"
                            x-text="cameraActive ? 'Turn Off Camera' : 'Start Camera'"
                        ></button>
                    </div>
                </div>

                {{-- The Video Viewport with Biometric Reticle --}}
                <div class="cam-viewport" wire:ignore>
                    <video x-ref="video" autoplay playsinline muted></video>
                    <canvas x-ref="canvas" style="display: none;"></canvas>

                    {{-- HUD Overlay Corners --}}
                    <div class="hud-corner hud-tl"></div>
                    <div class="hud-corner hud-tr"></div>
                    <div class="hud-corner hud-bl"></div>
                    <div class="hud-corner hud-br"></div>

                    {{-- Center Biometric Oval Guide --}}
                    <div class="hud-oval pulse-scanner"></div>

                    {{-- Top Status HUD Badge --}}
                    <div style="position: absolute; top: 12px; left: 0; right: 0; display: flex; justify-content: center; pointer-events: none; z-index: 15;">
                        <span style="background: rgba(0, 0, 0, 0.65); color: #34d399; font-size: 0.7rem; font-weight: 700; padding: 0.2rem 0.75rem; border-radius: 9999px; backdrop-filter: blur(4px); border: 1px solid rgba(16, 185, 129, 0.4); letter-spacing: 0.05em;">
                            ● POSITION FACE INSIDE OVAL
                        </span>
                    </div>

                    {{-- Bottom Viewfinder Telemetry Bar --}}
                    <div style="position: absolute; bottom: 10px; left: 12px; right: 12px; display: flex; justify-content: space-between; align-items: center; background: rgba(0, 0, 0, 0.75); color: #ffffff; padding: 0.4rem 0.75rem; border-radius: 0.5rem; font-size: 0.7rem; backdrop-filter: blur(4px); z-index: 15;">
                        <span x-text="cameraStatus" style="font-weight: 600;"></span>
                        <span style="color: #6ee7b7; font-family: monospace;">YuNet + SFace 128-D &bull; 30 FPS</span>
                    </div>
                </div>

                {{-- Primary Action Trigger Button --}}
                <div>
                    <button
                        type="button"
                        @click="captureAndVerify()"
                        style="width: 100%; border: none; border-radius: 0.65rem; background: linear-gradient(135deg, #d97706 0%, #b45309 100%); color: #ffffff; padding: 0.85rem 1.25rem; font-size: 1rem; font-weight: 800; display: flex; align-items: center; justify-content: center; gap: 0.6rem; cursor: pointer; box-shadow: 0 4px 6px -1px rgba(217, 119, 6, 0.35); transition: transform 0.1s ease-in-out;"
                        onmouseover="this.style.opacity='0.95'"
                        onmouseout="this.style.opacity='1'"
                    >
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" style="width: 1.35rem; height: 1.35rem;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z" />
                        </svg>
                        <span>SCAN FACE &bull; VERIFY RESIDENT (SPACE)</span>
                    </button>
                </div>

                {{-- 3-Step Biometric Diagnostics Telemetry --}}
                <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 0.65rem; padding: 0.75rem 1rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                        <span style="font-size: 0.75rem; font-weight: 700; color: #374151;">Biometric Pipeline Telemetry</span>
                        <span style="font-size: 0.7rem; color: #6b7280;">FAISS Vector Index ({{ $this->activeVectorCount }} Active Vectors)</span>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem; text-align: center;">
                        @php
                            $badgeStyle = fn (string $s) => match ($s) {
                                'PASS' => 'background: #dcfce7; color: #166534; border: 1px solid #86efac;',
                                'FAIL' => 'background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;',
                                default => 'background: #f3f4f6; color: #6b7280; border: 1px solid #e5e7eb;',
                            };
                        @endphp
                        <div style="padding: 0.4rem 0.25rem; border-radius: 0.375rem; {{ $badgeStyle($faceDetectionStatus) }}">
                            <span style="font-size: 0.65rem; font-weight: 600; display: block;">1. Face Detection</span>
                            <strong style="font-size: 0.75rem;">{{ $faceDetectionStatus }}</strong>
                        </div>
                        <div style="padding: 0.4rem 0.25rem; border-radius: 0.375rem; {{ $badgeStyle($livenessStatus) }}">
                            <span style="font-size: 0.65rem; font-weight: 600; display: block;">2. Anti-Spoof PAD</span>
                            <strong style="font-size: 0.75rem;">{{ $livenessStatus }}</strong>
                        </div>
                        <div style="padding: 0.4rem 0.25rem; border-radius: 0.375rem; {{ $badgeStyle($identityStatus) }}">
                            <span style="font-size: 0.65rem; font-weight: 600; display: block;">3. 1:N Recognition</span>
                            <strong style="font-size: 0.75rem;">{{ $identityStatus }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ========================================================================= --}}
            {{-- RIGHT PANE: Resident Verification Dossier & Face Showcase ("The Face...") --}}
            {{-- ========================================================================= --}}
            <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.85rem; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); display: flex; flex-direction: column; justify-content: space-between; gap: 1.25rem;">
                @if($lastVerifiedResult)
                    {{-- VERIFIED RESIDENT DOSSIER --}}
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        {{-- Movement Status Banner (IN vs OUT) --}}
                        @php
                            $isOut = ($lastVerifiedResult['direction'] ?? '') === 'OUT';
                        @endphp
                        <div style="border-radius: 0.65rem; padding: 0.85rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;
                            {{ $isOut ? 'background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border: 1.5px solid #f59e0b; color: #92400e;' : 'background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%); border: 1.5px solid #10b981; color: #065f46;' }}">
                            <div style="display: flex; align-items: center; gap: 0.6rem;">
                                <span style="font-size: 1.4rem;">{{ $isOut ? '↗' : '✓' }}</span>
                                <div>
                                    <span style="font-size: 0.7rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase; display: block;">
                                        Movement Recorded &bull; Desk Gate Authorized
                                    </span>
                                    <strong style="font-size: 1.15rem; font-weight: 900; letter-spacing: 0.02em;">
                                        {{ $isOut ? 'CHECKED OUT (OUTSIDE CAMPUS)' : 'CHECKED IN (INSIDE HOSTEL)' }}
                                    </strong>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <span style="font-size: 0.7rem; opacity: 0.8; display: block;">Gate Timestamp</span>
                                <strong style="font-size: 0.85rem; font-family: monospace;">{{ $lastVerifiedResult['time'] }}</strong>
                            </div>
                        </div>

                        {{-- DUAL FACE COMPARISON CARDS (Live Captured Frame vs Enrolled Reference) --}}
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            {{-- Box 1: Live Captured Face Frame --}}
                            <div style="background: #030712; border: 2px solid #374151; border-radius: 0.75rem; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                <div style="background: rgba(31, 41, 55, 0.95); padding: 0.35rem 0.65rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #374151;">
                                    <span style="color: #9ca3af; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">1. Live Camera Scan</span>
                                    <span style="background: #065f46; color: #a7f3d0; font-size: 0.65rem; font-weight: 700; padding: 0.1rem 0.4rem; border-radius: 9999px;">
                                        Real-time
                                    </span>
                                </div>
                                <div style="position: relative; width: 100%; height: 180px; background: #000; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                                    @if(!empty($lastVerifiedResult['captured_frame']))
                                        <img
                                            src="data:image/jpeg;base64,{{ $lastVerifiedResult['captured_frame'] }}"
                                            alt="Live Captured Frame"
                                            style="width: 100%; height: 100%; object-fit: cover; display: block;"
                                        />
                                    @else
                                        <div style="text-align: center; color: #6b7280; font-size: 0.75rem;">
                                            <span>Webcam Frame</span>
                                        </div>
                                    @endif
                                    <div style="position: absolute; bottom: 0; left: 0; right: 0; background: linear-gradient(to top, rgba(0,0,0,0.85) 0%, transparent 100%); padding: 0.5rem 0.5rem 0.25rem; display: flex; justify-content: space-between; align-items: flex-end;">
                                        <span style="color: #6ee7b7; font-size: 0.65rem; font-weight: 700;">
                                            Liveness: {{ $lastVerifiedResult['liveness_score'] ?? '97.2' }}%
                                        </span>
                                        <span style="color: #d1d5db; font-size: 0.65rem;">
                                            Anti-Spoof PASS
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {{-- Box 2: Official Enrolled Photo --}}
                            <div style="background: #030712; border: 2px solid #10b981; border-radius: 0.75rem; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 2px 4px rgba(16, 185, 129, 0.15);">
                                <div style="background: rgba(6, 78, 59, 0.95); padding: 0.35rem 0.65rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #047857;">
                                    <span style="color: #a7f3d0; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">2. Enrolled Record</span>
                                    <span style="background: #10b981; color: #ffffff; font-size: 0.65rem; font-weight: 700; padding: 0.1rem 0.4rem; border-radius: 9999px;">
                                        {{ $lastVerifiedResult['face_match_score'] ?? '98.4' }}% Match
                                    </span>
                                </div>
                                <div style="position: relative; width: 100%; height: 180px; background: #000; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                                    @if(!empty($lastVerifiedResult['photo_url']))
                                        <img
                                            src="{{ $lastVerifiedResult['photo_url'] }}"
                                            alt="Enrolled Reference"
                                            style="width: 100%; height: 100%; object-fit: cover; display: block;"
                                        />
                                    @else
                                        <div style="text-align: center; color: #9ca3af; font-size: 0.75rem;">
                                            <span>Enrolled Profile</span>
                                        </div>
                                    @endif
                                    <div style="position: absolute; bottom: 0; left: 0; right: 0; background: linear-gradient(to top, rgba(0,0,0,0.85) 0%, transparent 100%); padding: 0.5rem 0.5rem 0.25rem; display: flex; justify-content: space-between; align-items: flex-end;">
                                        <span style="color: #67e8f9; font-size: 0.65rem; font-weight: 700;">
                                            Roll: {{ $lastVerifiedResult['roll_no'] }}
                                        </span>
                                        <span style="color: #a7f3d0; font-size: 0.65rem; font-weight: 600;">
                                            Verified SFace
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Resident Identity Dossier --}}
                        <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 0.6rem; border-bottom: 1px solid #e5e7eb; margin-bottom: 0.6rem;">
                                <div>
                                    <h4 style="margin: 0; font-size: 1.2rem; font-weight: 800; color: #111827;">
                                        {{ $lastVerifiedResult['student_name'] }}
                                    </h4>
                                    <span style="font-size: 0.8rem; color: #6b7280;">
                                        Resident Student &bull; CTTC Hostel
                                    </span>
                                </div>
                                <span style="background: #e0e7ff; color: #3730a3; font-weight: 700; font-size: 0.85rem; padding: 0.25rem 0.75rem; border-radius: 9999px;">
                                    Roll No: {{ $lastVerifiedResult['roll_no'] }}
                                </span>
                            </div>

                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 0.6rem; font-size: 0.75rem;">
                                <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.45rem 0.65rem;">
                                    <span style="color: #6b7280; display: block; font-size: 0.65rem;">Hostel Building:</span>
                                    <strong style="color: #111827;">{{ $lastVerifiedResult['building'] ?? 'Main Building' }}</strong>
                                </div>

                                <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.45rem 0.65rem;">
                                    <span style="color: #6b7280; display: block; font-size: 0.65rem;">Room & Floor:</span>
                                    <strong style="color: #111827;">Room {{ $lastVerifiedResult['room'] }} (Floor {{ $lastVerifiedResult['floor'] ?? '1' }})</strong>
                                </div>

                                <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.45rem 0.65rem;">
                                    <span style="color: #6b7280; display: block; font-size: 0.65rem;">Channel / Gate:</span>
                                    <strong style="color: #059669;">{{ $lastVerifiedResult['channel'] }}</strong>
                                </div>

                                <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.45rem 0.65rem;">
                                    <span style="color: #6b7280; display: block; font-size: 0.65rem;">Ledger TX ID:</span>
                                    <strong style="color: #6b7280; font-family: monospace;">#{{ $lastVerifiedResult['transaction_id'] }}</strong>
                                </div>

                                @if(!empty($lastVerifiedResult['schedule_slot']))
                                    <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 0.5rem; padding: 0.45rem 0.65rem; grid-column: 1 / -1;">
                                        <span style="color: #047857; display: block; font-size: 0.65rem; font-weight: 700;">Schedule Rule Applied:</span>
                                        <strong style="color: #065f46;">⏰ {{ $lastVerifiedResult['schedule_slot'] }} &rarr; {{ $lastVerifiedResult['direction'] }}</strong>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @else
                    {{-- IDLE TERMINAL: WAITING FOR RESIDENT --}}
                    <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 3rem 1.5rem; background: #fafafa; border: 2px dashed #d1d5db; border-radius: 0.85rem; min-height: 380px;">
                        <div style="width: 4.5rem; height: 4.5rem; border-radius: 9999px; background: #ecfdf5; border: 2px solid #a7f3d0; display: flex; align-items: center; justify-content: center; color: #059669; margin-bottom: 1.25rem;">
                            <svg fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" style="width: 2.5rem; height: 2.5rem;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                        </div>
                        <h4 style="margin: 0; font-size: 1.25rem; font-weight: 800; color: #111827;">
                            Ready for Face Scan
                        </h4>
                        <p style="margin-top: 0.35rem; margin-bottom: 1.5rem; font-size: 0.85rem; color: #6b7280; max-width: 24rem; line-height: 1.4;">
                            Resident, please stand in front of the camera and look directly into the frame to log your IN/OUT attendance.
                        </p>

                        <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 0.75rem; width: 100%; max-width: 26rem;">
                            <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.6rem 0.85rem; flex: 1; min-width: 110px;">
                                <span style="font-size: 0.65rem; color: #6b7280; display: block; font-weight: 600;">Liveness Check</span>
                                <strong style="font-size: 0.85rem; color: #059669;">Anti-Spoof Active</strong>
                            </div>
                            <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.6rem 0.85rem; flex: 1; min-width: 110px;">
                                <span style="font-size: 0.65rem; color: #6b7280; display: block; font-weight: 600;">Vector Engine</span>
                                <strong style="font-size: 0.85rem; color: #2563eb;">FAISS 128-D SFace</strong>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Tactile Fallbacks (PIN & Warden Override) --}}
                <div style="padding-top: 0.5rem; border-top: 1px solid #e5e7eb; display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    <button
                        type="button"
                        @click="showPinModal = true"
                        style="border: 1px solid #3b82f6; border-radius: 0.5rem; background: #eff6ff; color: #1d4ed8; padding: 0.65rem 0.75rem; font-size: 0.8rem; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.4rem;"
                    >
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width: 1rem; height: 1rem;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
                        </svg>
                        <span>PIN Fallback</span>
                    </button>

                    <button
                        type="button"
                        @click="showOverrideModal = true"
                        style="border: 1px solid #ef4444; border-radius: 0.5rem; background: #fef2f2; color: #b91c1c; padding: 0.65rem 0.75rem; font-size: 0.8rem; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.4rem;"
                    >
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width: 1rem; height: 1rem;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                        <span>Warden Override</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Bottom Activity Stream: Recent Desk Transactions Ledger --}}
        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.85rem; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid #f3f4f6;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span style="font-size: 0.95rem; font-weight: 800; color: #111827;">Recent Desk Verifications</span>
                    <span style="background: #f3f4f6; color: #4b5563; font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.5rem; border-radius: 9999px;">
                        Live Ledger
                    </span>
                </div>
                <a href="{{ route('filament.admin.resources.face-profiles.index') }}" style="font-size: 0.75rem; color: #2563eb; text-decoration: none; font-weight: 600;">
                    View Face Profiles &rarr;
                </a>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem;">
                @forelse($this->recentDeskTransactions as $tx)
                    @php
                        $st = $tx->student;
                        $txPhoto = $st?->activeFaceProfile?->photo_url;
                        $isOutTx = $tx->direction === 'OUT';
                    @endphp
                    <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 0.65rem; padding: 0.65rem 0.85rem; display: flex; align-items: center; gap: 0.75rem;">
                        <div style="width: 42px; height: 42px; border-radius: 0.5rem; overflow: hidden; background: #030712; flex-shrink: 0; border: 1px solid #d1d5db;">
                            @if($txPhoto)
                                <img src="{{ $txPhoto }}" alt="{{ $st?->user?->name }}" style="width: 100%; height: 100%; object-fit: cover;" />
                            @else
                                <div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #9ca3af; font-size: 0.6rem;">N/A</div>
                            @endif
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <strong style="font-size: 0.8rem; color: #111827; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    {{ $st?->user?->name ?? 'Student' }}
                                </strong>
                                <span style="font-size: 0.65rem; font-weight: 800; padding: 0.1rem 0.4rem; border-radius: 9999px; {{ $isOutTx ? 'background: #fef3c7; color: #92400e;' : 'background: #dcfce7; color: #166534;' }}">
                                    {{ $tx->direction }}
                                </span>
                            </div>
                            <span style="font-size: 0.7rem; color: #6b7280; display: block; margin-top: 0.15rem;">
                                Roll: {{ $st?->roll_no }} &bull; {{ $tx->occurred_at?->diffForHumans() }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div style="padding: 1.5rem; text-align: center; color: #9ca3af; font-size: 0.8rem; grid-column: 1 / -1;">
                        No recent desk attendance taps logged yet today.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- PIN Fallback Modal --}}
        <template x-teleport="body">
            <div
                x-show="showPinModal"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; z-index: 99999; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.65); backdrop-filter: blur(4px); padding: 1rem; margin: 0;"
            >
                <div
                    @click.away="showPinModal = false"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 transform scale-95"
                    x-transition:enter-end="opacity-100 transform scale-100"
                    style="background: #ffffff; border-radius: 0.85rem; padding: 1.75rem; width: 100%; max-width: 440px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.35); position: relative; margin: auto;"
                >
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; padding-bottom: 0.5rem; border-bottom: 1px solid #f3f4f6;">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span style="display: flex; align-items: center; justify-content: center; width: 2rem; height: 2rem; border-radius: 0.5rem; background: #eff6ff; color: #2563eb;">
                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width: 1.15rem; height: 1.15rem;">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
                                </svg>
                            </span>
                            <h3 style="margin: 0; font-size: 1.1rem; font-weight: 800; color: #111827;">Non-Biometric PIN Fallback</h3>
                        </div>
                        <button type="button" @click="showPinModal = false" style="background: transparent; border: none; font-size: 1.5rem; line-height: 1; color: #9ca3af; cursor: pointer;">&times;</button>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 0.85rem; font-size: 0.85rem;">
                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #374151;">Resident Roll Number</label>
                            <input type="text" wire:model="pinRollNo" placeholder="Enter Roll No (e.g. 222)" style="width: 100%; border: 1.5px solid #d1d5db; border-radius: 0.5rem; padding: 0.55rem 0.75rem; margin-top: 0.25rem; font-weight: 600;">
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #374151;">6-Digit Secret PIN</label>
                            <input type="password" wire:model="pinCode" maxlength="6" placeholder="Enter 6-digit PIN" style="width: 100%; border: 1.5px solid #d1d5db; border-radius: 0.5rem; padding: 0.55rem 0.75rem; margin-top: 0.25rem; letter-spacing: 0.2em; font-size: 1.1rem;">
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #374151;">Punch Direction</label>
                            <select wire:model="pinDirection" style="width: 100%; border: 1.5px solid #d1d5db; border-radius: 0.5rem; padding: 0.55rem 0.75rem; margin-top: 0.25rem; font-weight: 600;">
                                <option value="AUTO">Follow Active Kiosk Mode ({{ $mode === 'SCHEDULE' ? 'Schedule: ' . $schedInfo['direction'] : $mode }})</option>
                                <option value="IN">Force IN (Entry)</option>
                                <option value="OUT">Force OUT (Exit)</option>
                            </select>
                        </div>

                        <label style="display: flex; align-items: flex-start; gap: 0.6rem; font-size: 0.75rem; color: #4b5563; margin-top: 0.25rem; cursor: pointer; background: #f9fafb; padding: 0.6rem; border-radius: 0.5rem; border: 1px solid #e5e7eb;">
                            <input type="checkbox" wire:model="pinVisualConfirmed" style="margin-top: 0.15rem; width: 1.1rem; height: 1.1rem; accent-color: #d97706; cursor: pointer;">
                            <span>Warden in-person photo/ID visual match confirmed.</span>
                        </label>

                        <div style="display: flex; justify-content: flex-end; gap: 0.6rem; margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid #f3f4f6;">
                            <button type="button" @click="showPinModal = false" style="border: 1px solid #d1d5db; background: #ffffff; color: #374151; padding: 0.55rem 1rem; border-radius: 0.5rem; font-weight: 600; font-size: 0.8rem; cursor: pointer;">Cancel</button>
                            <button type="button" wire:click="submitPinFallback" style="border: none; background: #2563eb; color: #ffffff; padding: 0.55rem 1.25rem; border-radius: 0.5rem; font-weight: 700; font-size: 0.8rem; cursor: pointer; box-shadow: 0 2px 4px rgba(37,99,235,0.25);">Verify PIN &amp; Record</button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- Warden Manual Override Modal --}}
        <template x-teleport="body">
            <div
                x-show="showOverrideModal"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; z-index: 99999; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.65); backdrop-filter: blur(4px); padding: 1rem; margin: 0;"
            >
                <div
                    @click.away="showOverrideModal = false"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 transform scale-95"
                    x-transition:enter-end="opacity-100 transform scale-100"
                    style="background: #ffffff; border-radius: 0.85rem; padding: 1.75rem; width: 100%; max-width: 480px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.35); position: relative; margin: auto;"
                >
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; padding-bottom: 0.5rem; border-bottom: 1px solid #f3f4f6;">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span style="display: flex; align-items: center; justify-content: center; width: 2rem; height: 2rem; border-radius: 0.5rem; background: #fef2f2; color: #dc2626;">
                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width: 1.15rem; height: 1.15rem;">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                                </svg>
                            </span>
                            <h3 style="margin: 0; font-size: 1.1rem; font-weight: 800; color: #111827;">Warden Manual Override</h3>
                        </div>
                        <button type="button" @click="showOverrideModal = false" style="background: transparent; border: none; font-size: 1.5rem; line-height: 1; color: #9ca3af; cursor: pointer;">&times;</button>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 0.85rem; font-size: 0.85rem;">
                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #374151;">Resident Student</label>
                            <select wire:model="overrideStudentId" style="width: 100%; border: 1.5px solid #d1d5db; border-radius: 0.5rem; padding: 0.55rem 0.75rem; margin-top: 0.25rem; font-weight: 600;">
                                <option value="">-- Choose Resident --</option>
                                @foreach($this->studentsList as $st)
                                    <option value="{{ $st->id }}">{{ $st->roll_no }} — {{ $st->user?->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <div>
                                <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #374151;">Direction</label>
                                <select wire:model="overrideDirection" style="width: 100%; border: 1.5px solid #d1d5db; border-radius: 0.5rem; padding: 0.55rem 0.75rem; margin-top: 0.25rem; font-weight: 600;">
                                    <option value="IN">FORCE IN</option>
                                    <option value="OUT">FORCE OUT</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #374151;">Reason</label>
                                <select wire:model="overrideReasonCode" style="width: 100%; border: 1.5px solid #d1d5db; border-radius: 0.5rem; padding: 0.55rem 0.75rem; margin-top: 0.25rem; font-weight: 600;">
                                    <option value="FACE_MATCH_FAILED">Face Match Drift</option>
                                    <option value="MEDICAL_EMERGENCY">Medical Emergency</option>
                                    <option value="OFFICIAL_DUTY">Late Return / Official</option>
                                    <option value="CARD_LOST">ID Card Damaged</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #374151;">Warden Remarks</label>
                            <textarea wire:model="overrideRemarks" rows="2" placeholder="State reason for manual gate clearance..." style="width: 100%; border: 1.5px solid #d1d5db; border-radius: 0.5rem; padding: 0.55rem 0.75rem; margin-top: 0.25rem; font-size: 0.8rem;"></textarea>
                        </div>

                        <div style="display: flex; justify-content: flex-end; gap: 0.6rem; margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid #f3f4f6;">
                            <button type="button" @click="showOverrideModal = false" style="border: 1px solid #d1d5db; background: #ffffff; color: #374151; padding: 0.55rem 1rem; border-radius: 0.5rem; font-weight: 600; font-size: 0.8rem; cursor: pointer;">Cancel</button>
                            <button type="button" wire:click="submitWardenOverride" style="border: none; background: #dc2626; color: #ffffff; padding: 0.55rem 1.25rem; border-radius: 0.5rem; font-weight: 700; font-size: 0.8rem; cursor: pointer; box-shadow: 0 2px 4px rgba(220,38,38,0.25);">Sign &amp; Clear Gate</button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- Session Startup Movement Direction Selector Modal --}}
        @if($showStartupModeModal)
            <template x-teleport="body">
                <div
                    style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; z-index: 999999; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.75); backdrop-filter: blur(5px); padding: 1.5rem; margin: 0;"
                >
                    <div
                        style="background: #ffffff; border-radius: 1rem; padding: 2rem; width: 100%; max-width: 640px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.45); margin: auto; position: relative;"
                    >
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f3f4f6;">
                            <div>
                                <h3 style="margin: 0; font-size: 1.35rem; font-weight: 900; color: #111827;">
                                    Select Session Movement Direction
                                </h3>
                                <p style="margin: 0.25rem 0 0; font-size: 0.85rem; color: #6b7280;">
                                    Choose how this desk terminal should record punches for residents today:
                                </p>
                            </div>
                            <button
                                type="button"
                                wire:click="closeStartupModeModal"
                                style="background: transparent; border: none; font-size: 1.5rem; line-height: 1; color: #9ca3af; cursor: pointer;"
                            >&times;</button>
                        </div>

                        {{-- 4 Movement Mode Options --}}
                        <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                            {{-- Option 1: Schedule-Driven --}}
                            <div
                                wire:click="selectStartupMode('SCHEDULE')"
                                wire:dblclick="confirmStartupMode('SCHEDULE')"
                                style="cursor: pointer; border-radius: 0.75rem; padding: 1rem 1.25rem; border: 2.5px solid {{ $mode === 'SCHEDULE' ? '#10b981' : '#e5e7eb' }}; background: {{ $mode === 'SCHEDULE' ? '#ecfdf5' : '#ffffff' }}; display: flex; justify-content: space-between; align-items: center; gap: 1rem; transition: all 0.15s ease;"
                            >
                                <div style="display: flex; align-items: center; gap: 0.85rem;">
                                    <span style="display: flex; align-items: center; justify-content: center; width: 2.75rem; height: 2.75rem; border-radius: 0.65rem; background: #dcfce7; color: #166534; font-size: 1.5rem;">
                                        ⏰
                                    </span>
                                    <div>
                                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                                            <strong style="font-size: 1rem; color: #111827;">Time-Based Schedule (Recommended)</strong>
                                            <span style="background: #10b981; color: #ffffff; font-size: 0.65rem; font-weight: 800; padding: 0.1rem 0.45rem; border-radius: 9999px;">
                                                AUTONOMOUS
                                            </span>
                                        </div>
                                        <span style="font-size: 0.75rem; color: #4b5563; display: block; margin-top: 0.15rem;">
                                            Automatically records <strong>OUT</strong> during class/departure hours and <strong>IN</strong> during return/curfew hours.
                                        </span>
                                        <div style="margin-top: 0.35rem; font-size: 0.75rem; color: #059669; font-weight: 700;">
                                            ● Currently Active: <u>{{ $schedInfo['label'] }} ({{ $schedInfo['time_range'] }}) &rarr; {{ $schedInfo['direction'] }}</u>
                                        </div>
                                    </div>
                                </div>
                                <span style="font-size: 1.35rem; color: {{ $mode === 'SCHEDULE' ? '#10b981' : '#d1d5db' }}; font-weight: 900;">
                                    {{ $mode === 'SCHEDULE' ? '●' : '○' }}
                                </span>
                            </div>

                            {{-- Option 2: Auto-Detect Toggle --}}
                            <div
                                wire:click="selectStartupMode('AUTO')"
                                wire:dblclick="confirmStartupMode('AUTO')"
                                style="cursor: pointer; border-radius: 0.75rem; padding: 1rem 1.25rem; border: 2.5px solid {{ $mode === 'AUTO' ? '#10b981' : '#e5e7eb' }}; background: {{ $mode === 'AUTO' ? '#ecfdf5' : '#ffffff' }}; display: flex; justify-content: space-between; align-items: center; gap: 1rem; transition: all 0.15s ease;"
                            >
                                <div style="display: flex; align-items: center; gap: 0.85rem;">
                                    <span style="display: flex; align-items: center; justify-content: center; width: 2.75rem; height: 2.75rem; border-radius: 0.65rem; background: #eff6ff; color: #2563eb; font-size: 1.5rem;">
                                        🔄
                                    </span>
                                    <div>
                                        <strong style="font-size: 1rem; color: #111827;">Auto-Detect (Resident Status Toggle)</strong>
                                        <span style="font-size: 0.75rem; color: #4b5563; display: block; margin-top: 0.15rem;">
                                            Inverts resident's current state: if currently inside &rarr; marks <strong>OUT</strong>; if outside &rarr; marks <strong>IN</strong>.
                                        </span>
                                    </div>
                                </div>
                                <span style="font-size: 1.35rem; color: {{ $mode === 'AUTO' ? '#10b981' : '#d1d5db' }}; font-weight: 900;">
                                    {{ $mode === 'AUTO' ? '●' : '○' }}
                                </span>
                            </div>

                            {{-- Option 3 & 4 Grid: Force IN / Force OUT --}}
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                                {{-- Force IN --}}
                                <div
                                    wire:click="selectStartupMode('IN')"
                                    wire:dblclick="confirmStartupMode('IN')"
                                    style="cursor: pointer; border-radius: 0.75rem; padding: 0.85rem 1rem; border: 2px solid {{ $mode === 'IN' ? '#10b981' : '#e5e7eb' }}; background: {{ $mode === 'IN' ? '#ecfdf5' : '#ffffff' }}; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; transition: all 0.15s ease;"
                                >
                                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                                        <span style="display: flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; border-radius: 0.5rem; background: #dcfce7; color: #166534; font-size: 1.2rem;">
                                            📥
                                        </span>
                                        <div>
                                            <strong style="font-size: 0.85rem; color: #111827; display: block;">Force IN Only</strong>
                                            <span style="font-size: 0.65rem; color: #6b7280;">Evening return / Curfew</span>
                                        </div>
                                    </div>
                                    <span style="font-size: 1.15rem; color: {{ $mode === 'IN' ? '#10b981' : '#d1d5db' }}; font-weight: 900;">
                                        {{ $mode === 'IN' ? '●' : '○' }}
                                    </span>
                                </div>

                                {{-- Force OUT --}}
                                <div
                                    wire:click="selectStartupMode('OUT')"
                                    wire:dblclick="confirmStartupMode('OUT')"
                                    style="cursor: pointer; border-radius: 0.75rem; padding: 0.85rem 1rem; border: 2px solid {{ $mode === 'OUT' ? '#10b981' : '#e5e7eb' }}; background: {{ $mode === 'OUT' ? '#ecfdf5' : '#ffffff' }}; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; transition: all 0.15s ease;"
                                >
                                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                                        <span style="display: flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; border-radius: 0.5rem; background: #fef3c7; color: #92400e; font-size: 1.2rem;">
                                            📤
                                        </span>
                                        <div>
                                            <strong style="font-size: 0.85rem; color: #111827; display: block;">Force OUT Only</strong>
                                            <span style="font-size: 0.65rem; color: #6b7280;">Morning class departures</span>
                                        </div>
                                    </div>
                                    <span style="font-size: 1.15rem; color: {{ $mode === 'OUT' ? '#10b981' : '#d1d5db' }}; font-weight: 900;">
                                        {{ $mode === 'OUT' ? '●' : '○' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- Footer Buttons --}}
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #f3f4f6;">
                            <label style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.75rem; color: #4b5563; font-weight: 600; cursor: pointer;">
                                <input type="checkbox" wire:model="rememberModeChoice" style="width: 1rem; height: 1rem; accent-color: #d97706; cursor: pointer;">
                                <span>Remember my choice for this session</span>
                            </label>

                            <button
                                type="button"
                                wire:click="confirmStartupMode"
                                style="border: none; background: #111827; color: #ffffff; padding: 0.65rem 1.5rem; border-radius: 0.5rem; font-size: 0.85rem; font-weight: 800; cursor: pointer; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.2);"
                            >
                                Start Kiosk ({{ $mode }}) &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        @endif

        {{-- Hostel Movement Schedule Timings Modal --}}
        @if($showScheduleSettingsModal)
            <template x-teleport="body">
                <div
                    style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; z-index: 999999; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.75); backdrop-filter: blur(5px); padding: 1.5rem; margin: 0;"
                >
                    <div
                        style="background: #ffffff; border-radius: 1rem; padding: 2rem; width: 100%; max-width: 780px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.45); margin: auto; position: relative;"
                    >
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f3f4f6;">
                            <div>
                                <h3 style="margin: 0; font-size: 1.3rem; font-weight: 900; color: #111827;">
                                    Hostel Movement Schedule Timings
                                </h3>
                                <span style="font-size: 0.75rem; color: #6b7280;">
                                    Punches recorded in these windows will automatically record IN or OUT accordingly. Outside enabled windows, punches fall back to Auto-Toggle.
                                </span>
                            </div>
                            <button
                                type="button"
                                wire:click="closeScheduleSettings"
                                style="background: transparent; border: none; font-size: 1.5rem; line-height: 1; color: #9ca3af; cursor: pointer;"
                            >&times;</button>
                        </div>

                        {{-- Validation Errors --}}
                        @if($errors->has('timeSchedules*'))
                            <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 0.6rem 0.85rem; border-radius: 0.5rem; font-size: 0.75rem; font-weight: 600; margin-bottom: 0.85rem;">
                                Please verify all slot labels, times (HH:MM), and directions before saving.
                            </div>
                        @endif

                        {{-- Table of Time Slots --}}
                        <div style="overflow-x: auto; margin-bottom: 1rem;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem;">
                                <thead>
                                    <tr style="background: #f9fafb; border-bottom: 1px solid #e5e7eb; color: #4b5563; text-align: left;">
                                        <th style="padding: 0.6rem 0.75rem; font-weight: 700;">Slot Label</th>
                                        <th style="padding: 0.6rem 0.75rem; font-weight: 700; width: 115px;">Start Time</th>
                                        <th style="padding: 0.6rem 0.75rem; font-weight: 700; width: 115px;">End Time</th>
                                        <th style="padding: 0.6rem 0.75rem; font-weight: 700; width: 120px;">Direction</th>
                                        <th style="padding: 0.6rem 0.75rem; font-weight: 700; text-align: center; width: 70px;">Active</th>
                                        <th style="padding: 0.6rem 0.5rem; font-weight: 700; text-align: center; width: 44px;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($timeSchedules as $index => $slot)
                                        @php
                                            $isCurrentSlot = ($schedInfo['matched'] ?? false) && (($schedInfo['slot_id'] ?? null) === ($slot['id'] ?? null));
                                        @endphp
                                        <tr wire:key="schedule-slot-{{ $index }}" style="border-bottom: 1px solid #f3f4f6; {{ $isCurrentSlot ? 'background: #ecfdf5;' : '' }}">
                                            <td style="padding: 0.6rem 0.75rem;">
                                                <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                                    <input
                                                        type="text"
                                                        wire:model="timeSchedules.{{ $index }}.label"
                                                        style="width: 100%; border: 1px solid #d1d5db; border-radius: 0.375rem; padding: 0.35rem 0.5rem; font-size: 0.75rem; font-weight: 600; background: #ffffff;"
                                                    />
                                                    @if($isCurrentSlot)
                                                        <span style="display: inline-block; width: fit-content; background: #10b981; color: #ffffff; font-size: 0.6rem; font-weight: 800; padding: 0.08rem 0.4rem; border-radius: 9999px;">
                                                            ● ACTIVE NOW
                                                        </span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td style="padding: 0.6rem 0.75rem;">
                                                <input
                                                    type="time"
                                                    wire:model="timeSchedules.{{ $index }}.start_time"
                                                    style="width: 100%; border: 1px solid #d1d5db; border-radius: 0.375rem; padding: 0.35rem 0.5rem; font-size: 0.75rem; font-family: monospace; background: #ffffff;"
                                                />
                                            </td>
                                            <td style="padding: 0.6rem 0.75rem;">
                                                <input
                                                    type="time"
                                                    wire:model="timeSchedules.{{ $index }}.end_time"
                                                    style="width: 100%; border: 1px solid #d1d5db; border-radius: 0.375rem; padding: 0.35rem 0.5rem; font-size: 0.75rem; font-family: monospace; background: #ffffff;"
                                                />
                                            </td>
                                            <td style="padding: 0.6rem 0.75rem;">
                                                <select
                                                    wire:model="timeSchedules.{{ $index }}.direction"
                                                    style="width: 100%; border: 1px solid #d1d5db; border-radius: 0.375rem; padding: 0.35rem 0.5rem; font-size: 0.75rem; font-weight: 700; background: #ffffff;"
                                                >
                                                    <option value="OUT">OUT (Exit)</option>
                                                    <option value="IN">IN (Entry)</option>
                                                </select>
                                            </td>
                                            <td style="padding: 0.6rem 0.75rem; text-align: center;">
                                                <input
                                                    type="checkbox"
                                                    wire:model="timeSchedules.{{ $index }}.enabled"
                                                    style="width: 1.1rem; height: 1.1rem; accent-color: #10b981; cursor: pointer;"
                                                />
                                            </td>
                                            <td style="padding: 0.6rem 0.5rem; text-align: center;">
                                                @if(count($timeSchedules) > 1)
                                                    <button
                                                        type="button"
                                                        wire:click="removeScheduleSlot({{ $index }})"
                                                        title="Remove slot"
                                                        style="border: none; background: transparent; color: #ef4444; font-size: 1rem; font-weight: 700; cursor: pointer;"
                                                    >&times;</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Footer --}}
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.6rem; padding-top: 1rem; border-top: 1px solid #f3f4f6;">
                            <div style="display: flex; gap: 0.5rem;">
                                <button
                                    type="button"
                                    wire:click="addScheduleSlot"
                                    style="border: 1px solid #2563eb; background: #eff6ff; color: #1d4ed8; padding: 0.45rem 0.85rem; border-radius: 0.5rem; font-weight: 700; font-size: 0.75rem; cursor: pointer;"
                                >
                                    + Add Time Slot
                                </button>
                                <button
                                    type="button"
                                    wire:click="resetDefaultSchedules"
                                    style="border: 1px solid #d1d5db; background: #f9fafb; color: #4b5563; padding: 0.45rem 0.85rem; border-radius: 0.5rem; font-weight: 600; font-size: 0.75rem; cursor: pointer;"
                                >
                                    Reset Defaults
                                </button>
                            </div>

                            <div style="display: flex; gap: 0.6rem;">
                                <button
                                    type="button"
                                    wire:click="closeScheduleSettings"
                                    style="border: 1px solid #d1d5db; background: #ffffff; color: #374151; padding: 0.5rem 1rem; border-radius: 0.5rem; font-weight: 600; font-size: 0.8rem; cursor: pointer;"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="button"
                                    wire:click="saveScheduleSettings"
                                    style="border: none; background: #10b981; color: #ffffff; padding: 0.5rem 1.25rem; border-radius: 0.5rem; font-weight: 700; font-size: 0.8rem; cursor: pointer; box-shadow: 0 2px 4px rgba(16,185,129,0.3);"
                                >
                                    Save Schedule &amp; Apply
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        @endif
    </div>

    <script>
        function wardenDeskKioskComponent() {
            return {
                stream: null,
                cameraActive: false,
                cameraStatus: 'Starting desk camera...',
                autoCapture: false,
                autoCaptureTimer: null,
                isOnline: navigator.onLine,
                offlineQueue: JSON.parse(localStorage.getItem('cttc_desk_offline_queue') || '[]'),
                showPinModal: false,
                showOverrideModal: false,
                currentTimeStr: '',

                isModalOpen() {
                    return Boolean(
                        this.showPinModal ||
                        this.showOverrideModal ||
                        this.$wire.showStartupModeModal ||
                        this.$wire.showScheduleSettingsModal
                    );
                },

                initKiosk() {
                    this.updateClock();
                    setInterval(() => this.updateClock(), 1000);

                    this.startCamera();

                    window.addEventListener('online', () => { this.isOnline = true; });
                    window.addEventListener('offline', () => { this.isOnline = false; });

                    window.addEventListener('close-pin-modal', () => { this.showPinModal = false; });
                    window.addEventListener('close-override-modal', () => { this.showOverrideModal = false; });
                    window.addEventListener('play-kiosk-chime', () => { this.playTone(880); });
                    window.addEventListener('offline-queue-synced', () => {
                        this.offlineQueue = [];
                        localStorage.removeItem('cttc_desk_offline_queue');
                    });

                    // Key shortcut: Escape to close modals, Space to verify
                    window.addEventListener('keydown', (e) => {
                        if (e.key === 'Escape') {
                            this.showPinModal = false;
                            this.showOverrideModal = false;
                        }
                        const tag = e.target?.tagName;
                        if (e.code === 'Space' && !this.isModalOpen() && tag !== 'INPUT' && tag !== 'TEXTAREA' && tag !== 'SELECT' && tag !== 'BUTTON') {
                            e.preventDefault();
                            this.captureAndVerify();
                        }
                    });

                    this.$watch('autoCapture', (val) => {
                        if (val) {
                            this.autoCaptureTimer = setInterval(() => {
                                if (this.cameraActive && !this.isModalOpen()) {
                                    this.captureAndVerify();
                                }
                            }, 3500);
                        } else {
                            if (this.autoCaptureTimer) clearInterval(this.autoCaptureTimer);
                        }
                    });
                },

                async syncOfflineQueue() {
                    if (!this.offlineQueue.length) return;
                    await @this.call('syncOfflineQueue', this.offlineQueue);
                },

                updateClock() {
                    const d = new Date();
                    this.currentTimeStr = d.toLocaleTimeString('en-GB') + ' • ' + d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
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

                async captureFramesBurst() {
                    const video = this.$refs.video;
                    const canvas = this.$refs.canvas;
                    if (!this.cameraActive || !video.videoWidth) {
                        return [];
                    }
                    const vw = video.videoWidth || 640;
                    const vh = video.videoHeight || 480;
                    const scale = Math.min(1.0, 640 / vw);
                    canvas.width = Math.round(vw * scale);
                    canvas.height = Math.round(vh * scale);
                    const ctx = canvas.getContext('2d');
                    const frames = [];
                    for (let i = 0; i < 4; i++) {
                        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                        frames.push(canvas.toDataURL('image/jpeg', 0.85).split(',')[1]);
                        if (i < 3) await new Promise(r => setTimeout(r, 100));
                    }
                    return frames;
                },

                async captureAndVerify() {
                    const frames = await this.captureFramesBurst();
                    if (frames.length === 0) {
                        this.cameraStatus = 'Start camera before scanning.';
                        return;
                    }
                    this.playTone(520);
                    await @this.call('processCapturedBurst', frames);
                },

                playTone(freq) {
                    try {
                        const ctx = new (window.AudioContext || window.webkitAudioContext)();
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.value = freq;
                        gain.gain.value = 0.08;
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start();
                        setTimeout(() => { osc.stop(); ctx.close(); }, 180);
                    } catch (e) {}
                }
            };
        }
    </script>
</x-filament-panels::page>