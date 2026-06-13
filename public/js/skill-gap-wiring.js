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

            init() {
                this.loadPoolPositions();
                this.$nextTick(() => {
                    this.drawLinks();
                    this.bindSortables();
                    this.bindPan();
                });

                window.addEventListener('resize', () => this.drawLinks());

                if (window.Livewire) {
                    Livewire.hook('morph.updated', ({ component }) => {
                        if (component.name === 'skill-gap-wiring-board') {
                            this.$nextTick(() => {
                                this.drawLinks();
                                this.bindSortables();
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

            bindSortables() {
                const board = this.$el;
                if (!board) {
                    return;
                }

                board.querySelectorAll('[data-sgw-sort]').forEach((list) => {
                    list.querySelectorAll('[data-sgw-sort-id]').forEach((item) => {
                        if (item.dataset.sgwSortReady === '1') {
                            return;
                        }

                        item.dataset.sgwSortReady = '1';
                        this.bindSortableItem(list, item);
                    });
                });
            },

            bindSortableItem(list, item) {
                const handle = item.querySelector('.sgw-drag-handle');
                if (!handle) {
                    return;
                }

                let dragged = null;
                let placeholder = null;

                handle.addEventListener('mousedown', (event) => event.stopPropagation());
                handle.addEventListener('click', (event) => event.stopPropagation());

                item.setAttribute('draggable', 'true');

                item.addEventListener('dragstart', (event) => {
                    dragged = item;
                    placeholder = document.createElement('div');
                    placeholder.className = 'sgw-sortable-placeholder';
                    placeholder.style.height = `${item.offsetHeight}px`;
                    item.classList.add('is-sortable-dragging');
                    event.dataTransfer.effectAllowed = 'move';
                    event.dataTransfer.setData('text/plain', item.dataset.sgwSortId || '');
                    setTimeout(() => {
                        if (dragged && placeholder) {
                            list.insertBefore(placeholder, dragged.nextSibling);
                            dragged.style.display = 'none';
                        }
                    }, 0);
                });

                item.addEventListener('dragend', () => {
                    item.classList.remove('is-sortable-dragging');
                    item.style.display = '';
                    placeholder?.remove();
                    dragged = null;
                    placeholder = null;
                });

                item.addEventListener('dragover', (event) => {
                    event.preventDefault();
                    if (!dragged || dragged === item) {
                        return;
                    }

                    const rect = item.getBoundingClientRect();
                    const after = event.clientY > rect.top + rect.height / 2;
                    list.insertBefore(placeholder || dragged, after ? item.nextSibling : item);
                });

                item.addEventListener('drop', (event) => {
                    event.preventDefault();
                    if (!dragged) {
                        return;
                    }

                    dragged.style.display = '';
                    if (placeholder) {
                        list.insertBefore(dragged, placeholder);
                        placeholder.remove();
                    }

                    const ids = [...list.querySelectorAll('[data-sgw-sort-id]')]
                        .map((el) => parseInt(el.dataset.sgwSortId, 10))
                        .filter((id) => !Number.isNaN(id));

                    this.persistSortOrder(list, ids);
                    dragged.classList.remove('is-sortable-dragging');
                    dragged = null;
                    placeholder = null;
                    this.$nextTick(() => this.drawLinks());
                });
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
                if (!svg || !stage) {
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

                const roleEl = document.getElementById('sgw-node-role');
                const activeCategory = document.querySelector('.sgw-card-category.is-active');
                const activeSkill = document.querySelector('.sgw-card-skill.is-active');

                if (roleEl && activeCategory) {
                    draw(roleEl, activeCategory, '#d97706', 3);
                }

                if (activeCategory && activeSkill) {
                    draw(activeCategory, activeSkill, '#2563eb', 2.5);
                }

                if (activeSkill) {
                    document.querySelectorAll('.sgw-card-criteria.is-attached').forEach((criteriaEl) => {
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
