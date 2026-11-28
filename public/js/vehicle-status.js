(function () {
    'use strict';

    const modal = document.getElementById('vehicleStatusModal');
    if (!modal) return;

    const form = document.getElementById('vehicleStatusForm');
    const reason = document.getElementById('vehicleStatusReason');
    const details = document.getElementById('vehicleStatusDetails');
    const detailsWrap = document.getElementById('vehicleStatusDetailsWrap');
    const confirm = document.getElementById('vehicleStatusConfirm');
    const errors = {
        reason: document.getElementById('vehicleStatusReasonError'),
        details: document.getElementById('vehicleStatusDetailsError'),
        submit: document.getElementById('vehicleStatusSubmitError'),
    };
    let opener = null;
    let status = null;
    let submitting = false;

    function showError(field, message) {
        errors[field].textContent = message;
        errors[field].hidden = !message;
    }

    function close(returnFocus = true) {
        if (submitting) return;
        modal.classList.add('hidden');
        document.body.style.removeProperty('overflow');
        if (returnFocus && opener?.isConnected) opener.focus();
    }

    function open(button) {
        opener = button;
        status = button.dataset.newStatus;
        const unserviceable = status === 'unserviceable';
        const plate = button.dataset.plate;
        const choices = unserviceable
            ? ['Cannot be repaired', 'To be disposed', 'Accident', 'Others']
            : ['Repaired', 'Passed inspection', 'Back in use', 'Others'];

        form.action = button.dataset.actionUrl;
        form.reset();
        reason.replaceChildren(reason.options[0]);
        choices.forEach(choice => reason.add(new Option(choice, choice)));
        reason.value = '';
        detailsWrap.hidden = true;
        details.required = false;
        Object.keys(errors).forEach(key => showError(key, ''));
        document.getElementById('vehicleStatusTitle').textContent = 'Mark vehicle as ' + status + '?';
        document.getElementById('vehicleStatusMessage').textContent = unserviceable
            ? plate + ' will be moved out of the Active Fleet. You can bring it back later from the Unserviceable list.'
            : plate + ' will be moved back to the Active Fleet.';
        document.getElementById('vehicleStatusIcon').innerHTML = unserviceable
            ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 9v4m0 4h.01M10.3 3.9 2 18.2A2 2 0 0 0 3.7 21h16.6a2 2 0 0 0 1.7-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>'
            : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12.5 10 17l9-10"/></svg>';
        modal.classList.toggle('vehicle-status-modal--serviceable', !unserviceable);
        confirm.innerHTML = (unserviceable
            ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 8h14M5 8a2 2 0 1 0 0-4h14a2 2 0 0 0 0 4ZM5 8v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8"/></svg>'
            : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4v5h5m11 11v-5h-5M4.6 9A8 8 0 0 1 19.9 11M19.4 15A8 8 0 0 1 4.1 13"/></svg>')
            + '<span>Mark ' + status + '</span>';
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        reason.focus();
    }

    async function refreshList() {
        const selector = status === 'unserviceable' ? '#vehiclesLiveResults' : '#archivedVehiclesLiveResults';
        const response = await fetch(window.location.href, { credentials: 'same-origin', cache: 'no-store' });
        if (!response.ok) throw new Error('Could not refresh the vehicle list.');
        const next = new DOMParser().parseFromString(await response.text(), 'text/html').querySelector(selector);
        const current = document.querySelector(selector);
        if (!next || !current) throw new Error('Could not refresh the vehicle list.');
        current.innerHTML = next.innerHTML;
        current.setAttribute('tabindex', '-1');
        current.focus({ preventScroll: true });
    }

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-vehicle-status-action]');
        if (button) open(button);
    });
    modal.querySelectorAll('[data-status-close]').forEach(button => button.addEventListener('click', () => close()));
    reason.addEventListener('change', () => {
        showError('reason', '');
        detailsWrap.hidden = reason.value !== 'Others';
        details.required = reason.value === 'Others';
        if (!details.required) {
            details.value = '';
            showError('details', '');
        }
    });
    details.addEventListener('input', () => showError('details', ''));
    modal.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
        }
        if (event.key !== 'Tab') return;
        const focusable = Array.from(modal.querySelectorAll('button, select, textarea')).filter(el => !el.closest('[hidden]') && !el.disabled);
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submitting) return;
        if (!reason.value) { showError('reason', 'Select a reason to continue.'); reason.focus(); return; }
        if (reason.value === 'Others' && !details.value.trim()) { showError('details', 'Enter details to continue.'); details.focus(); return; }

        submitting = true;
        confirm.disabled = true;
        showError('submit', '');
        try {
            const response = await fetch(form.action, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            });
            const data = await response.json();
            if (!response.ok) {
                if (data.errors?.reason) showError('reason', data.errors.reason[0]);
                if (data.errors?.details) showError('details', data.errors.details[0]);
                if (!data.errors) showError('submit', data.message || 'Could not change vehicle status.');
                return;
            }
            submitting = false;
            close(false);
            try { await refreshList(); }
            catch (error) { window.location.reload(); return; }
            window.showToast?.(data.message, 'success');
        } catch (error) {
            showError('submit', 'Connection lost. Please try again.');
        } finally {
            submitting = false;
            confirm.disabled = false;
        }
    });
})();
