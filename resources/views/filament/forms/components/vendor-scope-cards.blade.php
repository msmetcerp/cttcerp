@php
    $fieldWrapperView = $getFieldWrapperView();
    $statePath = $getStatePath();
    $rawState = $getState();
    if (is_string($rawState) || is_numeric($rawState)) {
        $selected = [(string) $rawState];
    } elseif (is_array($rawState) && $rawState !== []) {
        $selected = array_map(strval(...), array_values($rawState));
    } else {
        $selected = ['all'];
    }
    // Normalize: "all" is exclusive in the form value.
    if (in_array('all', $selected, true)) {
        $selected = ['all'];
    }

    $helperText = $helperText ?? '';
    $isDisabled = $isDisabled();

    $cardsForJs = collect($cards ?? [])->map(function (array $card): array {
        $title = (string) ($card['title'] ?? '');
        $subtitle = (string) ($card['subtitle'] ?? '');
        $initials = \Illuminate\Support\Str::of($title)
            ->trim()
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn ($part) => \Illuminate\Support\Str::substr($part, 0, 1))
            ->implode('');

        return [
            'value' => (string) ($card['value'] ?? ''),
            'title' => $title,
            'subtitle' => $subtitle,
            'logo_url' => $card['logo_url'] ?? null,
            'is_all' => (bool) ($card['is_all'] ?? false),
            'initials' => $initials !== '' ? strtoupper($initials) : 'V',
            'search_text' => strtolower(trim($title.' '.$subtitle)),
            'has_records' => (bool) preg_match('/\b([1-9]\d*)\b/', $subtitle),
        ];
    })->values()->all();

    $allVendorsIconHtml = \Illuminate\Support\Facades\Blade::render(
        '<x-filament::icon icon="heroicon-o-building-office-2" />'
    );

    $titleMap = collect($cardsForJs)->mapWithKeys(
        fn (array $card): array => [$card['value'] => $card['title']]
    )->all();
@endphp

<style>
    .sga-vendor-scope-picker { width: 100%; }

    .sga-vendor-scope-picker__help {
        margin: 0 0 0.85rem;
        font-size: 0.875rem;
        line-height: 1.4;
        color: rgb(107, 114, 128);
    }

    .sga-vendor-scope-picker__toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 0.65rem;
        margin-bottom: 0.9rem;
        align-items: stretch;
    }

    .sga-vendor-scope-picker__search {
        position: relative;
        flex: 1 1 14rem;
        min-width: 12rem;
    }

    .sga-vendor-scope-picker__search-icon {
        position: absolute;
        top: 50%;
        left: 0.75rem;
        width: 1rem;
        height: 1rem;
        transform: translateY(-50%);
        color: rgb(156, 163, 175);
        pointer-events: none;
    }

    .sga-vendor-scope-picker__search input,
    .sga-vendor-scope-picker__filter select {
        width: 100%;
        height: 2.5rem;
        border: 1px solid rgb(209, 213, 219);
        border-radius: 0.65rem;
        background: #fff;
        color: rgb(17, 24, 39);
        font-size: 0.875rem;
        outline: none;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .sga-vendor-scope-picker__search input { padding: 0 0.85rem 0 2.35rem; }

    .sga-vendor-scope-picker__search input:focus,
    .sga-vendor-scope-picker__filter select:focus {
        border-color: rgb(var(--primary-500));
        box-shadow: 0 0 0 3px color-mix(in srgb, rgb(var(--primary-500)) 20%, transparent);
    }

    .sga-vendor-scope-picker__filter {
        flex: 0 1 11rem;
        min-width: 10rem;
    }

    .sga-vendor-scope-picker__filter select {
        padding: 0 0.75rem;
        cursor: pointer;
    }

    .sga-vendor-scope-picker__meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.75rem;
        font-size: 0.8rem;
        color: rgb(107, 114, 128);
    }

    .sga-vendor-scope-picker__selected-label {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.25rem 0.6rem;
        border-radius: 999px;
        background: color-mix(in srgb, #16a34a 14%, transparent);
        color: #15803d;
        font-weight: 600;
        max-width: min(100%, 28rem);
    }

    .sga-vendor-scope-picker__selected-label span.sga-sel-text {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .sga-vendor-scope-picker__grid {
        display: grid;
        grid-template-columns: repeat(1, minmax(0, 1fr));
        gap: 0.875rem;
        max-height: min(52vh, 28rem);
        overflow: auto;
        padding: 0.15rem 0.15rem 0.35rem;
    }

    @@media (min-width: 640px) {
        .sga-vendor-scope-picker__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @@media (min-width: 1024px) {
        .sga-vendor-scope-picker__grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }

    .sga-vendor-scope-card {
        position: relative;
        display: flex;
        flex-direction: column;
        margin: 0;
        padding: 1rem;
        border: 1.5px solid rgb(229, 231, 235);
        border-radius: 0.85rem;
        background: #fff;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06);
        cursor: pointer;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease, transform 0.15s ease;
        min-height: 9.75rem;
        overflow: hidden;
        user-select: none;
        text-align: left;
        width: 100%;
    }

    .sga-vendor-scope-card:hover {
        border-color: color-mix(in srgb, rgb(var(--primary-500)) 50%, rgb(209, 213, 219));
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
        transform: translateY(-1px);
    }

    .sga-vendor-scope-card.is-selected {
        border-color: #16a34a;
        background: color-mix(in srgb, #16a34a 8%, #fff);
        box-shadow: 0 0 0 2px color-mix(in srgb, #16a34a 28%, transparent),
            0 8px 18px rgba(22, 163, 74, 0.12);
    }

    .sga-vendor-scope-card.is-disabled {
        pointer-events: none;
        opacity: 0.55;
    }

    .sga-vendor-scope-card__input {
        position: absolute;
        opacity: 0;
        width: 1px;
        height: 1px;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        pointer-events: none;
    }

    .sga-vendor-scope-card__top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.65rem;
        min-height: 1.75rem;
    }

    .sga-vendor-scope-card__badge {
        display: none;
        align-items: center;
        gap: 0.3rem;
        height: 1.75rem;
        padding: 0 0.7rem;
        border-radius: 0.45rem;
        background: #16a34a;
        color: #fff;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.01em;
        box-shadow: 0 1px 2px rgba(22, 163, 74, 0.35);
        border: 1px solid #15803d;
        line-height: 1;
        white-space: nowrap;
    }

    .sga-vendor-scope-card__badge svg {
        width: 0.85rem;
        height: 0.85rem;
        flex-shrink: 0;
    }

    .sga-vendor-scope-card.is-selected .sga-vendor-scope-card__badge {
        display: inline-flex;
    }

    .sga-vendor-scope-card__checkbox {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 1.35rem;
        height: 1.35rem;
        border: 2px solid rgb(156, 163, 175);
        border-radius: 0.35rem;
        background: #fff;
        color: transparent;
        flex-shrink: 0;
        margin-left: auto;
        transition: all 0.12s ease;
    }

    .sga-vendor-scope-card__checkbox svg {
        width: 0.95rem;
        height: 0.95rem;
    }

    .sga-vendor-scope-card.is-selected .sga-vendor-scope-card__checkbox {
        border-color: #16a34a;
        background: #16a34a;
        color: #fff;
        box-shadow: 0 0 0 3px color-mix(in srgb, #16a34a 22%, transparent);
    }

    .sga-vendor-scope-card__logo-wrap {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 4.1rem;
        margin-bottom: 0.7rem;
        padding: 0.45rem;
        border-radius: 0.65rem;
        background: rgb(249, 250, 251);
        overflow: hidden;
    }

    .sga-vendor-scope-card.is-selected .sga-vendor-scope-card__logo-wrap {
        background: color-mix(in srgb, #16a34a 10%, rgb(249, 250, 251));
    }

    .sga-vendor-scope-card__logo {
        display: block;
        width: auto;
        max-width: 100%;
        height: auto;
        max-height: 3.1rem;
        object-fit: contain;
    }

    .sga-vendor-scope-card__icon,
    .sga-vendor-scope-card__initials {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 3rem;
        height: 3rem;
        border-radius: 9999px;
        flex-shrink: 0;
    }

    .sga-vendor-scope-card__icon {
        background: color-mix(in srgb, rgb(var(--primary-500)) 12%, transparent);
        color: rgb(var(--primary-600));
    }

    .sga-vendor-scope-card__icon svg {
        width: 1.65rem;
        height: 1.65rem;
    }

    .sga-vendor-scope-card__initials {
        background: rgb(229, 231, 235);
        color: rgb(75, 85, 99);
        font-size: 0.875rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .sga-vendor-scope-card__body { text-align: center; min-height: 3rem; }

    .sga-vendor-scope-card__title {
        margin: 0;
        font-size: 0.9rem;
        font-weight: 600;
        line-height: 1.3;
        color: rgb(17, 24, 39);
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .sga-vendor-scope-card__subtitle {
        margin: 0.3rem 0 0;
        font-size: 0.75rem;
        line-height: 1.35;
        color: rgb(107, 114, 128);
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .sga-vendor-scope-picker__empty {
        grid-column: 1 / -1;
        padding: 1.5rem 1rem;
        text-align: center;
        border: 1px dashed rgb(209, 213, 219);
        border-radius: 0.75rem;
        color: rgb(107, 114, 128);
        font-size: 0.875rem;
        background: rgb(249, 250, 251);
    }

    .dark .sga-vendor-scope-picker__help,
    .fi-dark .sga-vendor-scope-picker__help,
    .dark .sga-vendor-scope-picker__meta,
    .fi-dark .sga-vendor-scope-picker__meta { color: rgb(156, 163, 175); }

    .dark .sga-vendor-scope-picker__search input,
    .fi-dark .sga-vendor-scope-picker__search input,
    .dark .sga-vendor-scope-picker__filter select,
    .fi-dark .sga-vendor-scope-picker__filter select {
        background: rgb(17, 24, 39);
        border-color: rgb(55, 65, 81);
        color: #fff;
    }

    .dark .sga-vendor-scope-card,
    .fi-dark .sga-vendor-scope-card {
        background: rgb(17, 24, 39);
        border-color: rgb(55, 65, 81);
    }

    .dark .sga-vendor-scope-card.is-selected,
    .fi-dark .sga-vendor-scope-card.is-selected {
        background: color-mix(in srgb, #16a34a 18%, rgb(17, 24, 39));
        border-color: #22c55e;
    }

    .dark .sga-vendor-scope-card__logo-wrap,
    .fi-dark .sga-vendor-scope-card__logo-wrap,
    .dark .sga-vendor-scope-picker__empty,
    .fi-dark .sga-vendor-scope-picker__empty { background: rgb(31, 41, 55); }

    .dark .sga-vendor-scope-card__title,
    .fi-dark .sga-vendor-scope-card__title { color: #fff; }

    .dark .sga-vendor-scope-card__subtitle,
    .fi-dark .sga-vendor-scope-card__subtitle { color: rgb(156, 163, 175); }

    .dark .sga-vendor-scope-card__checkbox,
    .fi-dark .sga-vendor-scope-card__checkbox {
        background: rgb(17, 24, 39);
        border-color: rgb(107, 114, 128);
    }

    .dark .sga-vendor-scope-card.is-selected .sga-vendor-scope-card__checkbox,
    .fi-dark .sga-vendor-scope-card.is-selected .sga-vendor-scope-card__checkbox {
        border-color: #22c55e;
        background: #16a34a;
        color: #fff;
    }

    .dark .sga-vendor-scope-card.is-selected .sga-vendor-scope-card__badge,
    .fi-dark .sga-vendor-scope-card.is-selected .sga-vendor-scope-card__badge {
        background: #16a34a;
        border-color: #15803d;
        color: #fff;
    }

    .dark .sga-vendor-scope-card__initials,
    .fi-dark .sga-vendor-scope-card__initials {
        background: rgb(55, 65, 81);
        color: rgb(209, 213, 219);
    }

    .dark .sga-vendor-scope-picker__selected-label,
    .fi-dark .sga-vendor-scope-picker__selected-label { color: #4ade80; }
</style>

@php
    $titleMapJson = \Illuminate\Support\Js::from($titleMap);
    $selectedJson = \Illuminate\Support\Js::from(array_values($selected));
@endphp

<x-dynamic-component :component="$fieldWrapperView" :field="$field">
    <div
        class="sga-vendor-scope-picker"
        wire:ignore.self
        x-data="{
            search: '',
            filter: 'all',
            selected: {{ $selectedJson }},
            titles: {{ $titleMapJson }},
            statePath: @js($statePath),
            disabled: @js($isDisabled),
            cardMatches(el) {
                const q = this.search.trim().toLowerCase()
                const text = el.dataset.search || ''
                const isAll = el.dataset.isAll === '1'
                const hasRecords = el.dataset.hasRecords === '1'
                if (q && !text.includes(q)) return false
                if (this.filter === 'vendors' && isAll) return false
                if (this.filter === 'all_option' && !isAll) return false
                if (this.filter === 'with_records' && (isAll || !hasRecords)) return false
                if (this.filter === 'empty' && (isAll || hasRecords)) return false
                return true
            },
            get visibleCount() {
                return Array.from(this.$root.querySelectorAll('[data-vendor-card]'))
                    .filter((el) => this.cardMatches(el)).length
            },
            get totalCount() {
                return this.$root.querySelectorAll('[data-vendor-card]').length
            },
            get selectedTitle() {
                if (!this.selected.length) return 'None'
                if (this.selected.includes('all')) return this.titles['all'] || 'All vendors'
                const labels = this.selected
                    .map((v) => this.titles[v])
                    .filter(Boolean)
                if (!labels.length) return this.selected.length + ' selected'
                if (labels.length <= 2) return labels.join(', ')
                return labels[0] + ', ' + labels[1] + ' +' + (labels.length - 2) + ' more'
            },
            isChecked(value) {
                return this.selected.map(String).includes(String(value))
            },
            syncWire() {
                $wire.set(this.statePath, this.selected.slice())
            },
            toggle(value, isAll) {
                if (this.disabled) return
                value = String(value)

                if (isAll) {
                    // Exclusive: only All vendors
                    this.selected = ['all']
                    this.syncWire()
                    return
                }

                // Selecting a vendor drops “all”
                let next = this.selected.map(String).filter((v) => v !== 'all')

                if (next.includes(value)) {
                    next = next.filter((v) => v !== value)
                } else {
                    next.push(value)
                }

                // Always keep at least one selection
                if (!next.length) {
                    next = ['all']
                }

                this.selected = next
                this.syncWire()
            }
        }"
    >
        @if (filled($helperText))
            <p class="sga-vendor-scope-picker__help">{{ $helperText }}</p>
        @endif

        <div class="sga-vendor-scope-picker__toolbar">
            <div class="sga-vendor-scope-picker__search">
                <svg class="sga-vendor-scope-picker__search-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                </svg>
                <input
                    type="search"
                    x-model="search"
                    placeholder="Search vendor name…"
                    autocomplete="off"
                    x-on:keydown.enter.prevent
                >
            </div>

            <div class="sga-vendor-scope-picker__filter">
                <select x-model="filter" aria-label="Filter vendors">
                    <option value="all">All options</option>
                    <option value="all_option">All vendors only</option>
                    <option value="vendors">Vendors only</option>
                    <option value="with_records">With records</option>
                    <option value="empty">No records</option>
                </select>
            </div>
        </div>

        <div class="sga-vendor-scope-picker__meta">
            <div>
                <span x-text="visibleCount"></span>
                of
                <span x-text="totalCount"></span>
                shown ·
                <strong x-text="selected.includes('all') ? 'all' : selected.length"></strong>
                selected
            </div>
            <div class="sga-vendor-scope-picker__selected-label">
                <span>Selected:</span>
                <span class="sga-sel-text" x-text="selectedTitle"></span>
            </div>
        </div>

        {{-- Form value is written via $wire.set on each toggle --}}

        <div class="sga-vendor-scope-picker__grid" role="group" aria-label="Select vendors">
            @forelse ($cardsForJs as $card)
                @php
                    $value = $card['value'];
                    $title = $card['title'];
                    $subtitle = $card['subtitle'];
                    $logoUrl = $card['logo_url'];
                    $isAll = $card['is_all'];
                    $initials = $card['initials'];
                    $searchText = $card['search_text'];
                    $hasRecords = $card['has_records'] ? '1' : '0';
                @endphp

                <div
                    class="sga-vendor-scope-card"
                    role="checkbox"
                    tabindex="0"
                    data-vendor-card
                    data-search="{{ e($searchText) }}"
                    data-is-all="{{ $isAll ? '1' : '0' }}"
                    data-has-records="{{ $hasRecords }}"
                    x-show="cardMatches($el)"
                    x-bind:class="{
                        'is-selected': isChecked(@js($value)),
                        'is-disabled': disabled,
                    }"
                    x-bind:aria-checked="isChecked(@js($value)) ? 'true' : 'false'"
                    x-on:click="toggle(@js($value), @js($isAll))"
                    x-on:keydown.enter.prevent="toggle(@js($value), @js($isAll))"
                    x-on:keydown.space.prevent="toggle(@js($value), @js($isAll))"
                >
                    <div class="sga-vendor-scope-card__top">
                        <span class="sga-vendor-scope-card__badge" x-show="isChecked(@js($value))" x-cloak>
                            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                            </svg>
                            Selected
                        </span>
                        <span class="sga-vendor-scope-card__checkbox" aria-hidden="true">
                            <svg viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    </div>

                    <div class="sga-vendor-scope-card__logo-wrap">
                        @if ($logoUrl)
                            <img
                                src="{{ $logoUrl }}"
                                alt=""
                                class="sga-vendor-scope-card__logo"
                                loading="lazy"
                                decoding="async"
                                x-on:error="$el.style.display='none'; $el.nextElementSibling && ($el.nextElementSibling.hidden = false)"
                            >
                            <div class="sga-vendor-scope-card__initials" hidden>{{ $initials }}</div>
                        @elseif ($isAll)
                            <div class="sga-vendor-scope-card__icon">
                                {!! $allVendorsIconHtml !!}
                            </div>
                        @else
                            <div class="sga-vendor-scope-card__initials">{{ $initials }}</div>
                        @endif
                    </div>

                    <div class="sga-vendor-scope-card__body">
                        <p class="sga-vendor-scope-card__title">{{ $title }}</p>
                        <p class="sga-vendor-scope-card__subtitle">{{ $subtitle }}</p>
                    </div>
                </div>
            @empty
                <div class="sga-vendor-scope-picker__empty">
                    No vendors available for your account.
                </div>
            @endforelse

            <div
                class="sga-vendor-scope-picker__empty"
                x-show="totalCount > 0 && visibleCount === 0"
                x-cloak
            >
                No vendors match your search or filter.
            </div>
        </div>
    </div>
</x-dynamic-component>
