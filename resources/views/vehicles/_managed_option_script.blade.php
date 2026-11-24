<script>
    (function () {
        const textCollator = new Intl.Collator(undefined, { sensitivity: 'base' });

        function normalizeValue(value) {
            return String(value ?? '').replace(/\s+/g, ' ').trim();
        }

        function sameValue(left, right) {
            return normalizeValue(left).toLowerCase() === normalizeValue(right).toLowerCase();
        }

        function storageKey(category) {
            return `i-monitor.vehicle-form-options.${category}`;
        }

        function readState(category) {
            try {
                const raw = window.localStorage.getItem(storageKey(category));
                const parsed = raw ? JSON.parse(raw) : {};

                return {
                    added: Array.isArray(parsed.added) ? parsed.added.map(normalizeValue).filter(Boolean) : [],
                    removed: Array.isArray(parsed.removed) ? parsed.removed.map(normalizeValue).filter(Boolean) : [],
                };
            } catch (error) {
                return { added: [], removed: [] };
            }
        }

        function writeState(category, state) {
            window.localStorage.setItem(storageKey(category), JSON.stringify({
                added: Array.from(new Set((state.added || []).map(normalizeValue).filter(Boolean))),
                removed: Array.from(new Set((state.removed || []).map(normalizeValue).filter(Boolean))),
            }));
        }

        function uniqueSorted(values) {
            const seen = new Map();

            values.forEach(value => {
                const normalized = normalizeValue(value);
                if (!normalized) {
                    return;
                }

                const key = normalized.toLowerCase();
                if (!seen.has(key)) {
                    seen.set(key, normalized);
                }
            });

            return Array.from(seen.values()).sort((left, right) => textCollator.compare(left, right));
        }

        function getManagerValue(manager) {
            return normalizeValue(manager.querySelector('.vehicle-option-manager__value')?.value || manager.dataset.selectedValue);
        }

        function setManagerValue(manager, value) {
            const normalized = normalizeValue(value);
            const input = manager.querySelector('.vehicle-option-manager__value');
            const toggle = manager.querySelector('.vehicle-option-manager__toggle');
            const toggleValue = manager.querySelector('.vehicle-option-manager__toggle-value');
            const placeholderText = manager.dataset.placeholderText || 'Select an option';
            const previousValue = normalizeValue(input?.value || '');

            if (input) {
                input.value = normalized;
            }

            manager.dataset.selectedValue = normalized;

            if (toggleValue) {
                if (toggleValue instanceof HTMLInputElement) {
                    toggleValue.value = normalized;
                } else {
                    toggleValue.textContent = normalized || placeholderText;
                }
                toggleValue.title = normalized || placeholderText;
            }
            toggle?.classList.toggle('is-placeholder', !normalized);

            if (input && previousValue !== normalized) {
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function setFeedback(manager, message, type) {
            const feedback = manager.querySelector('.vehicle-option-manager__feedback');
            if (!feedback) return;

            feedback.textContent = message;
            feedback.classList.remove('hidden', 'vehicle-option-manager__feedback--success', 'vehicle-option-manager__feedback--error');
            feedback.classList.add(type === 'error' ? 'vehicle-option-manager__feedback--error' : 'vehicle-option-manager__feedback--success');
        }

        function clearFeedback(manager) {
            const feedback = manager.querySelector('.vehicle-option-manager__feedback');
            if (!feedback) return;

            feedback.textContent = '';
            feedback.classList.add('hidden');
            feedback.classList.remove('vehicle-option-manager__feedback--success', 'vehicle-option-manager__feedback--error');
        }

        function setOpenState(manager, isOpen) {
            const panel = manager.querySelector('.vehicle-option-manager__panel');
            const toggle = manager.querySelector('.vehicle-option-manager__toggle');
            const search = manager.querySelector('.vehicle-option-manager__toggle-value');

            manager.classList.toggle('is-open', isOpen);

            if (panel) {
                panel.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
            }

            if (toggle) {
                toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            }

            if (search) {
                search.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            }

            if (isOpen) {
                positionPanel(manager);
                window.requestAnimationFrame(() => {
                    if (search instanceof HTMLInputElement) {
                        search.focus();
                        search.select();
                    } else {
                        toggle?.focus();
                    }
                });
            } else if (search instanceof HTMLInputElement) {
                search.value = getManagerValue(manager);
            }
        }

        function isOpen(manager) {
            return manager.classList.contains('is-open');
        }

        function getBaseOptions(manager) {
            try {
                const raw = manager.dataset.baseOptions || '[]';
                const parsed = JSON.parse(raw);
                return Array.isArray(parsed) ? parsed.map(normalizeValue).filter(Boolean) : [];
            } catch (error) {
                return [];
            }
        }

        function getSearchValue(manager) {
            const search = manager.querySelector('.vehicle-option-manager__toggle-value');
            return search instanceof HTMLInputElement ? normalizeValue(search.value).toLowerCase() : '';
        }

        function positionPanel(manager) {
            const panel = manager.querySelector('.vehicle-option-manager__panel');
            const toggle = manager.querySelector('.vehicle-option-manager__toggle');

            if (!panel || !toggle) {
                return;
            }

            manager.classList.remove('is-open-up');

            const viewportHeight = window.innerHeight || document.documentElement.clientHeight;
            const toggleRect = toggle.getBoundingClientRect();
            const estimatedHeight = Math.min(panel.scrollHeight || 0, 448);
            const spaceBelow = viewportHeight - toggleRect.bottom;
            const spaceAbove = toggleRect.top;
            const shouldOpenUp = spaceBelow < Math.min(estimatedHeight + 16, 260) && spaceAbove > spaceBelow;

            manager.classList.toggle('is-open-up', shouldOpenUp);
        }

        function renderOptions(manager) {
            const list = manager.querySelector('.vehicle-option-manager__list');
            const emptyState = manager.querySelector('.vehicle-option-manager__empty');
            const category = manager.dataset.optionCategory;
            const state = readState(category);
            const selectedValue = getManagerValue(manager);
            const searchValue = getSearchValue(manager);
            const baseOptions = getBaseOptions(manager);
            const merged = uniqueSorted([...baseOptions, ...state.added, selectedValue]);
            const removed = state.removed.map(normalizeValue).filter(Boolean);
            const visibleValues = merged.filter(value => {
                if (!value) {
                    return false;
                }

                const isRemoved = removed.some(removedValue => sameValue(removedValue, value));
                if (isRemoved && !sameValue(value, selectedValue)) {
                    return false;
                }

                if (searchValue && !value.toLowerCase().includes(searchValue)) {
                    return false;
                }

                return true;
            });

            if (!list || !emptyState) {
                return;
            }

            list.innerHTML = '';

            if (visibleValues.length === 0) {
                emptyState.classList.remove('hidden');
            } else {
                emptyState.classList.add('hidden');
                visibleValues.forEach(value => {
                    const row = document.createElement('div');
                    row.className = 'flex items-center gap-1 mb-1';

                    const optionButton = document.createElement('button');
                    optionButton.type = 'button';
                    optionButton.className = 'vehicle-option-manager__option flex-1';
                    optionButton.dataset.optionValue = value;
                    optionButton.setAttribute('role', 'option');
                    optionButton.setAttribute('aria-selected', sameValue(value, selectedValue) ? 'true' : 'false');
                    if (sameValue(value, selectedValue)) {
                        optionButton.classList.add('is-selected');
                    }

                    const label = document.createElement('span');
                    label.className = 'vehicle-option-manager__option-value';
                    label.textContent = value;

                    const check = document.createElement('span');
                    check.className = 'vehicle-option-manager__option-check';
                    check.textContent = 'Selected';

                    optionButton.appendChild(label);
                    optionButton.appendChild(check);
                    optionButton.addEventListener('click', function () {
                        selectOption(manager, value);
                    });

                    const deleteBtn = document.createElement('button');
                    deleteBtn.type = 'button';
                    deleteBtn.className = 'flex-shrink-0 text-red-400 hover:text-red-600 p-1.5 rounded hover:bg-red-50 transition-colors ml-1';
                    deleteBtn.innerHTML = '<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>';
                    deleteBtn.title = 'Delete option';
                    
                    deleteBtn.addEventListener('click', async function(e) {
                        e.stopPropagation();
                        const confirmed = await AppDialog.confirm({
                            title: 'Delete this item?',
                            message: 'This action cannot be undone.',
                            confirmText: 'Delete',
                            cancelText: 'Cancel',
                            variant: 'danger',
                            record: value
                        });

                        if (confirmed) {
                            deleteOptionValue(manager, value);
                        }
                    });

                    row.appendChild(optionButton);
                    row.appendChild(deleteBtn);
                    list.appendChild(row);
                });
            }
        }

        function refreshManager(manager) {
            renderOptions(manager);
            setManagerValue(manager, getManagerValue(manager));
            if (isOpen(manager)) {
                positionPanel(manager);
            }
        }

        function selectOption(manager, value) {
            setManagerValue(manager, value);
            clearFeedback(manager);

            renderOptions(manager);
            setOpenState(manager, false);
        }

        function addOption(manager) {
            const input = manager.querySelector('.vehicle-option-manager__input');
            const category = manager.dataset.optionCategory;
            const value = normalizeValue(input?.value);

            if (!value) {
                setFeedback(manager, 'Enter a value before adding.', 'error');
                input?.focus();
                return;
            }

            const state = readState(category);
            const currentOptions = uniqueSorted([...getBaseOptions(manager), ...state.added, getManagerValue(manager)]);

            if (currentOptions.some(existing => sameValue(existing, value) && !state.removed.some(removedValue => sameValue(removedValue, value)))) {
                setManagerValue(manager, value);
                if (input) {
                    input.value = '';
                }
                clearFeedback(manager);
    
                setOpenState(manager, true);
                return;
            }

            state.added = state.added.filter(item => !sameValue(item, value));
            state.removed = state.removed.filter(item => !sameValue(item, value));
            state.added.push(value);
            writeState(category, state);

            setManagerValue(manager, value);
            if (input) {
                input.value = '';
            }

            clearFeedback(manager);
            renderOptions(manager);
            setOpenState(manager, true);
            setFeedback(manager, 'Option added for this browser.', 'success');
        }

        function deleteOptionValue(manager, value) {
            const category = manager.dataset.optionCategory;

            if (!value) {
                return;
            }

            const state = readState(category);
            state.added = state.added.filter(item => !sameValue(item, value));
            state.removed = state.removed.filter(item => !sameValue(item, value));
            state.removed.push(value);
            writeState(category, state);

            if (sameValue(getManagerValue(manager), value)) {
                setManagerValue(manager, '');
            }

            clearFeedback(manager);
            renderOptions(manager);
            setOpenState(manager, true);
            // After the list is re-rendered and panel is open, recalculate panel position to avoid misalignment
            positionPanel(manager);
            setFeedback(manager, `"${value}" removed from future choices.`, 'success');
        }

        document.querySelectorAll('.vehicle-option-manager').forEach(manager => {
            const toggle = manager.querySelector('.vehicle-option-manager__toggle');
            const searchInput = manager.querySelector('.vehicle-option-manager__toggle-value');
            const addInput = manager.querySelector('.vehicle-option-manager__input');
            const addButton = manager.querySelector('.vehicle-option-manager__add');
            const selectedValue = normalizeValue(manager.dataset.selectedValue);

            setManagerValue(manager, selectedValue);
            renderOptions(manager);
            setOpenState(manager, false);

            toggle?.addEventListener('click', function () {
                if (!isOpen(manager)) {
                    document.querySelectorAll('.vehicle-option-manager.is-open').forEach(other => {
                        if (other !== manager) setOpenState(other, false);
                    });
                    setOpenState(manager, true);
                    refreshManager(manager);
                }
            });

            if (searchInput instanceof HTMLInputElement) searchInput.addEventListener('input', function () {
                if (!isOpen(manager)) {
                    setOpenState(manager, true);
                }
                renderOptions(manager);
            });

            addButton?.addEventListener('click', function () {
                addOption(manager);
            });

            if (searchInput instanceof HTMLInputElement) searchInput.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    manager.querySelector('.vehicle-option-manager__option')?.click();
                }
            });

            addInput?.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    addOption(manager);
                }
            });

            const parentForm = manager.closest('form');
            if (parentForm && !parentForm.dataset.vehicleOptionManagerResetBound) {
                parentForm.dataset.vehicleOptionManagerResetBound = 'true';
                parentForm.addEventListener('reset', function () {
                    window.requestAnimationFrame(() => {
                        parentForm.querySelectorAll('.vehicle-option-manager').forEach(item => {
                            const hiddenInput = item.querySelector('.vehicle-option-manager__value');
                            const search = item.querySelector('.vehicle-option-manager__toggle-value');
                            const addInput = item.querySelector('.vehicle-option-manager__input');
                            if (search instanceof HTMLInputElement) search.value = '';
                            if (addInput) addInput.value = '';
                            item.dataset.selectedValue = normalizeValue(hiddenInput?.value || '');
                            clearFeedback(item);
                            refreshManager(item);
                            setOpenState(item, false);
                        });
                    });
                });
            }
        });

        document.addEventListener('click', function (event) {
            document.querySelectorAll('.vehicle-option-manager.is-open').forEach(manager => {
                if (!manager.contains(event.target)) {
                    setOpenState(manager, false);
                }
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') {
                return;
            }

            document.querySelectorAll('.vehicle-option-manager.is-open').forEach(manager => {
                setOpenState(manager, false);
            });
        });

        window.addEventListener('resize', function () {
            document.querySelectorAll('.vehicle-option-manager.is-open').forEach(manager => {
                positionPanel(manager);
            });
        });
    })();
</script>
