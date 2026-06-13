(function () {
    function linePath(x1, y1, x2, y2) {
        const cx = (x1 + x2) / 2;
        return `M ${x1} ${y1} C ${cx} ${y1}, ${cx} ${y2}, ${x2} ${y2}`;
    }

    const DEFAULT_POOLS = {
        role: { x: 16, y: 16 },
        category: { x: 276, y: 16 },
        skill: { x: 536, y: 16 },
        criteria: { x: 796, y: 16 },
    };

    window.sgwPools = function (config) {
        return {
            zoom: config.zoom || 1,
            jobRoleId: config.jobRoleId || 0,
            poolPositions: {},
            panX: 0,
            panY: 0,
            draggingPool: null,
            panning: null,
            poolDrag: null,
            sortableBound: false,
            sortDrag: null,
            linkRedrawBound: false,
            drawLinksFrame: null,

            init() {
                this.loadPoolPositions();
                this.$nextTick(() => {
                    this.drawLinks();
                    this.bindSortableEvents();
                    this.bindLinkRedraw();
                    this.prepareSortableLists();
                    this.bindPan();
                });

                window.addEventListener('resize', () => this.drawLinks());

                if (window.Livewire) {
                    Livewire.hook('morph.updated', ({ component }) => {
                        if (component.name === 'skill-gap-wiring-board') {
                            this.$nextTick(() => {
                                this.drawLinks();
                                this.bindPoolScrollRedraw();
                                this.prepareSortableLists();
                            });
                        }
                    });
                }
            },

            storageKey() {
                return `sgw_pool_positions_${this.jobRoleId}`;
            },

            loadPoolPositions() {
                try {
                    const saved = localStorage.getItem(this.storageKey());
                    this.poolPositions = saved
                        ? { ...DEFAULT_POOLS, ...JSON.parse(saved) }
                        : { ...DEFAULT_POOLS };
                } catch {
                    this.poolPositions = { ...DEFAULT_POOLS };
                }
            },

            savePoolPositions() {
                try {
                    localStorage.setItem(this.storageKey(), JSON.stringify(this.poolPositions));
                } catch {
                    /* ignore quota errors */
                }
            },

            poolStyle(poolId) {
                const pos = this.poolPositions[poolId] || DEFAULT_POOLS[poolId] || { x: 0, y: 0 };
                return `left:${pos.x}px;top:${pos.y}px;`;
            },

            startPoolDrag(event, poolId) {
                if (event.target.closest('button, input, a')) {
                    return;
                }

                const pool = event.currentTarget.closest('.sgw-pool');
                if (!pool) {
                    return;
                }

                const pos = this.poolPositions[poolId] || { x: 0, y: 0 };

                this.poolDrag = {
                    poolId,
                    poolEl: pool,
                    startX: event.clientX,
                    startY: event.clientY,
                    originX: pos.x,
                    originY: pos.y,
                };

                pool.classList.add('is-dragging');
                event.preventDefault();
            },

            onPoolDragMove(event) {
                if (!this.poolDrag) {
                    return;
                }

                const scale = this.zoom || 1;
                const dx = (event.clientX - this.poolDrag.startX) / scale;
                const dy = (event.clientY - this.poolDrag.startY) / scale;

                this.poolPositions[this.poolDrag.poolId] = {
                    x: Math.max(0, this.poolDrag.originX + dx),
                    y: Math.max(0, this.poolDrag.originY + dy),
                };

                this.scheduleDrawLinks();
            },

            endPoolDrag() {
                if (!this.poolDrag) {
                    return;
                }

                this.poolDrag.poolEl?.classList.remove('is-dragging');
                this.savePoolPositions();
                this.poolDrag = null;
                this.$nextTick(() => this.drawLinks());
            },

            bindPan() {
                const viewport = this.$refs.viewport;
                const stage = this.$refs.stage;
                if (!viewport || !stage) {
                    return;
                }

                viewport.addEventListener('mousedown', (event) => {
                    if (
                        event.button !== 0
                        || event.target.closest('.sgw-pool, .sgw-modal-backdrop, button, input, .sgw-card')
                    ) {
                        return;
                    }

                    this.panning = {
                        startX: event.clientX,
                        startY: event.clientY,
                        scrollLeft: viewport.scrollLeft,
                        scrollTop: viewport.scrollTop,
                    };
                    viewport.classList.add('is-panning');
                    event.preventDefault();
                });

                window.addEventListener('mousemove', (event) => {
                    if (this.poolDrag) {
                        this.onPoolDragMove(event);
                    }

                    if (!this.panning) {
                        return;
                    }

                    const dx = event.clientX - this.panning.startX;
                    const dy = event.clientY - this.panning.startY;
                    viewport.scrollLeft = this.panning.scrollLeft - dx;
                    viewport.scrollTop = this.panning.scrollTop - dy;
                    this.scheduleDrawLinks();
                });

                window.addEventListener('mouseup', () => {
                    this.endPoolDrag();
                    if (this.panning) {
                        viewport.classList.remove('is-panning');
                        this.panning = null;
                        this.drawLinks();
                    }
                });
            },

            scheduleDrawLinks() {
                if (this.drawLinksFrame) {
                    return;
                }

                this.drawLinksFrame = requestAnimationFrame(() => {
                    this.drawLinksFrame = null;
                    this.drawLinks();
                });
            },

            bindLinkRedraw() {
                if (this.linkRedrawBound) {
                    this.bindPoolScrollRedraw();

                    return;
                }

                this.linkRedrawBound = true;

                const viewport = this.$refs.viewport;
                viewport?.addEventListener('scroll', () => this.scheduleDrawLinks(), { passive: true });
                this.bindPoolScrollRedraw();
            },

            bindPoolScrollRedraw() {
                const board = this.$el;
                if (!board) {
                    return;
                }

                board.querySelectorAll('.sgw-pool-body').forEach((el) => {
                    if (el.dataset.sgwScrollRedraw === '1') {
                        return;
                    }

                    el.dataset.sgwScrollRedraw = '1';
                    el.addEventListener('scroll', () => this.scheduleDrawLinks(), { passive: true });
                });
            },

            bindSortableEvents() {
                if (this.sortableBound) {
                    return;
                }

                this.sortableBound = true;

                const onDragOver = (event) => {
                    if (!this.sortDrag?.list || !this.sortDrag?.placeholder) {
                        return;
                    }

                    event.preventDefault();
                    this.moveSortPlaceholder(event.clientY);
                    this.scheduleDrawLinks();
                };

                const onDrop = (event) => {
                    if (!this.sortDrag?.list) {
                        return;
                    }

                    event.preventDefault();
                    this.finishSortDrop();
                };

                const onDragEnd = () => {
                    this.cancelSortDrag();
                };

                this.$el.addEventListener('dragstart', (event) => this.onSortDragStart(event));
                this.$el.addEventListener('dragover', onDragOver);
                this.$el.addEventListener('drop', onDrop);
                this.$el.addEventListener('dragend', onDragEnd);
                window.addEventListener('dragover', onDragOver);
                window.addEventListener('drop', onDrop);
                window.addEventListener('dragend', onDragEnd);
            },

            prepareSortableLists() {
                const board = this.$el;
                if (!board) {
                    return;
                }

                this.bindPoolScrollRedraw();

                board.querySelectorAll('[data-sgw-sort]').forEach((list) => {
                    if (!list.querySelector('.sgw-sort-drop-end')) {
                        const dropEnd = document.createElement('div');
                        dropEnd.className = 'sgw-sort-drop-end';
                        dropEnd.innerHTML = '<span>Drop at end</span>';
                        list.appendChild(dropEnd);
                    }

                    list.querySelectorAll('[data-sgw-sort-id]').forEach((item) => {
                        item.removeAttribute('draggable');
                        item.style.removeProperty('display');
                        item.classList.remove('is-sortable-dragging');
                    });

                    list.querySelectorAll('.sgw-drag-handle').forEach((handle) => {
                        handle.setAttribute('draggable', 'true');
                        handle.setAttribute('title', 'Drag up or down to reorder in this column');
                    });
                });
            },

            onSortDragStart(event) {
                const handle = event.target.closest('.sgw-drag-handle');
                if (!handle || !this.$el.contains(handle)) {
                    return;
                }

                const list = handle.closest('[data-sgw-sort]');
                const item = handle.closest('[data-sgw-sort-id]');

                if (!list || !item) {
                    return;
                }

                const placeholder = document.createElement('div');
                placeholder.className = 'sgw-sortable-placeholder';
                placeholder.innerHTML = '<span>Drop here</span>';

                this.sortDrag = {
                    list,
                    dragged: item,
                    placeholder,
                };

                placeholder.style.minHeight = `${Math.max(item.offsetHeight, 52)}px`;
                item.classList.add('is-sortable-dragging');
                list.classList.add('is-sort-active');
                list.querySelector('.sgw-sort-drop-end')?.classList.add('is-active');

                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', item.dataset.sgwSortId || '');

                requestAnimationFrame(() => {
                    if (!this.sortDrag) {
                        return;
                    }

                    list.insertBefore(this.sortDrag.placeholder, item.nextSibling);
                    item.style.display = 'none';
                    this.moveSortPlaceholder(event.clientY || 0);
                });
            },

            moveSortPlaceholder(clientY) {
                const drag = this.sortDrag;
                if (!drag?.list || !drag.placeholder) {
                    return;
                }

                const list = drag.list;
                const dropEnd = list.querySelector('.sgw-sort-drop-end');
                const items = [...list.querySelectorAll('[data-sgw-sort-id]')].filter(
                    (item) => item !== drag.dragged && item.style.display !== 'none'
                );

                if (dropEnd) {
                    const endRect = dropEnd.getBoundingClientRect();
                    if (clientY >= endRect.top - 8) {
                        list.insertBefore(drag.placeholder, dropEnd);
                        return;
                    }
                }

                if (items.length === 0) {
                    list.insertBefore(drag.placeholder, dropEnd || null);
                    return;
                }

                for (const item of items) {
                    const rect = item.getBoundingClientRect();
                    const midpoint = rect.top + rect.height / 2;

                    if (clientY < midpoint) {
                        list.insertBefore(drag.placeholder, item);
                        return;
                    }
                }

                if (dropEnd) {
                    list.insertBefore(drag.placeholder, dropEnd);
                } else {
                    list.appendChild(drag.placeholder);
                }
            },

            finishSortDrop() {
                const drag = this.sortDrag;
                if (!drag?.dragged || !drag.list) {
                    return;
                }

                drag.dragged.classList.remove('is-sortable-dragging');
                drag.dragged.style.display = '';

                if (drag.placeholder?.parentNode) {
                    drag.placeholder.parentNode.insertBefore(drag.dragged, drag.placeholder);
                    drag.placeholder.remove();
                }

                drag.list.classList.remove('is-sort-active');
                drag.list.querySelector('.sgw-sort-drop-end')?.classList.remove('is-active');

                const ids = [...drag.list.querySelectorAll('[data-sgw-sort-id]')]
                    .map((el) => parseInt(el.dataset.sgwSortId, 10))
                    .filter((id) => !Number.isNaN(id));

                this.persistSortOrder(drag.list, ids);
                this.sortDrag = null;
                this.$nextTick(() => this.drawLinks());
            },

            cancelSortDrag() {
                const drag = this.sortDrag;
                if (!drag) {
                    return;
                }

                drag.dragged?.classList.remove('is-sortable-dragging');

                if (drag.dragged) {
                    drag.dragged.style.display = '';
                }

                drag.placeholder?.remove();
                drag.list?.classList.remove('is-sort-active');
                drag.list?.querySelector('.sgw-sort-drop-end')?.classList.remove('is-active');
                this.sortDrag = null;
            },

            persistSortOrder(list, ids) {
                const component = this.$el.closest('[wire\\:id]');
                if (!component || !window.Livewire) {
                    return;
                }

                const wireId = component.getAttribute('wire:id');
                const livewire = window.Livewire.find(wireId);
                if (!livewire) {
                    return;
                }

                const sortType = list.dataset.sgwSort;

                if (sortType === 'category') {
                    livewire.call('reorderCategories', ids);
                } else if (sortType === 'skill') {
                    const categoryId = parseInt(list.dataset.sgwCategory || '0', 10);
                    if (categoryId) {
                        livewire.call('reorderSkills', ids, categoryId);
                    }
                } else if (sortType === 'criteria') {
                    livewire.call('reorderCriteria', ids);
                }
            },

            zoomIn() {
                this.zoom = Math.min(1.8, +(this.zoom + 0.1).toFixed(2));
                this.$nextTick(() => this.drawLinks());
            },

            zoomOut() {
                this.zoom = Math.max(0.5, +(this.zoom - 0.1).toFixed(2));
                this.$nextTick(() => this.drawLinks());
            },

            resetZoom() {
                this.zoom = 1;
                this.$nextTick(() => this.drawLinks());
            },

            fitZoom() {
                const viewport = this.$refs.viewport;
                const stage = this.$refs.stage;
                if (!viewport || !stage) {
                    return;
                }

                const padding = 24;
                const scaleX = (viewport.clientWidth - padding) / stage.scrollWidth;
                const scaleY = (viewport.clientHeight - padding) / stage.scrollHeight;
                this.zoom = Math.max(0.5, Math.min(1.2, Math.min(scaleX, scaleY)));
                this.$nextTick(() => this.drawLinks());
            },

            resetLayout() {
                this.poolPositions = { ...DEFAULT_POOLS };
                this.savePoolPositions();
                this.$nextTick(() => this.drawLinks());
            },

            drawLinks() {
                const svg = this.$refs.svg;
                const stage = this.$refs.stage;
                const board = this.$el;

                if (!svg || !stage || !board) {
                    return;
                }

                const stageRect = stage.getBoundingClientRect();
                const scale = this.zoom || 1;

                svg.setAttribute('width', stage.scrollWidth);
                svg.setAttribute('height', stage.scrollHeight);
                svg.innerHTML = '';

                const centerOf = (el) => {
                    const rect = el.getBoundingClientRect();
                    return {
                        x: (rect.left + rect.width / 2 - stageRect.left) / scale,
                        y: (rect.top + rect.height / 2 - stageRect.top) / scale,
                        right: (rect.right - stageRect.left) / scale,
                        left: (rect.left - stageRect.left) / scale,
                    };
                };

                const draw = (fromEl, toEl, color, width = 2.5) => {
                    if (!fromEl || !toEl) {
                        return;
                    }

                    const a = centerOf(fromEl);
                    const b = centerOf(toEl);
                    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                    path.setAttribute('d', linePath(a.right, a.y, b.left, b.y));
                    path.setAttribute('fill', 'none');
                    path.setAttribute('stroke', color);
                    path.setAttribute('stroke-width', width);
                    path.setAttribute('stroke-linecap', 'round');
                    svg.appendChild(path);
                };

                const roleEl = board.querySelector('#sgw-node-role');
                const activeCategory = board.querySelector('.sgw-card-category.is-active');
                const activeSkill = board.querySelector('.sgw-card-skill.is-active');

                if (roleEl && activeCategory) {
                    draw(roleEl, activeCategory, '#d97706', 3);
                }

                if (activeCategory && activeSkill) {
                    draw(activeCategory, activeSkill, '#2563eb', 2.5);
                }

                if (activeSkill) {
                    board.querySelectorAll('.sgw-card-criteria.is-attached').forEach((criteriaEl) => {
                        draw(activeSkill, criteriaEl, '#059669', 2);
                    });
                }
            },
        };
    };

    window.SkillGapWiring = {
        boot() {},
        refresh() {},
        syncTool() {},
    };
})();
