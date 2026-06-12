<div
    class="sgw-board"
    wire:key="sgw-board-{{ $jobRole->id }}"
    x-data="sgwPools({ zoom: 1 })"
    x-init="init()"
    @sgw-pools-redraw.window="drawLinks()"
>
    <link rel="stylesheet" href="{{ asset('css/skill-gap-wiring.css') }}">

    <div class="sgw-board-header">
        <div class="sgw-board-intro">
            <h3 class="sgw-title">Skill wiring studio</h3>
            <p class="sgw-subtitle">
                Build <strong>{{ $jobRole->name }}</strong> as
                <strong>Job role → Category → Specific skill → Criteria</strong>.
                Job role is never linked directly to criteria.
            </p>
        </div>
        <div class="sgw-search-wrap">
            <input type="search" class="sgw-search" placeholder="Filter visible items..." wire:model.live.debounce.300ms="search">
        </div>
    </div>

    @if (session('wiring_message'))
        <div class="sgw-flash sgw-flash-success">{{ session('wiring_message') }}</div>
    @endif
    @if (session('wiring_error'))
        <div class="sgw-flash sgw-flash-error">{{ session('wiring_error') }}</div>
    @endif

    <div class="sgw-toolbar">
        <div class="sgw-zoom-controls">
            <button type="button" class="sgw-btn" @click="zoomIn()">+</button>
            <button type="button" class="sgw-btn" @click="zoomOut()">−</button>
            <button type="button" class="sgw-btn" @click="resetZoom()">1:1</button>
            <button type="button" class="sgw-btn" @click="fitZoom()">Fit</button>
        </div>
        <div class="sgw-zoom-readout" x-text="Math.round(zoom * 100) + '%'"></div>
        <div class="sgw-toolbar-meta">{{ $attachedCount }} criteria on this role</div>
    </div>

    <div class="sgw-pools-viewport" x-ref="viewport">
        <div class="sgw-pools-stage" x-ref="stage" :style="`transform: scale(${zoom}); transform-origin: top center;`">
            <svg class="sgw-pools-svg" x-ref="svg"></svg>

            <div class="sgw-pools-grid">
                {{-- Job role --}}
                <section class="sgw-pool sgw-pool-role">
                    <header class="sgw-pool-head">
                        <span>Job role</span>
                        <button type="button" class="sgw-add-btn" wire:click="openCategoryPicker" title="Add category">+</button>
                    </header>
                    <div class="sgw-pool-body">
                        <article class="sgw-card sgw-card-role is-active" data-sgw-node="role" id="sgw-node-role">
                            <div class="sgw-card-title">{{ $jobRole->name }}</div>
                            <div class="sgw-card-meta">{{ $roleCategories->count() }} categories · {{ $attachedCount }} criteria</div>
                        </article>
                        <p class="sgw-pool-hint">Use <strong>+</strong> to add a category to this role.</p>
                    </div>
                </section>

                {{-- Categories --}}
                <section class="sgw-pool sgw-pool-category">
                    <header class="sgw-pool-head">
                        <span>Categories</span>
                    </header>
                    <div class="sgw-pool-body">
                        @forelse($roleCategories as $category)
                            <article
                                class="sgw-card sgw-card-category {{ $expandedCategoryId === $category['id'] ? 'is-active' : '' }}"
                                data-sgw-node="category"
                                data-sgw-id="cat-{{ $category['id'] }}"
                                id="sgw-node-cat-{{ $category['id'] }}"
                                wire:click="selectCategory({{ $category['id'] }})"
                            >
                                <div class="sgw-card-top">
                                    <div class="sgw-card-title">{{ $category['label'] }}</div>
                                    <div class="sgw-card-actions">
                                        <button
                                            type="button"
                                            class="sgw-add-btn"
                                            wire:click.stop="openSkillPicker({{ $category['id'] }})"
                                            title="Add skill under {{ $category['label'] }}"
                                        >+</button>
                                        <button
                                            type="button"
                                            class="sgw-del-btn"
                                            wire:click.stop="removeCategoryFromRole({{ $category['id'] }})"
                                            title="Remove category from role"
                                        >×</button>
                                    </div>
                                </div>
                                <div class="sgw-card-meta">{{ $category['skill_count'] }} skills · {{ $category['criteria_count'] }} on role</div>
                            </article>
                        @empty
                            <div class="sgw-pool-empty">No categories yet. Click <strong>+</strong> on Job role.</div>
                        @endforelse
                    </div>
                </section>

                {{-- Skills --}}
                <section class="sgw-pool sgw-pool-skill">
                    <header class="sgw-pool-head">
                        <span>Specific skills</span>
                        @if($expandedCategoryId && !$expandedSkillId)
                            <button type="button" class="sgw-add-btn" wire:click="openSkillPicker({{ $expandedCategoryId }})" title="Add skill">+</button>
                        @endif
                    </header>
                    <div class="sgw-pool-body">
                        @if(!$expandedCategoryId)
                            <div class="sgw-pool-empty">Select a category to manage skills.</div>
                        @else
                            @forelse($skills as $skill)
                                <article
                                    class="sgw-card sgw-card-skill {{ $expandedSkillId === $skill['id'] ? 'is-active' : '' }}"
                                    data-sgw-node="skill"
                                    data-sgw-id="skill-{{ $skill['id'] }}"
                                    id="sgw-node-skill-{{ $skill['id'] }}"
                                    wire:click="selectSkill({{ $skill['id'] }})"
                                >
                                    <div class="sgw-card-top">
                                        <div class="sgw-card-title">{{ $skill['label'] }}</div>
                                        <div class="sgw-card-actions">
                                            <button
                                                type="button"
                                                class="sgw-add-btn"
                                                wire:click.stop="openCriteriaPicker({{ $skill['id'] }}, {{ $skill['category_id'] }})"
                                                title="Add criteria under {{ $skill['label'] }}"
                                            >+</button>
                                            <button
                                                type="button"
                                                class="sgw-del-btn"
                                                wire:click.stop="removeSkillFromCategory({{ $skill['id'] }})"
                                                title="Remove skill branch from role"
                                            >×</button>
                                        </div>
                                    </div>
                                    <div class="sgw-card-meta">{{ $skill['criteria_count'] }}/{{ $skill['total_criteria'] }} criteria on role</div>
                                </article>
                            @empty
                                <div class="sgw-pool-empty">No skills in this category. Click <strong>+</strong> to link one.</div>
                            @endforelse
                        @endif
                    </div>
                </section>

                {{-- Criteria --}}
                <section class="sgw-pool sgw-pool-criteria">
                    <header class="sgw-pool-head">
                        <span>Criteria</span>
                        @if($expandedSkillId && $expandedCategoryId)
                            <button type="button" class="sgw-add-btn" wire:click="openCriteriaPicker({{ $expandedSkillId }}, {{ $expandedCategoryId }})" title="Add criteria">+</button>
                        @endif
                    </header>
                    <div class="sgw-pool-body">
                        @if(!$expandedSkillId)
                            <div class="sgw-pool-empty">Select a skill to manage criteria.</div>
                        @else
                            @forelse($criteria as $item)
                                <article
                                    class="sgw-card sgw-card-criteria {{ $item['attached'] ? 'is-attached' : '' }}"
                                    data-sgw-node="criteria"
                                    data-sgw-id="crit-{{ $item['id'] }}"
                                    id="sgw-node-crit-{{ $item['id'] }}"
                                >
                                    <div class="sgw-card-top">
                                        <div class="sgw-card-title">{{ \Illuminate\Support\Str::limit($item['label'], 72) }}</div>
                                        @if($item['attached'])
                                            <button
                                                type="button"
                                                class="sgw-del-btn"
                                                wire:click.stop="detachCriteriaFromJobRole({{ $item['id'] }})"
                                                title="Remove from job role"
                                            >×</button>
                                        @else
                                            <button
                                                type="button"
                                                class="sgw-link-btn-inline"
                                                wire:click.stop="attachCriteriaToJobRole({{ $item['id'] }})"
                                            >Add</button>
                                        @endif
                                    </div>
                                    <div class="sgw-card-meta">Max {{ $item['max_marks'] }}</div>
                                </article>
                            @empty
                                <div class="sgw-pool-empty">No criteria for this skill. Click <strong>+</strong> to add.</div>
                            @endforelse
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>

    <div class="sgw-legend-bar">
        <span><i class="sgw-swatch sgw-swatch-role"></i> Job role</span>
        <span><i class="sgw-swatch sgw-swatch-cat"></i> Category</span>
        <span><i class="sgw-swatch sgw-swatch-skill"></i> Specific skill</span>
        <span><i class="sgw-swatch sgw-swatch-crit"></i> Criteria</span>
        <span class="sgw-legend-note">Lines: role→category→skill→criteria only</span>
    </div>

    @if($showPicker)
        <div class="sgw-modal-backdrop" wire:click.self="closePicker">
            <div class="sgw-modal" role="dialog" aria-modal="true">
                <div class="sgw-modal-head">
                    <h4>
                        @if($pickerContext === 'category')
                            Choose category to add
                        @elseif($pickerContext === 'skill')
                            Choose skill under {{ $pickerParentLabel ?? 'category' }}
                        @else
                            Choose criteria under {{ $pickerParentLabel ?? 'skill' }}
                        @endif
                    </h4>
                    <button type="button" class="sgw-del-btn" wire:click="closePicker">×</button>
                </div>
                <div class="sgw-modal-search">
                    <input type="search" class="sgw-search" placeholder="Search..." wire:model.live.debounce.300ms="pickerSearch">
                </div>
                <div class="sgw-modal-list">
                    @forelse($pickerOptions as $option)
                        <button type="button" class="sgw-modal-item" wire:click="pickItem({{ $option['id'] }})">
                            <span>{{ $option['label'] }}</span>
                            @if(!empty($option['meta']))
                                <small>{{ $option['meta'] }}</small>
                            @endif
                        </button>
                    @empty
                        <p class="sgw-pool-empty">
                            @if($pickerContext === 'skill')
                                No skills found for this category. Create skills under this category in setup, or link unassigned skills.
                            @elseif($pickerContext === 'criteria')
                                No criteria available for this skill on this role.
                            @else
                                No items found. Try another search or create records in setup first.
                            @endif
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    <script src="{{ asset('js/skill-gap-wiring.js') }}"></script>
</div>
