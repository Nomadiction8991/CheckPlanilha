@extends('layouts.migration')

@section('title', 'Copiar Etiquetas | ' . config('app.name'))

@section('content')
    @php
        $selectedDependencyId = $data['selected_dependency_id'];
        $manualCodes = collect($manualCodes ?? [])->values()->all();
        $verifiedCodes = trim((string) ($data['codes'] ?? ''));
        $verifiedCodesList = $verifiedCodes !== ''
            ? array_values(array_filter(array_map('trim', preg_split('/[,\n\r]+/', $verifiedCodes) ?: [])))
            : [];
        $allCodesList = array_values(array_unique(array_merge($verifiedCodesList, $manualCodes)));
        $churchCode = trim((string) data_get($data, 'church.codigo', ''));
    @endphp

    <style>
        .manual-label-controls { display: flex; flex-wrap: wrap; align-items: end; gap: 12px; }
        .manual-label-controls label { flex: 1 1 12ch; min-width: 0; max-width: 100%; }
        .manual-label-controls input { width: 100%; min-width: 0; max-width: 100%; min-height: 44px; }
        .manual-label-controls button { flex: 0 0 auto; }
        #labels-church-select { min-height: 44px; }
        .manual-tag-list { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 16px; }
        .manual-tag-chip { display: inline-flex; align-items: center; gap: 8px; padding-left: 12px; border: 1px solid var(--line); border-radius: var(--radius-sm); background: var(--surface); color: var(--ink); font-weight: 600; }
        .manual-tag-chip button { min-width: 44px; min-height: 44px; border: 0; background: transparent; color: var(--ink); cursor: pointer; }
        .manual-tag-chip button:hover { color: var(--ui-danger); }
        .manual-tag-chip button:focus-visible { outline: 3px solid var(--ui-focus); outline-offset: 2px; }
        .manual-tag-empty { color: var(--muted); margin-top: 10px; }
        .label-output-grid { display: grid; gap: 16px; }
        .label-output-card { display: grid; gap: 12px; padding: 16px; border: 1px solid var(--line); border-radius: var(--radius-md); background: var(--surface); box-shadow: var(--shadow-card); }
        .label-output-card h3, .label-output-card p { margin: 0; }
        .label-output-card p { color: var(--muted); }
        .label-output-card textarea { min-height: 108px; resize: vertical; }
        .label-output-card .btn:not(.primary) { color: var(--ui-text); }
    </style>

    @if (session('status'))
        <div class="flash-stack">
            <div class="flash {{ session('status_type', 'success') === 'error' ? 'error' : 'success' }}">
                <strong>{{ session('status') }}</strong>
            </div>
        </div>
    @endif

    <section class="section">
        <div class="filters" data-sticky-filters>
            <form method="GET" action="{{ route('migration.labels.index') }}" data-labels-filter-form data-labels-filter-autosubmit>
                <div class="filters-bar">
                    <div class="filters-search">

                    <label for="labels-church-search">
                        Buscar igreja
                        <input
                            id="labels-church-search"
                            type="search"
                            placeholder="Digite para filtrar"
                            autocomplete="off"
                            aria-controls="labels-church-select"
                            data-labels-church-search data-filter-search
                        >
                    </label></div>
                    <button type="submit" class="btn primary"><span class="material-symbols-outlined" aria-hidden="true">search</span><span class="mobile-action-text">Buscar</span></button>
                    <button type="button" class="btn" data-filter-open aria-haspopup="dialog" aria-controls="filtros-labels"><span class="material-symbols-outlined" aria-hidden="true">tune</span><span class="mobile-action-text">Filtros</span></button>
                </div>
                <dialog id="filtros-labels" class="filters-dialog" aria-labelledby="filtros-labels-titulo" data-filter-dialog>
                    <header class="filters-dialog-head"><h2 id="filtros-labels-titulo">Filtros</h2><button type="button" class="btn ghost" data-filter-close aria-label="Fechar filtros"><span class="material-symbols-outlined" aria-hidden="true">close</span></button></header>
                    <div class="filters-dialog-fields">
                        <label for="labels-admin-search">
                        Buscar administração
                        <input
                            id="labels-admin-search"
                            type="search"
                            placeholder="Digite para filtrar"
                            autocomplete="off"
                            aria-controls="labels-admin-select"
                            data-labels-admin-search
                        >
                    </label>
                    <label class="filters-principal">
                        Administração
                        <select id="labels-admin-select" name="administracao_id" data-labels-admin-select data-labels-server-filter>
                            <option value="">Todas as administrações</option>
                            @foreach ($administrations ?? [] as $administration)
                                <option value="{{ $administration->id }}" @selected((int) ($selectedAdministrationId ?? 0) === (int) $administration->id)>
                                    #{{ $administration->id }} - {{ $administration->descricao }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="filters-principal">
                        Estado (UF)
                        <select name="estado" id="labels-estado-select" data-labels-server-filter>
                            <option value="">Todos os estados</option>
                            @foreach ($states ?? (array) config('brazil.states', []) as $stateCode => $stateLabel)
                                <option value="{{ $stateCode }}" @selected(($selectedState ?? '') === $stateCode)>
                                    {{ $stateCode }} - {{ $stateLabel }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="filters-principal">
                        Igreja
                        <select id="labels-church-select" name="comum_id" data-labels-church-select>
                            <option value="">Selecione uma igreja</option>
                            @foreach ($churches as $church)
                                <option value="{{ $church->id }}" @selected((int) $churchId === (int) $church->id)>
                                    {{ $church->codigo }} - {{ $church->descricao }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label>
                        Dependência
                        <select name="dependencia" data-labels-server-filter @disabled($churchId === null)>
                            <option value="">Todas as dependências</option>
                            @foreach ($data['dependencies'] as $dependency)
                                <option value="{{ $dependency['id'] }}" @selected((string) $selectedDependencyId === (string) $dependency['id'])>
                                    {{ $dependency['descricao'] }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    </div>
                    <footer class="filters-dialog-actions">
                        <a class="btn" href="{{ route('migration.labels.index') }}"><span class="material-symbols-outlined" aria-hidden="true">filter_alt_off</span>Limpar</a>
                        <button type="submit" class="btn primary"><span class="material-symbols-outlined" aria-hidden="true">check</span>Aplicar filtros</button>
                    </footer>
                </dialog>
            </form>
            <script>
                (() => {
                    const form = document.querySelector('[data-labels-filter-form][data-labels-filter-autosubmit]');
                    if (!form) {
                        return;
                    }

                    const submitButton = form.querySelector('button[type="submit"]');
                    const serverSelects = form.querySelectorAll('[data-labels-server-filter]');
                    let submitTimer = 0;
                    let lastSignature = new URLSearchParams(new FormData(form)).toString();

                    const getSignature = () => new URLSearchParams(new FormData(form)).toString();
                    const resetPage = () => {
                        ['page', 'pagina'].forEach((pageName) => {
                            form.querySelectorAll(`[name="${pageName}"]`).forEach((field) => {
                                field.value = '';
                                field.disabled = true;
                            });
                        });
                    };
                    const submitLabelsIfChanged = () => {
                        submitTimer = 0;
                        const signature = getSignature();
                        if (signature === lastSignature) {
                            return;
                        }

                        lastSignature = signature;
                        resetPage();
                        form.dataset.labelsFilterSubmitting = 'true';
                        window.showToast?.('Atualizando etiquetas…', { tipo: 'info' });
                        if (submitButton) {
                            submitButton.disabled = true;
                            submitButton.setAttribute('aria-busy', 'true');
                        }

                        if (typeof form.requestSubmit === 'function') {
                            form.requestSubmit();
                        } else {
                            form.submit();
                        }
                    };
                    const scheduleSubmit = (delay) => {
                        window.clearTimeout(submitTimer);
                        submitTimer = window.setTimeout(submitLabelsIfChanged, delay);
                    };

                    form.addEventListener('submit', () => {
                        window.clearTimeout(submitTimer);
                        form.dataset.labelsFilterSubmitting = 'true';
                    });
                })();
            </script>
            <script>
                (() => {
                    const adminSearch = document.querySelector('[data-labels-admin-search]');
                    const adminSelect = document.querySelector('[data-labels-admin-select]');
                    if (adminSearch && adminSelect) {
                        const adminOptions = Array.from(adminSelect.options);
                        const adminPlaceholder = adminOptions.find((o) => o.value === '');
                        const realAdminOptions = adminOptions.filter((o) => o.value !== '');
                        const applyAdminFilter = () => {
                            const term = adminSearch.value.trim().toLowerCase();
                            let visible = 0;
                            realAdminOptions.forEach((opt) => {
                                const match = term === '' || opt.textContent.toLowerCase().includes(term);
                                opt.hidden = !match;
                                opt.disabled = !match;
                                if (match) visible += 1;
                            });
                            if (adminSelect.value !== '' && adminSelect.options[adminSelect.selectedIndex]?.hidden) {
                                adminSelect.value = '';
                                adminSelect.dispatchEvent(new Event('change', { bubbles: true }));
                            }
                            if (visible === 0 && term !== '') {
                                window.showToast?.('Nenhuma administração encontrada para "' + adminSearch.value.trim() + '".', { tipo: 'info' });
                                adminSelect.disabled = true;
                            } else {
                                adminSelect.disabled = false;
                                if (adminPlaceholder) { adminPlaceholder.hidden = false; adminPlaceholder.disabled = false; }
                            }
                        };
                        adminSearch.addEventListener('input', applyAdminFilter);
                        adminSearch.addEventListener('search', applyAdminFilter);
                    }

                    const search = document.querySelector('[data-labels-church-search]');
                    const select = document.querySelector('[data-labels-church-select]');
                    if (!search || !select) return;
                    const options = Array.from(select.options);
                    const placeholder = options.find((o) => o.value === '');
                    const churchOptions = options.filter((o) => o.value !== '');
                    const applyFilter = () => {
                        const term = search.value.trim().toLowerCase();
                        let visible = 0;
                        churchOptions.forEach((opt) => {
                            const match = term === '' || opt.textContent.toLowerCase().includes(term);
                            opt.hidden = !match;
                            opt.disabled = !match;
                            if (match) visible += 1;
                        });
                        if (select.value !== '' && select.options[select.selectedIndex]?.hidden) {
                            select.value = '';
                            select.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                        if (visible === 0 && term !== '') {
                            window.showToast?.('Nenhuma igreja encontrada para "' + search.value.trim() + '".', { tipo: 'info' });
                            select.disabled = true;
                        } else {
                            select.disabled = false;
                            if (placeholder) { placeholder.hidden = false; placeholder.disabled = false; }
                        }
                    };
                    search.addEventListener('input', applyFilter);
                    search.addEventListener('search', applyFilter);
                })();
            </script>
        </div>
    </section>

    @if (session('is_admin') || data_get(session('legacy_permissions', []), 'products.edit', false))
        <section class="section">
            <div class="filters">
                <div style="grid-column: 1 / -1;">
                    <div
                        class="manual-label-controls"
                        data-manual-labels-root
                        data-church-id="{{ $churchId ?? '' }}"
                        data-dependency-id="{{ $selectedDependencyId ?? '' }}"
                        data-church-code="{{ $churchCode }}"
                        data-save-url="{{ route('migration.labels.manual.store') }}"
                        data-csrf-token="{{ csrf_token() }}"
                        @disabled($churchId === null)
                    >
                        <label for="manualLabelNumberInput">Código
                        <input
                            id="manualLabelNumberInput"
                            type="text"
                            inputmode="numeric"
                            maxlength="6"
                            placeholder="233"
                            @disabled($churchId === null)
                        ></label>
                        <button class="btn primary" id="addManualLabelButton" type="button" @disabled($churchId === null)>Adicionar</button>
                    </div>
                </div>

                <div id="manualLabelChipList" class="manual-tag-list" style="grid-column: 1 / -1;">
                    @forelse ($manualCodes as $manualCode)
                        <span class="manual-tag-chip">
                            <span>{{ $manualCode }}</span>
                            <button type="button" aria-label="Remover {{ $manualCode }}">x</button>
                        </span>
                    @empty
                        <div class="manual-tag-empty">Nenhuma etiqueta manual salva ainda.</div>
                    @endforelse
                </div>
                <p class="product-edit-note" style="grid-column: 1 / -1; margin: 0;">
                    Digite só o número final. O sistema completa com a igreja atual, grava automaticamente e permite remover
                    cada etiqueta pelo botão x.
                </p>
            </div>
        </section>
    @endif

    <section class="section">
        <div class="label-output-grid">
            <div class="label-output-card">
                <h3>Manuais</h3>
                <p>Etiquetas adicionadas pelo usuário e salvas automaticamente.</p>
                <textarea id="manualCodesField" aria-label="Etiquetas manuais" rows="5" readonly onclick="this.select()">{{ implode(', ', $manualCodes) }}</textarea>
                <div class="actions">
                    <button class="btn" id="copyManualLabelsButton" type="button" @disabled($manualCodes === [])>Copiar manuais</button>
                </div>
            </div>

            <div class="label-output-card">
                <h3>Verificados</h3>
                <p>Códigos gerados pelos produtos marcados para etiqueta.</p>
                <textarea id="verifiedCodesField" aria-label="Etiquetas verificadas" rows="6" readonly onclick="this.select()">{{ $verifiedCodes }}</textarea>
                <div class="actions">
                    <button class="btn primary" id="copyCodesButton" type="button">Copiar verificados</button>
                </div>
            </div>

            <div class="label-output-card">
                <h3>Todos</h3>
                <p>União dos códigos verificados com os manuais, sem duplicar.</p>
                <textarea id="allCodesField" aria-label="Todas as etiquetas" rows="7" readonly onclick="this.select()">{{ implode(', ', $allCodesList) }}</textarea>
                <div class="actions">
                    <button class="btn" id="copyAllLabelsButton" type="button">Copiar todos</button>
                </div>
            </div>
        </div>

        @if ($data['products'] === [])
            <div class="empty-state" style="margin-top: 16px;">
                <strong>Nenhum produto disponível para etiquetas.</strong>
                <p>
                    @if ($churchId === null)
                        Selecione uma igreja acima para carregar as etiquetas.
                    @elseif ($selectedDependencyId)
                        Não há produtos marcados para etiqueta na dependência selecionada.
                    @else
                        Marque produtos com o ícone de etiqueta para gerar a lista de códigos.
                    @endif
                </p>
            </div>
        @endif
    </section>

    <script>
        (() => {
            const root = document.querySelector('[data-manual-labels-root]');
            const chipList = document.getElementById('manualLabelChipList');
            const addButton = document.getElementById('addManualLabelButton');
            const input = document.getElementById('manualLabelNumberInput');
            const codesButton = document.getElementById('copyCodesButton');
            const allButton = document.getElementById('copyAllLabelsButton');
            const manualButton = document.getElementById('copyManualLabelsButton');
            const verifiedField = document.getElementById('verifiedCodesField');
            const manualField = document.getElementById('manualCodesField');
            const allField = document.getElementById('allCodesField');

            const config = root ? {
                churchId: Number(root.dataset.churchId || 0),
                dependencyId: root.dataset.dependencyId !== '' ? Number(root.dataset.dependencyId) : null,
                churchCode: root.dataset.churchCode || '',
                saveUrl: root.dataset.saveUrl || '',
                csrfToken: root.dataset.csrfToken || '',
            } : null;

            let manualCodes = @json(array_values($manualCodes));
            let verifiedCodes = @json(array_values($verifiedCodesList));

            const renderChips = () => {
                if (!chipList) {
                    return;
                }

                chipList.innerHTML = '';

                if (!manualCodes.length) {
                    chipList.innerHTML = '<div class="manual-tag-empty">Nenhuma etiqueta manual salva ainda.</div>';
                    if (manualButton) {
                        manualButton.disabled = true;
                    }
                    return;
                }

                if (manualButton) {
                    manualButton.disabled = false;
                }

                manualCodes.forEach((code) => {
                    const chip = document.createElement('span');
                    chip.className = 'manual-tag-chip';
                    chip.innerHTML = `<span>${code}</span>`;

                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.setAttribute('aria-label', `Remover ${code}`);
                    remove.textContent = 'x';
                    remove.addEventListener('click', () => persistManualCode('remove', code));

                    chip.appendChild(remove);
                    chipList.appendChild(chip);
                });
            };

            const syncOutputs = () => {
                if (manualField) {
                    manualField.value = manualCodes.join(', ');
                }

                if (verifiedField) {
                    verifiedField.value = verifiedCodes.join(', ');
                }

                if (allField) {
                    const merged = [...verifiedCodes, ...manualCodes];
                    allField.value = Array.from(new Set(merged)).join(', ');
                }
            };

            const normalizeNumber = (value) => value.replace(/\D+/g, '').slice(0, 6);

            const formatCode = (number) => {
                if (!config || config.churchCode === '') {
                    return '';
                }

                return `${config.churchCode.toUpperCase().trim()}/${number.padStart(6, '0')}`;
            };

            const copyText = async (text, button, successText) => {
                try {
                    await navigator.clipboard.writeText(text);
                    window.showToast?.(successText, { tipo: 'sucesso' });
                } catch (error) {
                    window.showToast?.('Falha ao copiar', { tipo: 'erro' });
                }

                window.setTimeout(() => {
                    if (button === manualButton) {
                        button.textContent = 'Copiar manuais';
                        return;
                    }

                    if (button === allButton) {
                        button.textContent = 'Copiar tudo';
                        return;
                    }

                    button.textContent = 'Copiar códigos gerados';
                }, 1600);
            };

            const persistManualCode = async (action, codeOrNumber) => {
                if (!config || config.saveUrl === '' || config.churchId <= 0) {
                    return;
                }

                const payload = new FormData();
                payload.append('_token', config.csrfToken);
                payload.append('comum_id', String(config.churchId));
                if (config.dependencyId !== null) {
                    payload.append('dependencia_id', String(config.dependencyId));
                }

                const normalizedNumber = action === 'add'
                    ? normalizeNumber(String(codeOrNumber))
                    : String(codeOrNumber).split('/').pop()?.replace(/\D+/g, '').slice(0, 6) || '';

                if (normalizedNumber === '') {
                    return;
                }

                payload.append('numero', normalizedNumber);
                payload.append('action', action);

                const response = await fetch(config.saveUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: payload,
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok || data.success !== true) {
                    window.showToast?.(data.message || 'Não foi possível salvar a etiqueta.', { tipo: 'erro' });
                    return;
                }
                window.showToast?.(action === 'add' ? 'Etiqueta adicionada.' : 'Etiqueta removida.', { tipo: 'sucesso' });

                manualCodes = Array.isArray(data.codes) ? data.codes : manualCodes;
                renderChips();
                syncOutputs();
                if (input) {
                    input.value = '';
                    input.focus();
                }
            };

            if (input) {
                input.addEventListener('input', () => {
                    const normalized = normalizeNumber(input.value);
                    if (input.value !== normalized) {
                        input.value = normalized;
                    }
                });

                input.addEventListener('keydown', async (event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        const normalized = normalizeNumber(input.value);
                        if (normalized !== '') {
                            await persistManualCode('add', normalized);
                        }
                    }
                });
            }

            if (addButton) {
                addButton.addEventListener('click', async () => {
                    const normalized = input ? normalizeNumber(input.value) : '';
                    if (normalized === '') {
                        if (input) {
                            input.focus();
                        }
                        return;
                    }

                    await persistManualCode('add', normalized);
                });
            }

            if (manualButton) {
                manualButton.addEventListener('click', async () => {
                    const manualLabels = manualCodes.join(', ');
                    if (manualLabels === '') {
                        if (input) {
                            input.focus();
                        }
                        return;
                    }

                    await copyText(manualLabels, manualButton, 'Manuais copiados');
                });
            }

            if (codesButton && verifiedField) {
                codesButton.addEventListener('click', async () => {
                    verifiedField.select();
                    await copyText(verifiedField.value, codesButton, 'Verificados copiados');
                });
            }

            if (allButton && allField) {
                allButton.addEventListener('click', async () => {
                    const text = allField.value.trim();

                    if (text === '') {
                        if (input) {
                            input.focus();
                        }
                        return;
                    }

                    await copyText(text, allButton, 'Todos copiados');
                });
            }

            renderChips();
            syncOutputs();
        })();
    </script>
    @include('partials.filter-autosubmit')
@endsection
