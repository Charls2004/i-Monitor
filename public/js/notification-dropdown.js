(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const root = document.querySelector('[data-notification-bell]');
        if (!root) return;

        const toggle = root.querySelector('[data-notification-toggle]');
        const panel = root.querySelector('[data-notification-panel]');
        const badge = root.querySelector('[data-notification-count]');
        const list = root.querySelector('[data-notification-list]');
        const markAll = root.querySelector('[data-notification-mark-all]');
        const detailsModal = document.getElementById('notificationDetailsModal');
        const detailsBody = detailsModal.querySelector('[data-notification-details-body]');
        const detailsTitle = detailsModal.querySelector('[data-notification-details-title]');
        const detailsTime = detailsModal.querySelector('[data-notification-details-time]');
        const detailsMessage = detailsModal.querySelector('[data-notification-details-message]');
        const detailsStatus = detailsModal.querySelector('[data-notification-details-status]');
        const detailsFields = detailsModal.querySelector('[data-notification-details-fields]');
        let selectedId = null;
        let detailsRequest = 0;
        let previousOverflow = '';
        let refreshPromise = null;

        function setCount(count) {
            const unread = Math.max(0, Number(count) || 0);
            badge.hidden = unread === 0;
            badge.textContent = unread > 99 ? '99+' : String(unread);
            toggle.setAttribute('aria-label', unread ? `Notifications, ${unread} unread` : 'Notifications');
            markAll.disabled = unread === 0;
        }

        function emptyMessage(message) {
            const paragraph = document.createElement('p');
            paragraph.className = 'im-notification-panel__empty';
            paragraph.textContent = message;
            list.append(paragraph);
        }

        function addGroup(label, items) {
            if (!items.length) return;
            const heading = document.createElement('div');
            heading.className = 'im-notification-panel__group';
            heading.textContent = label;
            list.append(heading);

            items.forEach(function (item) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'im-notification-panel__item' + (item.is_read ? '' : ' im-notification-panel__item--unread');
                button.dataset.notificationId = String(item.id);
                if (String(item.id) === selectedId) {
                    button.classList.add('im-notification-panel__item--selected');
                    button.setAttribute('aria-current', 'true');
                }
                button.setAttribute('aria-label', `${item.title}. ${item.message || ''}. ${item.time}`);

                const dot = document.createElement('span');
                dot.className = 'im-notification-panel__dot';
                dot.setAttribute('aria-hidden', 'true');
                const copy = document.createElement('span');
                copy.className = 'im-notification-panel__copy';
                const title = document.createElement('strong');
                title.className = 'im-notification-panel__title';
                title.textContent = item.title;
                copy.append(title);
                if (item.message) {
                    const message = document.createElement('span');
                    message.className = 'im-notification-panel__message';
                    message.textContent = item.message;
                    copy.append(message);
                }
                const time = document.createElement('small');
                time.className = 'im-notification-panel__time';
                time.textContent = item.time;
                copy.append(time);
                button.append(dot, copy);
                button.addEventListener('click', function () { openNotification(item, button); });
                list.append(button);
            });
        }

        function render(data) {
            setCount(data.count);
            list.replaceChildren();
            const items = Array.isArray(data.items) ? data.items : [];
            const unread = items.filter(item => !item.is_read);
            const earlier = items.filter(item => item.is_read);
            if (Number(data.count) === 0) emptyMessage('No new notifications');
            addGroup('New', unread);
            addGroup('Earlier', earlier);
            if (!items.length && Number(data.count) > 0) emptyMessage('No notifications to show');
        }

        function refresh() {
            if (refreshPromise) return refreshPromise;
            refreshPromise = fetch(root.dataset.feedUrl, {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' },
                cache: 'no-store'
            }).then(function (response) {
                if (!response.ok) throw new Error('Notification feed unavailable');
                return response.json();
            }).then(render).catch(function () {
                if (!list.children.length) emptyMessage('Unable to load notifications');
            }).finally(function () { refreshPromise = null; });
            return refreshPromise;
        }

        async function post(url, data) {
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': root.dataset.csrfToken
                },
                body: JSON.stringify(data)
            });
            if (!response.ok) throw new Error('Notification update failed');
            return response.json();
        }

        async function openNotification(item, button) {
            selectedId = String(item.id);
            const requestId = ++detailsRequest;
            list.querySelectorAll('.im-notification-panel__item').forEach(function (entry) {
                const selected = entry.dataset.notificationId === selectedId;
                entry.classList.toggle('im-notification-panel__item--selected', selected);
                if (selected) entry.setAttribute('aria-current', 'true');
                else entry.removeAttribute('aria-current');
            });
            button.disabled = true;
            close();
            detailsTitle.textContent = item.title;
            detailsTime.textContent = item.time;
            detailsMessage.textContent = '';
            detailsFields.replaceChildren();
            detailsStatus.textContent = 'Loading notification details…';
            detailsBody.setAttribute('aria-busy', 'true');
            previousOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            detailsModal.showModal();
            detailsBody.scrollTop = 0;
            try {
                const response = await fetch(item.details_url, {
                    credentials: 'same-origin', headers: { 'Accept': 'application/json' }, cache: 'no-store'
                });
                if (!response.ok) throw new Error('Notification details unavailable');
                const detail = await response.json();
                if (!detailsModal.open || detailsRequest !== requestId) return;
                detailsTitle.textContent = detail.title;
                detailsTime.textContent = detail.time;
                detailsMessage.textContent = detail.message;
                (Array.isArray(detail.fields) ? detail.fields : []).forEach(function (field) {
                    const label = document.createElement('dt');
                    const value = document.createElement('dd');
                    label.textContent = field.label;
                    value.textContent = field.value;
                    detailsFields.append(label, value);
                });
                detailsStatus.textContent = '';
                try {
                    const result = await post(item.read_url, { follow: false });
                    item.is_read = true;
                    button.classList.remove('im-notification-panel__item--unread');
                    setCount(result.count);
                    if (typeof window.updateNotificationCount === 'function') window.updateNotificationCount();
                } catch (error) {
                    detailsStatus.textContent = 'Details loaded, but this notification could not be marked as read.';
                }
            } catch (error) {
                if (detailsRequest === requestId) detailsStatus.textContent = 'Unable to load this notification. Close this window and try again.';
            } finally {
                if (detailsRequest === requestId) detailsBody.setAttribute('aria-busy', 'false');
                button.disabled = false;
            }
        }

        detailsModal.querySelectorAll('[data-notification-details-close]').forEach(function (button) {
            button.addEventListener('click', function () { detailsModal.close(); });
        });
        detailsModal.addEventListener('close', function () {
            detailsRequest++;
            document.body.style.overflow = previousOverflow;
            toggle.focus();
        });
        detailsModal.addEventListener('click', function (event) {
            if (event.target !== detailsModal) return;
            const bounds = detailsModal.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right
                || event.clientY < bounds.top || event.clientY > bounds.bottom) detailsModal.close();
        });

        function close() {
            panel.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        }

        toggle.addEventListener('click', function () {
            const opening = panel.hidden;
            panel.hidden = !opening;
            toggle.setAttribute('aria-expanded', String(opening));
            if (opening) refresh();
        });
        document.addEventListener('click', function (event) {
            if (!root.contains(event.target)) close();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !panel.hidden) {
                close();
                toggle.focus();
            }
        });

        markAll.addEventListener('click', async function () {
            markAll.disabled = true;
            try {
                await post(root.dataset.markAllUrl, {});
                setCount(0);
                list.querySelectorAll('.im-notification-panel__item--unread').forEach(function (item) {
                    item.classList.remove('im-notification-panel__item--unread');
                });
                await refreshPromise;
                await refresh();
                if (typeof window.updateNotificationCount === 'function') window.updateNotificationCount();
            } catch (error) {
                markAll.disabled = false;
            }
        });

        refresh();
        window.setInterval(function () {
            if (!document.hidden) refresh();
        }, 45000);
    });
})();
