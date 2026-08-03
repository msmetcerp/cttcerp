<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Lab Status - CTTC ERP</title>
    <link rel="icon" type="image/png" href="{{ asset('images/cttc_logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #000;
            color: #fff;
            font-family: 'Roboto Condensed', sans-serif;
            overflow: hidden;
        }
        .section-title {
            color: #ffd700;
            font-size: 1.8rem;
            font-weight: 700;
            text-align: center;
            padding: 1.25rem 8.5rem 1.25rem 0.5rem;
            background: #111;
            border-bottom: 2px solid #ffd700;
            position: relative;
            flex-shrink: 0;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }
        .section-title img {
            width: 32px;
            height: 32px;
            object-contain;
        }
        .centre-column {
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .centre-column-scroll {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        .centre-column-scroll::-webkit-scrollbar { display: none; }
        .lab-card {
            border-bottom: 1px solid #222;
            padding: 1.25rem;
            transition: all 0.3s;
        }
        .lab-card.running {
            background: #1a0f00;
            border-left: 5px solid #ff0000;
        }
        .lab-card.from-form {
            background: #000d1a;
            border-left: 5px solid #0099ff;
        }
        .lab-card.available {
            border-left: 5px solid #444;
            background: #111;
            opacity: 0.6;
        }
        .room-name {
            font-size: 1.5rem;
            font-weight: 700;
            color: #ffd700;
            margin-bottom: 0.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .status-badge {
            font-size: 0.75rem;
            padding: 2px 8px;
            border-radius: 4px;
            text-transform: uppercase;
        }
        .status-running { background: #ff0000; color: #fff; animation: pulse 2s infinite; }
        .status-form { background: #ff0000; color: #fff; animation: pulse 1s infinite; }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.6; }
            100% { opacity: 1; }
        }
        .subject-name {
            font-size: 1.1rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 5px;
        }
        .details {
            color: #888;
            font-size: 0.85rem;
        }
        .column-border {
            border-right: 1px solid #333;
        }
        .entry-divider {
            border-top: 1px dashed #333;
            margin: 10px 0;
        }
        .choose-centre-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            display: inline-block;
            padding: 6px 12px;
            background: #000;
            border: 1px solid #ffd700;
            color: #ffd700;
            font-size: 0.7rem;
            font-weight: 700;
            text-decoration: none;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            white-space: nowrap;
            z-index: 20;
        }
        .choose-centre-btn:hover {
            background: #ffd700;
            color: #000;
        }
    </style>
</head>
<body>
    <div
        class="grid grid-cols-{{ max($centers->count(), 1) }} h-screen overflow-x-auto min-w-[1200px] lg:min-w-0"
        data-selected-centres="{{ implode(',', ($selectedIds ?? []) !== [] ? $selectedIds : $centers->pluck('id')->all()) }}"
    >
        @forelse($centers as $centre)
            <div
                class="centre-column {{ !$loop->last ? 'column-border' : '' }}"
                id="col-{{ $centre->id }}"
                data-centre-id="{{ $centre->id }}"
                data-is-last="{{ $loop->last ? '1' : '0' }}"
            >
                @include('public.partials.announcement_column', [
                    'centre' => $centre,
                    'dataByCentre' => $dataByCentre,
                    'showChooseButton' => $loop->last,
                    'selectedIds' => $selectedIds ?? $centers->pluck('id')->all(),
                ])
            </div>
        @empty
            <div class="flex flex-col items-center justify-center h-screen text-zinc-500 gap-4 px-6 text-center">
                <p>No centres to display. Choose buildings first.</p>
                <a href="{{ route('public.announcements', ['choose' => 1]) }}" class="text-yellow-500 underline">Choose centre</a>
            </div>
        @endforelse
    </div>

    <script>
        async function refreshCentreData(column) {
            const centreId = column.getAttribute('data-centre-id');
            const selected = column.closest('[data-selected-centres]')?.dataset.selectedCentres || '';
            const params = new URLSearchParams({
                centre_id: centreId,
                is_last: column.dataset.isLast === '1' ? '1' : '0',
            });
            if (selected) {
                params.set('centres', selected);
            }
            try {
                const response = await fetch(`?${params.toString()}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                if (response.ok) {
                    const html = await response.text();
                    column.innerHTML = html;
                    return true;
                }
            } catch (error) {
                console.error('Failed to refresh data for centre', centreId, error);
            }
            return false;
        }

        function initIndependentScroll() {
            const delayStart = 4000;
            const pauseAtBottom = 2000;
            
            document.querySelectorAll('.centre-column').forEach(column => {
                let currentScroll = 0;
                let isPaused = false;
                let isManuallyPaused = false;

                const getScrollEl = () => column.querySelector('.centre-column-scroll') || column;
                
                column.style.cursor = 'pointer';
                
                column.addEventListener('click', (event) => {
                    if (event.target.closest('a')) {
                        return;
                    }
                    isManuallyPaused = !isManuallyPaused;
                    if (isManuallyPaused) {
                        column.style.outline = '2px solid rgba(255, 215, 0, 0.5)';
                    } else {
                        column.style.outline = 'none';
                        currentScroll = getScrollEl().scrollTop;
                    }
                });

                const getScrollStep = () => {
                    const scrollEl = getScrollEl();
                    const maxScroll = scrollEl.scrollHeight - scrollEl.clientHeight;
                    return 0.7 + (maxScroll / 2500);
                };

                let scrollStep = getScrollStep();
                
                const scrollFunc = async () => {
                    const scrollEl = getScrollEl();

                    if (isManuallyPaused) {
                        currentScroll = scrollEl.scrollTop;
                        return;
                    }
                    if (isPaused) return;
                    
                    const maxScroll = scrollEl.scrollHeight - scrollEl.clientHeight;
                    
                    if (maxScroll <= 0) {
                        isPaused = true;
                        setTimeout(async () => {
                            await refreshCentreData(column);
                            isPaused = false;
                        }, 10000);
                        return;
                    }

                    if (currentScroll >= maxScroll) {
                        isPaused = true;
                        setTimeout(async () => {
                            await refreshCentreData(column);
                            scrollStep = getScrollStep();
                            currentScroll = 0;
                            getScrollEl().scrollTo({ top: 0, behavior: 'smooth' });
                            setTimeout(() => { isPaused = false; }, 2000);
                        }, pauseAtBottom);
                        return;
                    }
                    currentScroll += scrollStep;
                    scrollEl.scrollTo({ top: currentScroll, behavior: 'auto' });
                };
                setTimeout(() => { setInterval(scrollFunc, 30); }, delayStart);
            });
        }
        window.onload = initIndependentScroll;
    </script>
</body>
</html>
