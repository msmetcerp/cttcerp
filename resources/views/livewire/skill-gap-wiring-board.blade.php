<div
    class="sgw-board"
    wire:key="sgw-board-{{ $jobRole->id }}"
    x-data="sgwPools({ zoom: 1, jobRoleId: {{ $jobRole->id }} })"
    x-init="init()"
    :class="{ 'is-modal-open': $wire.showPicker }"
    x-effect="document.documentElement.classList.toggle('sgw-scroll-locked', $wire.showPicker)"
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
        <button type="button" class="sgw-btn" @click="resetLayout()" title="Reset panel positions">Reset layout</button>
        <div class="sgw-toolbar-meta">{{ $attachedCount }} criteria on this role · Drag ⠿ within a column to reorder · Drop on blue slot</div>
    </div>

    <div class="sgw-pools-viewport" x-ref="viewport">
        <div class="sgw-pools-stage" x-ref="stage" :style="`transform: scale(${zoom}); transform-origin: top center;`">
            <svg class="sgw-pools-svg" x-ref="svg"></svg>

            <div class="sgw-pools-grid">
                {{-- Job role --}}
                <section class="sgw-pool sgw-pool-role" data-sgw-pool="role" :style="poolStyle('role')">
                    <header class="sgw-pool-head sgw-pool-drag-handle" @mousedown="startPoolDrag($event, 'role')">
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
                <section class="sgw-pool sgw-pool-category" data-sgw-pool="category" :style="poolStyle('category')">
                    <header class="sgw-pool-head sgw-pool-drag-handle" @mousedown="startPoolDrag($event, 'category')">
                        <span>Categories</span>
                        <button type="button" class="sgw-add-btn" wire:click="openCategoryPicker" title="Add category">+</button>
                    </header>
                    <div class="sgw-pool-body sgw-sortable-list" data-sgw-sort="category">
                        <p class="sgw-sort-hint">Drag <strong>⠿</strong> up or down. Blue <strong>Drop here</strong> marks the slot · <strong>Drop at end</strong> zone appears at the bottom while dragging.</p>
                        @forelse($roleCategories as $category)
                            <article
                                class="sgw-card sgw-card-category {{ $expandedCategoryId === $category['id'] ? 'is-active' : '' }}"
                                data-sgw-node="category"
                                data-sgw-id="cat-{{ $category['id'] }}"
                                data-sgw-sort-id="{{ $category['id'] }}"
                                id="sgw-node-cat-{{ $category['id'] }}"
                                wire:click="selectCategory({{ $category['id'] }})"
                                wire:key="sgw-cat-{{ $category['id'] }}"
                            >
                                <div class="sgw-card-top">
                                    <span class="sgw-drag-handle" title="Drag to reorder" @mousedown.stop @click.stop>⠿</span>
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
                                <div class="sgw-card-meta">{{ $category['skill_count'] }} aligned skills · {{ $category['criteria_count'] }} criteria on role</div>
                            </article>
                        @empty
                            <div class="sgw-pool-empty">No categories yet. Click <strong>+</strong> above to add one.</div>
                        @endforelse
                    </div>
                </section>

                {{-- Skills --}}
                <section class="sgw-pool sgw-pool-skill" data-sgw-pool="skill" :style="poolStyle('skill')">
                    <header class="sgw-pool-head sgw-pool-drag-handle" @mousedown="startPoolDrag($event, 'skill')">
                        <span>Specific skills</span>
                        @if($expandedCategoryId && !$expandedSkillId)
                            <button type="button" class="sgw-add-btn" wire:click="openSkillPicker({{ $expandedCategoryId }})" title="Add skill">+</button>
                        @endif
                    </header>
                    <div class="sgw-pool-body @if($expandedCategoryId) sgw-sortable-list @endif" @if($expandedCategoryId) data-sgw-sort="skill" data-sgw-category="{{ $expandedCategoryId }}" @endif>
                        @if(!$expandedCategoryId)
                            <div class="sgw-pool-empty">Select a category to manage skills.</div>
                        @else
                            <p class="sgw-sort-hint">Drag <strong>⠿</strong> up or down. Blue <strong>Drop here</strong> marks the slot · <strong>Drop at end</strong> zone appears at the bottom while dragging.</p>
                            @forelse($skills as $skill)
                                <article
                                    class="sgw-card sgw-card-skill {{ $expandedSkillId === $skill['id'] ? 'is-active' : '' }}"
                                    data-sgw-node="skill"
                                    data-sgw-id="skill-{{ $skill['id'] }}"
                                    data-sgw-sort-id="{{ $skill['id'] }}"
                                    id="sgw-node-skill-{{ $skill['id'] }}"
                                    wire:click="selectSkill({{ $skill['id'] }})"
                                    wire:key="sgw-skill-{{ $skill['id'] }}"
                                >
                                    <div class="sgw-card-top">
                                        <span class="sgw-drag-handle" title="Drag to reorder" @mousedown.stop @click.stop>⠿</span>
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
                                    <div class="sgw-card-meta">{{ $skill['criteria_count'] }} criteria on role</div>
                                </article>
                            @empty
                                <div class="sgw-pool-empty">No aligned skills yet. Click <strong>+</strong> to link one to this role.</div>
                            @endforelse
                        @endif
                    </div>
                </section>

                {{-- Criteria --}}
                <section class="sgw-pool sgw-pool-criteria" data-sgw-pool="criteria" :style="poolStyle('criteria')">
                    <header class="sgw-pool-head sgw-pool-drag-handle" @mousedown="startPoolDrag($event, 'criteria')">
                        <span>Criteria</span>
                        @if($expandedSkillId && $expandedCategoryId)
                            <button type="button" class="sgw-add-btn" wire:click="openCriteriaPicker({{ $expandedSkillId }}, {{ $expandedCategoryId }})" title="Add criteria">+</button>
                        @endif
                    </header>
                    <div class="sgw-pool-body @if($expandedSkillId) sgw-sortable-list @endif" @if($expandedSkillId) data-sgw-sort="criteria" @endif>
                        @if(!$expandedSkillId)
                            <div class="sgw-pool-empty">Select a skill to manage criteria.</div>
                        @else
                            <p class="sgw-sort-hint">Drag <strong>⠿</strong> up or down. Blue <strong>Drop here</strong> marks the slot · <strong>Drop at end</strong> zone appears at the bottom while dragging.</p>
                            @forelse($criteria as $item)
                                <article
                                    class="sgw-card sgw-card-criteria is-attached"
                                    data-sgw-node="criteria"
                                    data-sgw-id="crit-{{ $item['id'] }}"
                                    data-sgw-sort-id="{{ $item['id'] }}"
                                    id="sgw-node-crit-{{ $item['id'] }}"
                                    wire:key="sgw-crit-{{ $item['id'] }}"
                                >
                                    <div class="sgw-card-top">
                                        <span class="sgw-drag-handle" title="Drag to reorder" @mousedown.stop @click.stop>⠿</span>
                                        <div class="sgw-card-title">{{ \Illuminate\Support\Str::limit($item['label'], 72) }}</div>
                                        <div class="sgw-card-actions">
                                            <button
                                                type="button"
                                                class="sgw-del-btn"
                                                wire:click.stop="detachCriteriaFromJobRole({{ $item['id'] }})"
                                                title="Remove from job role"
                                            >×</button>
                                        </div>
                                    </div>
                                    <div class="sgw-marks-row" wire:click.stop @mousedown.stop>
                                        <label class="sgw-mark-field">
                                            <span>Min</span>
                                            <input type="number" min="0" step="1" class="sgw-mark-input"
                                                value="{{ $item['min_marks'] }}"
                                                @blur="$wire.updateCriteriaMarks({{ $item['id'] }}, 'min_marks', $event.target.value)">
                                        </label>
                                        <label class="sgw-mark-field">
                                            <span>Max</span>
                                            <input type="number" min="0" step="1" class="sgw-mark-input"
                                                value="{{ $item['max_marks'] }}"
                                                @blur="$wire.updateCriteriaMarks({{ $item['id'] }}, 'max_marks', $event.target.value)">
                                        </label>
                                        <label class="sgw-mark-field">
                                            <span>Pass</span>
                                            <input type="number" min="0" step="1" class="sgw-mark-input"
                                                value="{{ $item['pass_marks'] }}"
                                                @blur="$wire.updateCriteriaMarks({{ $item['id'] }}, 'pass_marks', $event.target.value)">
                                        </label>
                                    </div>

                                    <div class="sgw-domain-section" wire:click.stop @mousedown.stop>
                                        <div class="sgw-domain-title">Domain Knowledge</div>
                                        <div class="sgw-marks-row">
                                            <label class="sgw-mark-field">
                                                <span>Min</span>
                                                <input type="number" min="0" step="1" class="sgw-mark-input"
                                                    value="{{ $item['domain_min_marks'] }}"
                                                    @blur="$wire.updateCriteriaDomainMarks({{ $item['id'] }}, 'min_marks', $event.target.value)">
                                            </label>
                                            <label class="sgw-mark-field">
                                                <span>Max</span>
                                                <input type="number" min="0" step="1" class="sgw-mark-input"
                                                    value="{{ $item['domain_max_marks'] }}"
                                                    @blur="$wire.updateCriteriaDomainMarks({{ $item['id'] }}, 'max_marks', $event.target.value)">
                                            </label>
                                            <label class="sgw-mark-field">
                                                <span>Pass</span>
                                                <input type="number" min="0" step="1" class="sgw-mark-input"
                                                    value="{{ $item['domain_pass_marks'] }}"
                                                    @blur="$wire.updateCriteriaDomainMarks({{ $item['id'] }}, 'pass_marks', $event.target.value)">
                                            </label>
                                        </div>
                                    </div>
                                </article>
                            @empty
                                <div class="sgw-pool-empty">No criteria on this role for this skill. Click <strong>+</strong> to add.</div>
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
        <span class="sgw-legend-note">Drag ⠿ to set report serial order · Saved to job role wiring</span>
    </div>

    @if($showPicker)
        <div class="sgw-modal-backdrop" wire:click.self="closePicker">
            <div class="sgw-modal" role="dialog" aria-modal="true" wire:click.stop>
                <div class="sgw-modal-head">
                    <h4>
                        @if($pickerContext === 'category')
                            Add or create category
                        @elseif($pickerContext === 'skill')
                            Add or create skill under {{ $pickerParentLabel ?? 'category' }}
                        @else
                            Add or create criteria under {{ $pickerParentLabel ?? 'skill' }}
                        @endif
                    </h4>
                    <button type="button" class="sgw-del-btn" wire:click="closePicker">×</button>
                </div>
                <div class="sgw-modal-search">
                    <input type="search" class="sgw-search" placeholder="Search existing..." wire:model.live.debounce.300ms="pickerSearch">
                </div>
                <div class="sgw-modal-body">
                    <div class="sgw-modal-list" tabindex="0">
                        @forelse($pickerOptions as $option)
                            <button type="button" class="sgw-modal-item" wire:click="pickItem({{ $option['id'] }})">
                                <span>{{ $option['label'] }}</span>
                                @if(!empty($option['meta']))
                                    <small>{{ $option['meta'] }}</small>
                                @endif
                            </button>
                        @empty
                            <p class="sgw-pool-empty">No matching items. Create a new one below.</p>
                        @endforelse
                    </div>

                    <div class="sgw-modal-create">
                    <div class="sgw-modal-create-title">Create new</div>

                    @if (session('wiring_error'))
                        <div class="sgw-flash sgw-flash-error" style="margin-bottom:10px;">{{ session('wiring_error') }}</div>
                    @endif

                    @if($pickerContext === 'category')
                        <label class="sgw-modal-field">
                            <span>Category name</span>
                            <input type="text" class="sgw-search" placeholder="e.g. Safety & Compliance" wire:model="newItemName">
                        </label>
                        <p class="sgw-pool-empty" style="margin:0 0 8px;">If it already exists, select it from the list above. Duplicate create is blocked.</p>
                        <button type="button" class="sgw-create-btn" wire:click="createCategory">Create &amp; add to role</button>
                    @elseif($pickerContext === 'skill')
                        <label class="sgw-modal-field">
                            <span>Specific skill name</span>
                            <input type="text" class="sgw-search" placeholder="e.g. Emergency Handling" wire:model="newItemName">
                        </label>
                        <p class="sgw-pool-empty" style="margin:0 0 8px;">If it already exists in this category, select it from the list above. Duplicate create is blocked.</p>
                        <button type="button" class="sgw-create-btn" wire:click="createSkill">Create &amp; link to category</button>
                    @else
                        <label class="sgw-modal-field">
                            <span>Criteria description</span>
                            <textarea class="sgw-modal-textarea" rows="3" placeholder="Describe the assessment criteria..." wire:model="newCriteriaDescription"></textarea>
                        </label>
                        <div class="sgw-modal-marks-grid">
                            <label class="sgw-modal-field">
                                <span>Min</span>
                                <input type="number" min="0" step="1" class="sgw-mark-input" wire:model="newCriteriaMinMarks">
                            </label>
                            <label class="sgw-modal-field">
                                <span>Max</span>
                                <input type="number" min="0" step="1" class="sgw-mark-input" wire:model="newCriteriaMaxMarks">
                            </label>
                            <label class="sgw-modal-field">
                                <span>Pass</span>
                                <input type="number" min="0" step="1" class="sgw-mark-input" wire:model="newCriteriaPassMarks">
                            </label>
                        </div>
                        <p class="sgw-pool-empty" style="margin:0 0 8px;">If the same criteria already exists under this skill, select it from the list above. Duplicate create is blocked.</p>
                        <button type="button" class="sgw-create-btn" wire:click="createCriteria">Create &amp; attach to role</button>
                    @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <script src="{{ asset('js/skill-gap-wiring.js') }}"></script>
</div>
