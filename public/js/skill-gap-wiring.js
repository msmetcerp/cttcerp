(function () {
    function linePath(x1, y1, x2, y2) {
        const cx = (x1 + x2) / 2;
        return `M ${x1} ${y1} C ${cx} ${y1}, ${cx} ${y2}, ${x2} ${y2}`;
    }

    window.sgwPools = function (config) {
        return {
            zoom: config.zoom || 1,

            init() {
                this.$nextTick(() => this.drawLinks());
                window.addEventListener('resize', () => this.drawLinks());

                if (window.Livewire) {
                    Livewire.hook('morph.updated', ({ component }) => {
                        if (component.name === 'skill-gap-wiring-board') {
                            this.$nextTick(() => this.drawLinks());
                        }
                    });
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
