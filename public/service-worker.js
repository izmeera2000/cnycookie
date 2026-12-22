importScripts('https://js.pusher.com/beams/service-worker.js');

self.PusherPushNotifications.onNotificationReceived = ({ payload, pushEvent, handleNotification }) => {
    pushEvent.waitUntil(handleNotification(payload));

    const order = payload?.data;
    if (!order?.order_number) {
        return;
    }

    pushEvent.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
            clients.forEach((client) => client.postMessage({
                type: 'pusher-beams-notification',
                order,
            }));
        }),
    );
};
