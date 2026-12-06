(() => {
    'use strict';

    const BOOT = window.STYLIZER_BOOT || {};
    const FILTERS = BOOT.filters || {};
    const CATEGORIES = BOOT.categories || {};
    const PALETTES = BOOT.palettes || {};
    const PRESETS = BOOT.presets || [];

    const state = {
        source: null,          // { source_id, original_name, width, height, bytes, url }
        pendingFile: null,     // File si todavía no se subió
        pipeline: [],          // [{ uid, type, enabled, collapsed, params }]
        currentResult: null,   // último resultado generado o inspeccionado
        viewMode: 'result',    // 'result' | 'compare' | 'original'
        activeCategory: 'all',
        historyPage: (BOOT.initial_history && BOOT.initial_history.page) || 1,
        busy: false,
    };

    let uidSeq = 1;

    // --- DOM refs ---
    const el = {
        dropzone: document.getElementById('dropzone'),
        fileInput: document.getElementById('fileInput'),
        dropEmpty: document.getElementById('dropEmpty'),
        dropLoaded: document.getElementById('dropLoaded'),
        sourceThumb: document.getElementById('sourceThumb'),
        sourceName: document.getElementById('sourceName'),
        sourceInfo: document.getElementById('sourceInfo'),
        btnChangeImg: document.getElementById('btnChangeImg'),

        presetList: document.getElementById('presetList'),
        btnRandom: document.getElementById('btnRandom'),

        pipelineCount: document.getElementById('pipelineCount'),
        btnClearPipeline: document.getElementById('btnClearPipeline'),
        btnToggleCatalog: document.getElementById('btnToggleCatalog'),
        filterCatalog: document.getElementById('filterCatalog'),
        catalogSearch: document.getElementById('catalogSearch'),
        catalogTabs: document.getElementById('catalogTabs'),
        catalogGrid: document.getElementById('catalogGrid'),
        pipelineList: document.getElementById('pipelineList'),

        optMaxWidth: document.getElementById('optMaxWidth'),
        optFormat: document.getElementById('optFormat'),
        optQuality: document.getElementById('optQuality'),
        qualityVal: document.getElementById('qualityVal'),
        qualityField: document.getElementById('qualityField'),
        btnGenerate: document.getElementById('btnGenerate'),
        statusMsg: document.getElementById('statusMsg'),

        previewStage: document.getElementById('previewStage'),
        previewPlaceholder: document.getElementById('previewPlaceholder'),
        previewSingle: document.getElementById('previewSingle'),
        previewImg: document.getElementById('previewImg'),
        previewCompare: document.getElementById('previewCompare'),
        cmpBefore: document.getElementById('cmpBefore'),
        cmpAfter: document.getElementById('cmpAfter'),
        cmpBeforeClip: document.getElementById('cmpBeforeClip'),
        cmpHandle: document.getElementById('cmpHandle'),
        cmpRange: document.getElementById('cmpRange'),
        previewOverlay: document.getElementById('previewOverlay'),
        chkPixelated: document.getElementById('chkPixelated'),

        resultBar: document.getElementById('resultBar'),
        resultStats: document.getElementById('resultStats'),
        resultTags: document.getElementById('resultTags'),
        btnUseAsInput: document.getElementById('btnUseAsInput'),
        btnDownload: document.getElementById('btnDownload'),

        historyTotal: document.getElementById('historyTotal'),
        historyPageInfo: document.getElementById('historyPageInfo'),
        historyGrid: document.getElementById('historyGrid'),
        historyEmpty: document.getElementById('historyEmpty'),
        historyPagination: document.getElementById('historyPagination'),
        btnRefreshHistory: document.getElementById('btnRefreshHistory'),
        btnClearHistory: document.getElementById('btnClearHistory'),
    };

    // --- Helpers ---
    function fmtBytes(b) {
        if (!b || b < 1024) return `${b || 0} B`;
        if (b < 1024 * 1024) return `${(b / 1024).toFixed(1)} KB`;
        return `${(b / (1024 * 1024)).toFixed(2)} MB`;
    }

    function fmtDate(ts) {
        if (!ts) return '';
        const d = new Date(ts * 1000);
        return d.toLocaleString('es-AR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function defaultParamsFor(type) {
        const def = FILTERS[type];
        const out = {};
        if (!def) return out;
        Object.entries(def.params).forEach(([k, spec]) => {
            out[k] = spec.default;
        });
        return out;
    }

    function showStatus(msg, isOk = false) {
        if (!msg) {
            el.statusMsg.classList.add('hidden');
            return;
        }
        el.statusMsg.textContent = msg;
        el.statusMsg.classList.toggle('ok', isOk);
        el.statusMsg.classList.remove('hidden');
    }

    // --- Theme Switcher ---
    function initThemes() {
        const saved = localStorage.getItem('stylizer_theme') || 'dark';
        applyTheme(saved);
        document.querySelectorAll('[data-theme-set]').forEach(btn => {
            btn.addEventListener('click', () => applyTheme(btn.dataset.themeSet));
        });
    }

    function applyTheme(theme) {
        document.body.dataset.theme = theme;
        localStorage.setItem('stylizer_theme', theme);
        document.querySelectorAll('[data-theme-set]').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.themeSet === theme);
        });
    }

    // --- Upload / Dropzone ---
    function initDropzone() {
        const triggerPick = () => el.fileInput.click();
        el.dropzone.addEventListener('click', (e) => {
            if (e.target.closest('button')) return;
            triggerPick();
        });
        el.dropzone.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                triggerPick();
            }
        });
        el.btnChangeImg.addEventListener('click', (e) => {
            e.stopPropagation();
            triggerPick();
        });
        el.fileInput.addEventListener('change', () => {
            if (el.fileInput.files && el.fileInput.files[0]) {
                handleFileSelected(el.fileInput.files[0]);
            }
        });

        ['dragenter', 'dragover'].forEach(ev => {
            el.dropzone.addEventListener(ev, (e) => {
                e.preventDefault();
                el.dropzone.classList.add('dragover');
            });
        });
        ['dragleave', 'drop'].forEach(ev => {
            el.dropzone.addEventListener(ev, (e) => {
                e.preventDefault();
                el.dropzone.classList.remove('dragover');
            });
        });
        el.dropzone.addEventListener('drop', (e) => {
            const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
            if (file) handleFileSelected(file);
        });

        // Pegar imagen con Ctrl+V
        window.addEventListener('paste', (e) => {
            if (e.target && (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA')) return;
            const items = e.clipboardData && e.clipboardData.items;
            if (!items) return;
            for (const it of items) {
                if (it.type && it.type.startsWith('image/')) {
                    const f = it.getAsFile();
                    if (f) {
                        handleFileSelected(f);
                        break;
                    }
                }
            }
        });
    }

    async function handleFileSelected(file) {
        showStatus('');
        const fd = new FormData();
        fd.append('image', file);

        // Preview local inmediato
        const localUrl = URL.createObjectURL(file);
        el.sourceThumb.src = localUrl;
        el.sourceName.textContent = file.name || 'imagen-pegada.png';
        el.sourceInfo.textContent = `Subiendo (${fmtBytes(file.size)})…`;
        el.dropEmpty.classList.add('hidden');
        el.dropLoaded.classList.remove('hidden');

        try {
            const res = await fetch('api.php?action=upload', { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.ok) throw new Error(data.error || 'Error al subir la imagen.');

            setSource(data.upload);
            showStatus('Imagen cargada y lista para procesar.', true);
            // Si aún no hay resultado, mostrar el original en el stage
            if (!state.currentResult) {
                state.viewMode = 'original';
                renderPreview();
            }
        } catch (err) {
            showStatus(err.message);
            el.sourceInfo.textContent = 'Error al subir';
        } finally {
            el.fileInput.value = '';
        }
    }

    function setSource(upload) {
        state.source = upload;
        el.sourceThumb.src = upload.url;
        el.sourceName.textContent = upload.original_name;
        el.sourceInfo.textContent = `${upload.width} × ${upload.height} px · ${fmtBytes(upload.bytes)}`;
        el.dropEmpty.classList.add('hidden');
        el.dropLoaded.classList.remove('hidden');
    }

    // --- Presets & Randomizer ---
    function renderPresets() {
        el.presetList.innerHTML = PRESETS.map(p => `
            <button type="button" class="preset-pill" data-preset="${escapeHtml(p.id)}">
                <span>${escapeHtml(p.name)}</span>
                <span class="ptag">${escapeHtml(p.tag)}</span>
            </button>
        `).join('');

        el.presetList.querySelectorAll('[data-preset]').forEach(btn => {
            btn.addEventListener('click', () => {
                const preset = PRESETS.find(x => x.id === btn.dataset.preset);
                if (!preset) return;
                loadPipelineRecipe(preset.pipeline);
                el.presetList.querySelectorAll('.preset-pill').forEach(b => b.classList.toggle('active', b === btn));
                if (state.source && !state.busy) {
                    generateImage();
                }
            });
        });

        el.btnRandom.addEventListener('click', () => {
            const keys = Object.keys(FILTERS).filter(k => k !== 'color_grade' && k !== 'frame');
            const pick = () => keys[Math.floor(Math.random() * keys.length)];
            const first = pick();
            const recipe = [{ type: first, params: randomParamsFor(first) }];
            if (Math.random() < 0.72) {
                let second = pick();
                let tries = 0;
                while (second === first && tries++ < 5) second = pick();
                recipe.push({ type: second, params: randomParamsFor(second) });
            }
            if (Math.random() < 0.25) {
                recipe.push({ type: 'frame', params: randomParamsFor('frame') });
            }
            loadPipelineRecipe(recipe);
            el.presetList.querySelectorAll('.preset-pill').forEach(b => b.classList.remove('active'));
            if (state.source && !state.busy) {
                generateImage();
            }
        });
    }

    function randomParamsFor(type) {
        const def = FILTERS[type];
        const params = defaultParamsFor(type);
        if (!def) return params;
        Object.entries(def.params).forEach(([k, spec]) => {
            if (spec.type === 'select') {
                const opts = Object.keys(spec.options).filter(o => o !== 'custom' && o !== 'mono_custom' && o !== 'duotone_custom');
                if (opts.length) params[k] = opts[Math.floor(Math.random() * opts.length)];
            } else if (spec.type === 'bool' && k !== 'invert') {
                params[k] = Math.random() < 0.4;
            }
        });
        return params;
    }

    // --- Filter Catalog Drawer ---
    function initCatalog() {
        const tabs = [{ key: 'all', label: 'Todos' }];
        Object.entries(CATEGORIES).forEach(([k, label]) => tabs.push({ key: k, label }));

        el.catalogTabs.innerHTML = tabs.map(t => `
            <button type="button" class="cat-tab ${t.key === 'all' ? 'active' : ''}" data-cat="${escapeHtml(t.key)}">${escapeHtml(t.label)}</button>
        `).join('');

        el.catalogTabs.querySelectorAll('[data-cat]').forEach(btn => {
            btn.addEventListener('click', () => {
                state.activeCategory = btn.dataset.cat;
                el.catalogTabs.querySelectorAll('.cat-tab').forEach(b => b.classList.toggle('active', b === btn));
                renderCatalogItems();
            });
        });

        el.catalogSearch.addEventListener('input', renderCatalogItems);
        el.btnToggleCatalog.addEventListener('click', () => {
            el.filterCatalog.classList.toggle('hidden');
            if (!el.filterCatalog.classList.contains('hidden')) {
                el.catalogSearch.focus();
            }
        });

        renderCatalogItems();
    }

    function renderCatalogItems() {
        const q = (el.catalogSearch.value || '').trim().toLowerCase();
        const items = Object.values(FILTERS).filter(f => {
            if (state.activeCategory !== 'all' && f.category !== state.activeCategory) return false;
            if (!q) return true;
            return (f.name + ' ' + f.id + ' ' + f.description).toLowerCase().includes(q);
        });

        el.catalogGrid.innerHTML = items.map(f => `
            <button type="button" class="cat-item" data-add-filter="${escapeHtml(f.id)}">
                <div class="cat-item-title"><span>${escapeHtml(f.icon || '◆')}</span><span>${escapeHtml(f.name)}</span></div>
                <div class="cat-item-desc">${escapeHtml(f.description)}</div>
            </button>
        `).join('') || '<div class="hint">Sin resultados para esa búsqueda.</div>';

        el.catalogGrid.querySelectorAll('[data-add-filter]').forEach(btn => {
            btn.addEventListener('click', () => {
                addStep(btn.dataset.addFilter);
            });
        });
    }

    // --- Pipeline Management ---
    function loadPipelineRecipe(recipe) {
        state.pipeline = [];
        (recipe || []).forEach(item => {
            if (!item || !FILTERS[item.type]) return;
            state.pipeline.push({
                uid: uidSeq++,
                type: item.type,
                enabled: item.enabled !== false,
                collapsed: false,
                params: Object.assign(defaultParamsFor(item.type), item.params || {}),
            });
        });
        renderPipeline();
    }

    function addStep(type, customParams = null) {
        if (!FILTERS[type]) return;
        const maxLen = BOOT.max_pipeline || 10;
        if (state.pipeline.length >= maxLen) {
            showStatus(`Máximo de ${maxLen} filtros combinados en el pipeline.`);
            return;
        }
        state.pipeline.push({
            uid: uidSeq++,
            type,
            enabled: true,
            collapsed: false,
            params: Object.assign(defaultParamsFor(type), customParams || {}),
        });
        renderPipeline();
    }

    function shouldShowParam(spec, params) {
        if (!spec.show_if) return true;
        return Object.entries(spec.show_if).every(([depKey, allowedVals]) => {
            return allowedVals.includes(params[depKey]);
        });
    }

    function renderPipeline() {
        const enabledCount = state.pipeline.filter(s => s.enabled).length;
        el.pipelineCount.textContent = String(enabledCount);

        if (state.pipeline.length === 0) {
            el.pipelineList.innerHTML = `
                <div class="pipeline-empty">
                    No hay filtros activos. Hacé clic en <strong>+ Agregar filtro</strong> o elegí un preset arriba.
                </div>
            `;
            return;
        }

        el.pipelineList.innerHTML = state.pipeline.map((step, idx) => {
            const def = FILTERS[step.type];
            const fieldsHtml = step.collapsed ? '' : `<div class="step-body">${renderStepFields(step, def)}</div>`;
            return `
                <div class="step-card ${step.enabled ? '' : 'disabled'}" data-uid="${step.uid}">
                    <div class="step-head">
                        <div class="step-left">
                            <input type="checkbox" class="step-enable" ${step.enabled ? 'checked' : ''} title="Activar / desactivar filtro">
                            <span class="step-num">${idx + 1}</span>
                            <span class="step-title" title="Clic para plegar/desplegar">${escapeHtml(def.icon || '')} ${escapeHtml(def.name)}</span>
                        </div>
                        <div class="step-actions">
                            <button type="button" class="icon-btn act-up" ${idx === 0 ? 'disabled' : ''} title="Subir orden">↑</button>
                            <button type="button" class="icon-btn act-down" ${idx === state.pipeline.length - 1 ? 'disabled' : ''} title="Bajar orden">↓</button>
                            <button type="button" class="icon-btn act-dup" title="Duplicar">⧉</button>
                            <button type="button" class="icon-btn act-fold" title="Plegar/desplegar">${step.collapsed ? '▸' : '▾'}</button>
                            <button type="button" class="icon-btn del act-del" title="Quitar filtro">×</button>
                        </div>
                    </div>
                    ${fieldsHtml}
                </div>
            `;
        }).join('');

        // Bind events per step card
        el.pipelineList.querySelectorAll('.step-card').forEach(card => {
            const uid = Number(card.dataset.uid);
            const idx = state.pipeline.findIndex(s => s.uid === uid);
            if (idx === -1) return;
            const step = state.pipeline[idx];

            card.querySelector('.step-enable').addEventListener('change', (e) => {
                step.enabled = e.target.checked;
                renderPipeline();
            });
            card.querySelector('.step-title').addEventListener('click', () => {
                step.collapsed = !step.collapsed;
                renderPipeline();
            });
            card.querySelector('.act-fold').addEventListener('click', () => {
                step.collapsed = !step.collapsed;
                renderPipeline();
            });
            card.querySelector('.act-up').addEventListener('click', () => {
                if (idx <= 0) return;
                [state.pipeline[idx - 1], state.pipeline[idx]] = [state.pipeline[idx], state.pipeline[idx - 1]];
                renderPipeline();
            });
            card.querySelector('.act-down').addEventListener('click', () => {
                if (idx >= state.pipeline.length - 1) return;
                [state.pipeline[idx + 1], state.pipeline[idx]] = [state.pipeline[idx], state.pipeline[idx + 1]];
                renderPipeline();
            });
            card.querySelector('.act-dup').addEventListener('click', () => {
                addStep(step.type, Object.assign({}, step.params));
            });
            card.querySelector('.act-del').addEventListener('click', () => {
                state.pipeline.splice(idx, 1);
                renderPipeline();
            });

            // Bind param controls
            card.querySelectorAll('[data-param]').forEach(input => {
                const pKey = input.dataset.param;
                const pType = input.dataset.ptype;
                const onChange = () => {
                    if (pType === 'range') {
                        const val = Number(input.value);
                        step.params[pKey] = val;
                        const valEl = card.querySelector(`[data-val-for="${pKey}"]`);
                        if (valEl) valEl.textContent = val + (input.dataset.unit || '');
                    } else if (pType === 'bool') {
                        step.params[pKey] = input.checked;
                        renderPipeline(); // puede afectar show_if
                    } else if (pType === 'select') {
                        step.params[pKey] = input.value;
                        renderPipeline(); // puede afectar show_if o swatches
                    } else if (pType === 'color') {
                        step.params[pKey] = input.value;
                        const hexEl = card.querySelector(`[data-hex-for="${pKey}"]`);
                        if (hexEl) hexEl.textContent = input.value;
                    } else {
                        step.params[pKey] = input.value;
                    }
                };
                input.addEventListener(pType === 'range' || pType === 'color' || pType === 'text' ? 'input' : 'change', onChange);
            });
        });
    }

    function renderStepFields(step, def) {
        return Object.entries(def.params).map(([key, spec]) => {
            if (!shouldShowParam(spec, step.params)) return '';
            const val = step.params[key];
            const unit = spec.unit || '';

            if (spec.type === 'range') {
                return `
                    <label class="param-field">
                        <span class="param-label">
                            <span>${escapeHtml(spec.label)}</span>
                            <span class="param-val" data-val-for="${escapeHtml(key)}">${escapeHtml(val + unit)}</span>
                        </span>
                        <input type="range" data-param="${escapeHtml(key)}" data-ptype="range" data-unit="${escapeHtml(unit)}"
                            min="${spec.min}" max="${spec.max}" step="${spec.step}" value="${val}">
                    </label>
                `;
            }

            if (spec.type === 'select') {
                const opts = Object.entries(spec.options).map(([ov, ol]) =>
                    `<option value="${escapeHtml(ov)}" ${String(val) === String(ov) ? 'selected' : ''}>${escapeHtml(ol)}</option>`
                ).join('');
                let swatches = '';
                if (key === 'palette' && PALETTES[val] && PALETTES[val].preview) {
                    swatches = `<div class="palette-swatches">${PALETTES[val].preview.map(c => `<span style="background:${c}"></span>`).join('')}</div>`;
                }
                return `
                    <label class="param-field">
                        <span class="param-label"><span>${escapeHtml(spec.label)}</span></span>
                        <select class="input" data-param="${escapeHtml(key)}" data-ptype="select">${opts}</select>
                        ${swatches}
                    </label>
                `;
            }

            if (spec.type === 'color') {
                return `
                    <label class="param-field">
                        <span class="param-label"><span>${escapeHtml(spec.label)}</span></span>
                        <div class="color-row">
                            <input type="color" data-param="${escapeHtml(key)}" data-ptype="color" value="${escapeHtml(val)}">
                            <span class="param-val" data-hex-for="${escapeHtml(key)}">${escapeHtml(val)}</span>
                        </div>
                    </label>
                `;
            }

            if (spec.type === 'bool') {
                return `
                    <label class="param-field full bool-label">
                        <input type="checkbox" data-param="${escapeHtml(key)}" data-ptype="bool" ${val ? 'checked' : ''}>
                        <span>${escapeHtml(spec.label)}</span>
                    </label>
                `;
            }

            return `
                <label class="param-field full">
                    <span class="param-label"><span>${escapeHtml(spec.label)}</span></span>
                    <input type="text" class="input" data-param="${escapeHtml(key)}" data-ptype="text"
                        maxlength="${spec.maxlength || 40}" value="${escapeHtml(val || '')}">
                </label>
            `;
        }).join('');
    }

    // --- Generate ---
    async function generateImage() {
        if (state.busy) return;
        if (!state.source) {
            showStatus('Primero subí o arrastrá una imagen para procesar.');
            return;
        }
        showStatus('');
        setBusy(true);

        try {
            const fd = new FormData();
            fd.append('source_id', state.source.source_id);
            fd.append('original_name', state.source.original_name);
            fd.append('maxwidth', el.optMaxWidth.value);
            fd.append('format', el.optFormat.value);
            fd.append('quality', el.optQuality.value);

            const cleanPipeline = state.pipeline.map(s => ({
                type: s.type,
                enabled: s.enabled,
                params: s.params,
            }));
            fd.append('pipeline', JSON.stringify(cleanPipeline));

            const res = await fetch('api.php?action=generate', { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.ok) throw new Error(data.error || 'Error al generar la imagen.');

            state.currentResult = data.result;
            state.viewMode = 'result';
            renderPreview();
            loadHistoryPage(1);
            showStatus(`¡Listo en ${data.result.elapsed_ms} ms!`, true);
        } catch (err) {
            showStatus(err.message || 'Error inesperado al procesar.');
        } finally {
            setBusy(false);
        }
    }

    function setBusy(flag) {
        state.busy = flag;
        el.btnGenerate.disabled = flag;
        el.btnGenerate.querySelector('.spinner').classList.toggle('hidden', !flag);
        el.btnGenerate.querySelector('.btn-label').textContent = flag ? 'Procesando…' : '⚡ Generar imagen';
        el.previewOverlay.classList.toggle('hidden', !flag);
    }

    // --- Preview & Compare ---
    function initPreview() {
        document.querySelectorAll('[data-view]').forEach(btn => {
            btn.addEventListener('click', () => {
                state.viewMode = btn.dataset.view;
                renderPreview();
            });
        });

        el.chkPixelated.addEventListener('change', () => {
            el.previewStage.classList.toggle('pixelated', el.chkPixelated.checked);
        });

        el.cmpRange.addEventListener('input', () => {
            const pct = Number(el.cmpRange.value);
            el.cmpBeforeClip.style.clipPath = `inset(0 ${100 - pct}% 0 0)`;
            el.cmpHandle.style.left = `${pct}%`;
        });

        el.btnUseAsInput.addEventListener('click', async () => {
            if (!state.currentResult) return;
            try {
                const fd = new FormData();
                fd.append('id', state.currentResult.id);
                const res = await fetch('api.php?action=promote', { method: 'POST', body: fd });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'No se pudo cargar como entrada.');
                setSource(data.upload);
                showStatus('Resultado cargado como nueva entrada. ¡Podés encadenar más filtros!', true);
            } catch (err) {
                showStatus(err.message);
            }
        });
    }

    function renderPreview() {
        document.querySelectorAll('[data-view]').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.view === state.viewMode);
        });

        const res = state.currentResult;
        const origUrl = (res && res.source_url) || (state.source && state.source.url) || null;
        const outUrl = res ? res.url : null;

        if (!outUrl && !origUrl) {
            el.previewPlaceholder.classList.remove('hidden');
            el.previewSingle.classList.add('hidden');
            el.previewCompare.classList.add('hidden');
            el.resultBar.classList.add('hidden');
            return;
        }

        el.previewPlaceholder.classList.add('hidden');

        if (state.viewMode === 'compare' && origUrl && outUrl) {
            el.previewSingle.classList.add('hidden');
            el.previewCompare.classList.remove('hidden');
            el.cmpBefore.src = origUrl;
            el.cmpAfter.src = outUrl;
        } else {
            el.previewCompare.classList.add('hidden');
            el.previewSingle.classList.remove('hidden');
            if (state.viewMode === 'original' && origUrl) {
                el.previewImg.src = origUrl;
            } else {
                el.previewImg.src = outUrl || origUrl;
            }
        }

        if (res) {
            el.resultBar.classList.remove('hidden');
            el.resultStats.textContent = `${res.width} × ${res.height} px · ${fmtBytes(res.bytes)} · ${String(res.format).toUpperCase()} · ${res.elapsed_ms} ms`;
            el.resultTags.innerHTML = (res.summary || []).map(t => `<span class="tag">${escapeHtml(t)}</span>`).join('');
            el.btnDownload.href = res.download_url;
        } else {
            el.resultBar.classList.add('hidden');
        }
    }

    // --- Paginated History ---
    async function loadHistoryPage(page = 1) {
        try {
            const res = await fetch(`api.php?action=history&page=${encodeURIComponent(page)}`);
            const data = await res.json();
            if (data.ok && data.history) {
                renderHistory(data.history);
                const url = new URL(window.location.href);
                if (data.history.page > 1) {
                    url.searchParams.set('page', String(data.history.page));
                } else {
                    url.searchParams.delete('page');
                }
                window.history.replaceState(null, '', url.toString());
            }
        } catch (_) {
            // Silencioso en caso de fallo transitorio
        }
    }

    function renderHistory(data) {
        state.historyPage = data.page;
        el.historyTotal.textContent = String(data.total);
        el.historyPageInfo.textContent = data.total > 0 ? `Página ${data.page} de ${data.total_pages}` : '';

        if (!data.items || data.items.length === 0) {
            el.historyGrid.innerHTML = '';
            el.historyEmpty.classList.remove('hidden');
            el.historyPagination.innerHTML = '';
            return;
        }

        el.historyEmpty.classList.add('hidden');
        el.historyGrid.innerHTML = data.items.map((item, idx) => `
            <article class="history-card" data-hidx="${idx}">
                <div class="history-thumb" data-act="view" title="Ver en vista previa">
                    <img src="${escapeHtml(item.thumb_url)}" alt="${escapeHtml(item.original_name)}" loading="lazy">
                    <span class="history-fmt">${escapeHtml(item.format)}</span>
                </div>
                <div class="history-body">
                    <div class="history-title" title="${escapeHtml(item.original_name)}">${escapeHtml(item.original_name)}</div>
                    <div class="history-meta">
                        <span>${item.width}×${item.height} · ${fmtBytes(item.bytes)}</span>
                        <span>${fmtDate(item.created_at)}</span>
                    </div>
                    <div class="history-tags">
                        ${(item.summary || []).slice(0, 3).map(t => `<span class="tag">${escapeHtml(t)}</span>`).join('')}
                    </div>
                    <div class="history-actions">
                        <button type="button" class="btn btn-sm" data-act="view" title="Ver resultado">👁 Ver</button>
                        <button type="button" class="btn btn-sm" data-act="recipe" title="Cargar esta combinación en el editor">⚙ Receta</button>
                        <a class="btn btn-sm btn-primary btn-icon" href="${escapeHtml(item.download_url)}" download title="Descargar">⬇</a>
                        <button type="button" class="btn btn-sm btn-danger-ghost btn-icon" data-act="delete" title="Eliminar">🗑</button>
                    </div>
                </div>
            </article>
        `).join('');

        el.historyGrid.querySelectorAll('.history-card').forEach(card => {
            const item = data.items[Number(card.dataset.hidx)];
            if (!item) return;

            card.querySelectorAll('[data-act="view"]').forEach(btn => {
                btn.addEventListener('click', () => {
                    state.currentResult = item;
                    state.viewMode = 'result';
                    renderPreview();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            });

            card.querySelector('[data-act="recipe"]').addEventListener('click', () => {
                loadPipelineRecipe(item.pipeline || []);
                if (item.maxwidth !== undefined) el.optMaxWidth.value = String(item.maxwidth);
                if (item.format) el.optFormat.value = String(item.format);
                if (item.quality) {
                    el.optQuality.value = String(item.quality);
                    el.qualityVal.textContent = `${item.quality}%`;
                }
                syncQualityVisibility();
                showStatus('Receta cargada en el pipeline.', true);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });

            card.querySelector('[data-act="delete"]').addEventListener('click', async () => {
                const fd = new FormData();
                fd.append('id', item.id);
                await fetch('api.php?action=delete', { method: 'POST', body: fd });
                if (state.currentResult && state.currentResult.id === item.id) {
                    state.currentResult = null;
                    renderPreview();
                }
                loadHistoryPage(state.historyPage);
            });
        });

        renderPagination(data.page, data.total_pages);
    }

    function renderPagination(current, total) {
        if (total <= 1) {
            el.historyPagination.innerHTML = '';
            return;
        }

        const parts = [];
        parts.push(`<button type="button" class="page-btn" data-page="${current - 1}" ${current <= 1 ? 'disabled' : ''}>« Anterior</button>`);

        const pages = new Set([1, total, current - 2, current - 1, current, current + 1, current + 2]);
        const sorted = Array.from(pages).filter(p => p >= 1 && p <= total).sort((a, b) => a - b);

        let prev = 0;
        sorted.forEach(p => {
            if (prev && p - prev > 1) {
                parts.push('<span class="page-dots">…</span>');
            }
            parts.push(`<button type="button" class="page-btn ${p === current ? 'active' : ''}" data-page="${p}">${p}</button>`);
            prev = p;
        });

        parts.push(`<button type="button" class="page-btn" data-page="${current + 1}" ${current >= total ? 'disabled' : ''}>Siguiente »</button>`);

        el.historyPagination.innerHTML = parts.join('');
        el.historyPagination.querySelectorAll('[data-page]').forEach(btn => {
            btn.addEventListener('click', () => {
                const p = Number(btn.dataset.page);
                if (p >= 1 && p <= total) loadHistoryPage(p);
            });
        });
    }

    function syncQualityVisibility() {
        const isPng = el.optFormat.value === 'png';
        el.qualityField.style.opacity = isPng ? '0.45' : '1';
        el.optQuality.disabled = isPng;
    }

    // --- Init ---
    function init() {
        initThemes();
        initDropzone();
        renderPresets();
        initCatalog();
        initPreview();

        el.optFormat.addEventListener('change', syncQualityVisibility);
        el.optQuality.addEventListener('input', () => {
            el.qualityVal.textContent = `${el.optQuality.value}%`;
        });
        syncQualityVisibility();

        el.btnClearPipeline.addEventListener('click', () => {
            state.pipeline = [];
            renderPipeline();
        });

        el.btnGenerate.addEventListener('click', generateImage);
        window.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                generateImage();
            }
        });

        el.btnRefreshHistory.addEventListener('click', () => loadHistoryPage(state.historyPage));
        el.btnClearHistory.addEventListener('click', async () => {
            if (!window.confirm('¿Eliminar todas las imágenes generadas del historial temporal?')) return;
            await fetch('api.php?action=clear', { method: 'POST' });
            state.currentResult = null;
            renderPreview();
            loadHistoryPage(1);
        });

        // Arrancar con el clásico combo CGA + CRT listo para probar
        if (PRESETS.length > 0) {
            loadPipelineRecipe(PRESETS[0].pipeline);
        }

        if (BOOT.initial_history) {
            renderHistory(BOOT.initial_history);
        } else {
            loadHistoryPage(1);
        }
    }

    init();
})();
