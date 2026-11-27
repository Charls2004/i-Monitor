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
            button.disabled = true;
            try {
                const result = await post(item.read_url, { follow: true });
                window.location.assign(result.redirect_url || '/notifications');
            } catch (error) {
                button.disabled = false;
                window.location.assign('/notifications');
            }
        }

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
