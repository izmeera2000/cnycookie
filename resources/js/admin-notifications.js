import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import * as PusherPushNotifications from '@pusher/push-notifications-web';

const config = window.adminBroadcastConfig;
const beamsConfig = config?.beams;
const pushToggle = document.getElementById('admin-push-toggle');
const pushStatus = document.getElementById('admin-push-status');
const markNotificationsRead = document.getElementById('admin-mark-notifications-read');
let beamsClient;

loadOrderNotifications();
initializeBrowserPush();
initializeNotificationReadControls();

if (config?.enabled) {
    window.Pusher = Pusher;

    const echo = new Echo({
        broadcaster: 'pusher',
        key: config.key,
        cluster: config.cluster,
        forceTLS: true,
        authEndpoint: config.authEndpoint,
        auth: {
            headers: {
                'X-CSRF-TOKEN': config.csrfToken,
            },
        },
    });

    echo.private('admin-orders').listen('.order.confirmed', (order) => {
        addOrderNotification(order, true);
    });
    echo.private('admin-orders').listen('.order.received', (order) => {
        addOrderNotification(order, true);
    });
}

function initializeBrowserPush() {
    if (!beamsConfig?.enabled) {
        return;
    }

    beamsClient = new PusherPushNotifications.Client({ instanceId: beamsConfig.instanceId });
    navigator.serviceWorker.addEventListener('message', (event) => {
        if (event.data?.type === 'pusher-beams-notification' && event.data.order) {
            addOrderNotification(event.data.order, true);
        }
    });
    initializeBeamsTestPage();

    if (!pushToggle || !pushStatus) {
        return;
    }

    if (!('Notification' in window) || !('serviceWorker' in navigator)) {
        pushToggle.disabled = true;
        pushStatus.textContent = 'Browser notifications are not supported here.';
        return;
    }

    if (Notification.permission === 'denied') {
        pushToggle.disabled = true;
        pushStatus.textContent = 'Notifications are blocked in your browser settings.';
    } else if (Notification.permission === 'granted') {
        beamsClient.getUserId().then(async (userId) => {
            if (userId && userId !== beamsConfig.userId) {
                await beamsClient.stop();
                return;
            }

            if (userId === beamsConfig.userId) {
                setPushEnabled(true);
                console.info('[Pusher Beams] Browser registered for admin user.', userId);
            } else if (beamsConfig.promptForNotifications) {
                await enableBrowserPush();
            }
        }).catch((error) => {
            console.error('Unable to check browser notification status.', error);
            pushStatus.textContent = 'Browser notification status could not be checked.';
        });
    } else if (beamsConfig.promptForNotifications) {
        promptForBrowserNotifications();
    }

    function initializeBeamsTestPage() {
        const enableButton = document.getElementById('beams-test-enable');
        const sendButton = document.getElementById('beams-test-send');
        const status = document.getElementById('beams-test-status');
        if (!enableButton || !sendButton || !status) {
            return;
        }

        if (!('Notification' in window) || !('serviceWorker' in navigator)) {
            enableButton.disabled = true;
            status.textContent = 'Browser notifications are not supported here.';
            return;
        }

        if (Notification.permission === 'denied') {
            enableButton.disabled = true;
            status.textContent = 'Notifications are blocked. Allow notifications in your browser settings, then reload this page.';
            status.className = 'mt-3 mb-0 text-danger';
            return;
        }

        if (Notification.permission === 'granted') {
            beamsClient.getUserId().then((userId) => {
                if (userId === beamsConfig.userId) {
                    enableButton.disabled = true;
                    status.textContent = 'This browser is subscribed to Pusher Beams.';
                    status.className = 'mt-3 mb-0 text-success';
                }
            }).catch((error) => {
                console.error('Unable to check Pusher Beams test subscription.', error);
            });
        }

        enableButton.addEventListener('click', async () => {
            enableButton.disabled = true;
            status.textContent = 'Enabling browser notifications...';
            try {
                await beamsClient.start();
                const tokenProvider = new PusherPushNotifications.TokenProvider({ url: beamsConfig.authEndpoint });
                await beamsClient.setUserId(beamsConfig.userId, tokenProvider);
                const subscribedUserId = await beamsClient.getUserId();
                if (subscribedUserId !== beamsConfig.userId) {
                    throw new Error('Pusher Beams did not save the current admin user subscription.');
                }
                console.info('[Pusher Beams] Browser registered for admin user.', subscribedUserId);
                status.textContent = 'This browser is subscribed to Pusher Beams.';
                status.className = 'mt-3 mb-0 text-success';
            } catch (error) {
                console.error('Unable to enable Pusher Beams test notifications.', error);
                status.textContent = 'Browser notifications could not be enabled. Check notification permissions.';
                status.className = 'mt-3 mb-0 text-danger';
            } finally {
                enableButton.disabled = false;
            }
        });

        sendButton.addEventListener('click', async () => {
            sendButton.disabled = true;
            status.textContent = 'Sending Pusher Beams test...';
            try {
                const response = await fetch('/admin/notifications/test/beams', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    credentials: 'same-origin',
                });
                const data = await response.json();
                status.textContent = data.message;
                status.className = data.success ? 'mt-3 mb-0 text-success' : 'mt-3 mb-0 text-danger';
            } catch (error) {
                status.textContent = 'The Pusher Beams test could not be sent.';
                status.className = 'mt-3 mb-0 text-danger';
            } finally {
                sendButton.disabled = false;
            }
        });
    }

    pushToggle.addEventListener('click', toggleBrowserPush);

    const logoutForm = document.getElementById('admin-logout-form');
    logoutForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
            await beamsClient.stop();
        } catch (error) {
            console.error('Unable to disconnect browser notifications during logout.', error);
        }
        logoutForm.submit();
    });
}

async function toggleBrowserPush() {
    if (!beamsClient || !pushToggle || !pushStatus) {
        return;
    }

    pushToggle.disabled = true;
    try {
        const userId = await beamsClient.getUserId();
        if (userId === beamsConfig.userId) {
            await beamsClient.stop();
            setPushEnabled(false);
            return;
        }

        await enableBrowserPush();
    } catch (error) {
        console.error('Unable to update browser notification settings.', error);
        pushStatus.textContent = 'Notifications could not be updated. Check browser permissions and try again.';
    } finally {
        pushToggle.disabled = false;
    }
}

async function promptForBrowserNotifications() {
    pushStatus.textContent = 'Waiting for notification permission...';
    try {
        const permission = await Notification.requestPermission();
        if (permission !== 'granted') {
            pushToggle.disabled = true;
            pushStatus.textContent = 'Notifications are blocked in your browser settings.';
            return;
        }

        await enableBrowserPush();
    } catch (error) {
        console.error('Unable to enable browser notifications after login.', error);
        pushStatus.textContent = 'Notifications could not be enabled. Check browser permissions and try again.';
    }
}

async function enableBrowserPush() {
    await beamsClient.start();
    const tokenProvider = new PusherPushNotifications.TokenProvider({ url: beamsConfig.authEndpoint });
    await beamsClient.setUserId(beamsConfig.userId, tokenProvider);
    const subscribedUserId = await beamsClient.getUserId();
    if (subscribedUserId !== beamsConfig.userId) {
        throw new Error('Pusher Beams did not save the current admin user subscription.');
    }
    console.info('[Pusher Beams] Browser registered for admin user.', subscribedUserId);
    setPushEnabled(true);
}

function setPushEnabled(enabled) {
    if (!pushToggle || !pushStatus) {
        return;
    }

    pushToggle.textContent = enabled ? 'Turn off browser notifications' : 'Enable browser notifications';
    pushStatus.textContent = enabled ? 'Browser notifications are on.' : 'Browser notifications are off.';
}

async function loadOrderNotifications() {
    const list = document.getElementById('admin-notification-list');
    const emptyState = document.getElementById('admin-notification-empty');
    const count = document.getElementById('admin-notification-count');

    if (!list || !count || !config?.notificationsEndpoint) {
        return;
    }

    try {
        const response = await fetch(config.notificationsEndpoint, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            throw new Error(`Notification request failed with status ${response.status}.`);
        }

        const data = await response.json();
        if (!Array.isArray(data.notifications)) {
            throw new Error('Notification response did not contain a notification list.');
        }

        data.notifications.slice().reverse().forEach((order) => addOrderNotification(order, false));
        if (list.children.length === 0 && emptyState) {
            emptyState.textContent = 'No order notifications yet.';
        }
    } catch (error) {
        console.error('Unable to load order notifications.', error);
        if (emptyState) {
            emptyState.textContent = 'Notifications could not be loaded. Refresh to try again.';
        }
    }
}

function initializeNotificationReadControls() {
    markNotificationsRead?.addEventListener('click', async () => {
        markNotificationsRead.disabled = true;
        try {
            const response = await fetch(config.markNotificationsReadEndpoint, {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': config.csrfToken,
                },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                throw new Error(`Mark-all-read request failed with status ${response.status}.`);
            }

            document.querySelectorAll('#admin-notification-list [data-read]').forEach((item) => {
                item.dataset.read = 'true';
                item.classList.remove('is-unread');
                item.classList.add('is-read');
            });
            updateUnreadCount();
        } catch (error) {
            console.error('Unable to mark notifications as read.', error);
        } finally {
            markNotificationsRead.disabled = document.querySelectorAll(
                '#admin-notification-list [data-read="false"]',
            ).length === 0;
        }
    });
}

async function markNotificationRead(orderNumber) {
    const link = document.querySelector(`#admin-notification-list [data-order-number="${CSS.escape(orderNumber)}"]`);
    if (!link || link.dataset.read === 'true') {
        return;
    }

    try {
        const response = await fetch(`${config.markNotificationReadEndpoint}/${encodeURIComponent(orderNumber)}/read`, {
            method: 'PATCH',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': config.csrfToken,
            },
            credentials: 'same-origin',
        });
        if (!response.ok) {
            throw new Error(`Mark-read request failed with status ${response.status}.`);
        }

        link.dataset.read = 'true';
        link.classList.remove('is-unread');
        link.classList.add('is-read');
        updateUnreadCount();
    } catch (error) {
        console.error('Unable to mark notification as read.', error);
    }
}

function updateUnreadCount() {
    const list = document.getElementById('admin-notification-list');
    const count = document.getElementById('admin-notification-count');
    if (!list || !count) {
        return;
    }

    const unreadCount = list.querySelectorAll('[data-read="false"]').length;
    count.textContent = String(unreadCount);
    count.classList.toggle('d-none', unreadCount === 0);
    if (markNotificationsRead) {
        markNotificationsRead.disabled = unreadCount === 0;
    }
    document.getElementById('admin-notification-button')?.setAttribute(
        'aria-label',
        `${unreadCount} unread order notification${unreadCount === 1 ? '' : 's'}`,
    );
}

function addOrderNotification(order, announce = false) {
    const list = document.getElementById('admin-notification-list');
    const emptyState = document.getElementById('admin-notification-empty');
    const count = document.getElementById('admin-notification-count');
    const toastContainer = document.getElementById('admin-order-toast-container');

    if (!list || !count || !toastContainer) {
        return;
    }

    if (Array.from(list.children).some((item) => item.dataset.orderNumber === order.order_number)) {
        return;
    }

    emptyState?.remove();
    const link = document.createElement('a');
    link.className = 'dropdown-item admin-notification-item d-flex';
    link.href = order.url;
    link.dataset.orderNumber = order.order_number;
    link.dataset.read = order.is_read ? 'true' : 'false';
    link.classList.toggle('is-read', order.is_read);
    link.classList.toggle('is-unread', ! order.is_read);
    link.addEventListener('click', async (event) => {
        if (order.is_read) {
            return;
        }

        event.preventDefault();
        await markNotificationRead(order.order_number);
        window.location.assign(link.href);
    });

    const icon = document.createElement('i');
    icon.className = 'bi bi-check-circle-fill';
    icon.setAttribute('aria-hidden', 'true');

    const content = document.createElement('span');
    content.className = 'admin-notification-copy';
    const title = document.createElement('strong');
    title.className = 'admin-notification-title';
    title.textContent = order.notification_type === 'order_received'
        ? `New order · ${order.order_number}`
        : `Payment confirmed · ${order.order_number}`;
    const detail = document.createElement('span');
    detail.className = 'admin-notification-meta';
    detail.textContent = `${order.customer_name} · RM ${Number(order.total).toFixed(2)}`;
    const time = document.createElement('small');
    time.className = 'admin-notification-time';
    time.textContent = formatNotificationTime(order.paid_at || order.created_at);
    content.append(title, detail, time);
    link.append(icon, content);
    list.prepend(link);
    while (list.children.length > 10) {
        list.lastElementChild.remove();
    }

    updateUnreadCount();

    if (!announce || !toastContainer) {
        return;
    }

    const label = `Order ${order.order_number} · ${order.customer_name} · RM ${Number(order.total).toFixed(2)}`;
    const toast = document.createElement('div');
    toast.className = 'toast admin-order-toast';
    toast.setAttribute('role', 'status');
    toast.setAttribute('aria-live', 'polite');
    toast.addEventListener('hidden.bs.toast', () => toast.remove(), { once: true });

    const row = document.createElement('div');
    row.className = 'd-flex';
    const body = document.createElement('div');
    body.className = 'toast-body';
    body.textContent = order.notification_type === 'order_received'
        ? `New order: ${label}`
        : `Payment confirmed: ${label}`;
    const close = document.createElement('button');
    close.className = 'btn-close me-2 m-auto';
    close.type = 'button';
    close.setAttribute('data-bs-dismiss', 'toast');
    close.setAttribute('aria-label', 'Dismiss');
    row.append(body, close);
    toast.append(row);
    toastContainer.append(toast);
    window.bootstrap.Toast.getOrCreateInstance(toast, { delay: 8000 }).show();
}

function formatNotificationTime(value) {
    if (!value) {
        return 'Time unavailable';
    }

    const paidAt = new Date(value);
    if (Number.isNaN(paidAt.getTime())) {
        return 'Time unavailable';
    }

    const minutes = Math.max(0, Math.floor((Date.now() - paidAt.getTime()) / 60000));
    if (minutes < 1) {
        return 'Just now';
    }
    if (minutes < 60) {
        return `${minutes} min ago`;
    }

    const hours = Math.floor(minutes / 60);
    if (hours < 24) {
        return `${hours} hr ago`;
    }

    const days = Math.floor(hours / 24);
    if (days < 7) {
        return `${days} day${days === 1 ? '' : 's'} ago`;
    }

    return paidAt.toLocaleDateString();
}
