<script>
    (function () {
        const textCollator = new Intl.Collator(undefined, { sensitivity: 'base' });

        function normalizeValue(value) {
            return String(value ?? '').replace(/\s+/g, ' ').trim();
        }

        function sameValue(left, right) {
            return normalizeValue(left).toLowerCase() === normalizeValue(right).toLowerCase();
        }

        const sharedOptions = new Map();

        function isDepartmentCategory(category) {
            return category === 'department_name' || category === 'assigned_to';
        }

        function uppercaseTypedValue(input) {
            const start = input.selectionStart;
            const end = input.selectionEnd;
            const uppercase = input.value.toUpperCase();
            if (input.value === uppercase) return;
            input.value = uppercase;
            if (start !== null && end !== null) input.setSelectionRange(start, end);
        }

        async function refreshDepartmentOptions() {
            try {
                const response = await fetch(@json(route('vehicles.department-options.index')), {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    cache: 'no-store',
                });
                if (!response.ok) return;

                const result = await response.json();
                if (!Array.isArray(result.options)) return;

                const options = uniqueSorted(result.options);
                document.querySelectorAll('.vehicle-option-manager').forEach(manager => {
                    if (!isDepartmentCategory(manager.dataset.optionCategory)) return;
                    manager.dataset.baseOptions = JSON.stringify(options);
                    renderOptions(manager);
                });
            } catch (error) {
                // Keep the options rendered with the page if the refresh fails.
            }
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
            const selectedValue = getManagerValue(manager);
            const searchValue = getSearchValue(manager);
            const baseOptions = getBaseOptions(manager);
            const merged = uniqueSorted([...baseOptions, ...(sharedOptions.get(category) || []), selectedValue]);
            const visibleValues = merged.filter(value => {
                if (!value) {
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

                    row.appendChild(optionButton);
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

        async function addOption(manager) {
            const input = manager.querySelector('.vehicle-option-manager__input');
            const category = manager.dataset.optionCategory;
            const value = normalizeValue(input?.value);

            if (!value) {
                setFeedback(manager, 'Enter a value before adding.', 'error');
                input?.focus();
                return;
            }

            const currentOptions = uniqueSorted([...getBaseOptions(manager), ...(sharedOptions.get(category) || []), getManagerValue(manager)]);

            if (currentOptions.some(existing => sameValue(existing, value))) {
                setManagerValue(manager, value);
                if (input) {
                    input.value = '';
                }
                clearFeedback(manager);
    
                setOpenState(manager, true);
                return;
            }

            const addButton = manager.querySelector('.vehicle-option-manager__add');
            if (addButton) addButton.disabled = true;
            try {
                const response = await fetch(manager.dataset.storeUrl || @json(route('vehicles.form-options.store')), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                    credentials: 'same-origin',
                    body: JSON.stringify({ category, value }),
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Could not save this option.');

                const savedValue = normalizeValue(result.value);
                sharedOptions.set(category, uniqueSorted([...(sharedOptions.get(category) || []), savedValue]));
                document.querySelectorAll('.vehicle-option-manager').forEach(other => {
                    if (other.dataset.optionCategory === category) renderOptions(other);
                });
                setManagerValue(manager, savedValue);
                if (input) input.value = '';
                clearFeedback(manager);
                setOpenState(manager, true);
                setFeedback(manager, manager.dataset.successMessage || 'Option saved for registration staff and admin.', 'success');
            } catch (error) {
                setFeedback(manager, error.message || 'Could not save this option.', 'error');
            } finally {
                if (addButton) addButton.disabled = false;
            }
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
                if (isOpen(manager) && !(searchInput instanceof HTMLInputElement)) {
                    setOpenState(manager, false);
                    return;
                }
                if (!isOpen(manager)) {
                    document.querySelectorAll('.vehicle-option-manager.is-open').forEach(other => {
                        if (other !== manager) setOpenState(other, false);
                    });
                    setOpenState(manager, true);
                    refreshManager(manager);
                    if (isDepartmentCategory(manager.dataset.optionCategory)) refreshDepartmentOptions();
                }
            });

            if (searchInput instanceof HTMLInputElement) searchInput.addEventListener('input', function () {
                if (isDepartmentCategory(manager.dataset.optionCategory)) uppercaseTypedValue(searchInput);
                if (!isOpen(manager)) {
                    setOpenState(manager, true);
                    if (isDepartmentCategory(manager.dataset.optionCategory)) refreshDepartmentOptions();
                }
                renderOptions(manager);
            });

            if (addInput instanceof HTMLInputElement && isDepartmentCategory(manager.dataset.optionCategory)) {
                addInput.addEventListener('input', function () { uppercaseTypedValue(addInput); });
            }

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
