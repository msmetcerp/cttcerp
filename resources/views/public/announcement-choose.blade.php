<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Choose Buildings - Live Lab Status</title>
    <link rel="icon" type="image/png" href="{{ asset('images/cttc_logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #000;
            color: #fff;
            font-family: 'Roboto Condensed', sans-serif;
            min-height: 100vh;
        }
        .page-title {
            color: #ffd700;
            font-size: clamp(1.5rem, 4vw, 2.25rem);
            font-weight: 700;
            text-align: center;
            padding: 1.5rem 1rem;
            background: #111;
            border-bottom: 2px solid #ffd700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }
        .page-title img {
            width: 40px;
            height: 40px;
            object-contain;
        }
        .centre-card {
            background: #111;
            border: 1px solid #333;
            border-left: 5px solid #444;
            padding: 1.25rem;
            transition: background 0.2s, border-color 0.2s;
            cursor: pointer;
            display: flex;
            align-items: flex-start;
            gap: 0.9rem;
            user-select: none;
        }
        .centre-card:has(input:checked) {
            background: #1a1500;
            border-color: #ffd700;
            border-left-color: #ffd700;
        }
        .centre-card:hover {
            border-color: #666;
        }
        .centre-card input {
            width: 1.25rem;
            height: 1.25rem;
            margin-top: 0.2rem;
            accent-color: #ffd700;
            flex-shrink: 0;
        }
        .centre-name {
            font-size: 1.25rem;
            font-weight: 700;
            color: #ffd700;
            margin-bottom: 0.25rem;
        }
        .centre-meta {
            color: #888;
            font-size: 0.9rem;
        }
        .hint {
            color: #666;
            text-align: center;
            font-size: 1rem;
            margin: 1.5rem 1rem 0.5rem;
        }
        .actions {
            position: sticky;
            bottom: 0;
            background: linear-gradient(transparent, #000 30%);
            padding: 2rem 1rem 1.5rem;
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            justify-content: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.85rem 1.5rem;
            font-weight: 700;
            font-size: 1rem;
            letter-spacing: 0.03em;
            border: none;
            cursor: pointer;
        }
        .btn-primary {
            background: #ffd700;
            color: #000;
        }
        .btn-primary:disabled {
            opacity: 0.35;
            cursor: not-allowed;
        }
        .btn-ghost {
            background: transparent;
            color: #888;
            border: 1px solid #333;
        }
        .btn-ghost:hover {
            color: #ffd700;
            border-color: #ffd700;
        }
    </style>
</head>
<body>
    <header class="page-title">
        <img src="{{ asset('images/cttc_logo.png') }}" alt="CTTC" />
        <span>CHOOSE BUILDINGS</span>
    </header>

    <p class="hint">Tick the centres you want as columns on the live board</p>

    <form method="GET" action="{{ route('public.announcements') }}" id="choose-form">
        <div class="max-w-4xl mx-auto px-4 py-6 grid gap-4 sm:grid-cols-2">
            @forelse ($centers as $centre)
                <label class="centre-card">
                    <input
                        type="checkbox"
                        name="centres[]"
                        value="{{ $centre->id }}"
                        @checked(in_array($centre->id, $selectedIds ?? [], true))
                    >
                    <span>
                        <span class="centre-name block">{{ strtoupper($centre->name) }}</span>
                        <span class="centre-meta">
                            @if ($centre->code)
                                <span>{{ $centre->code }}</span>
                            @endif
                            @if ($centre->city)
                                <span>@if ($centre->code) · @endif{{ $centre->city }}</span>
                            @endif
                        </span>
                    </span>
                </label>
            @empty
                <div class="sm:col-span-2 text-center text-zinc-500 py-16">
                    No centres are enabled for current announcements.
                </div>
            @endforelse
        </div>

        @if ($centers->isNotEmpty())
            <div class="actions">
                <button type="button" class="btn btn-ghost" id="select-all">Select all</button>
                <button type="button" class="btn btn-ghost" id="clear-all">Clear</button>
                <button type="submit" class="btn btn-primary" id="show-board" disabled>
                    Show selected columns
                </button>
            </div>
        @endif
    </form>

    <script>
        const form = document.getElementById('choose-form');
        const boxes = () => [...form.querySelectorAll('input[name="centres[]"]')];
        const submitBtn = document.getElementById('show-board');

        function sync() {
            const any = boxes().some(b => b.checked);
            if (submitBtn) submitBtn.disabled = !any;
        }

        boxes().forEach(b => b.addEventListener('change', sync));
        document.getElementById('select-all')?.addEventListener('click', () => {
            boxes().forEach(b => b.checked = true);
            sync();
        });
        document.getElementById('clear-all')?.addEventListener('click', () => {
            boxes().forEach(b => b.checked = false);
            sync();
        });
        sync();
    </script>
</body>
</html>
