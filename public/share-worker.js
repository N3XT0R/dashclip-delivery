/**
 * Takes a video from the share menu of the phone and hands it to the upload form.
 *
 * The video is only held in memory until the form picks it up. Nothing is cached, and every other
 * request goes to the network as usual.
 */
const SHARE_PATH = '/share-video';
const WAIT_MS = 120000;

let sharedFile = null;
let pickedUp = () => {};

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'POST' || new URL(event.request.url).pathname !== SHARE_PATH) return;

    // the browser may stop an idle worker, so it stays busy until the form asked for the video
    event.waitUntil(new Promise((resolve) => {
        pickedUp = resolve;
        setTimeout(resolve, WAIT_MS);
    }).then(() => { sharedFile = null; }));

    event.respondWith(event.request.formData().then((form) => {
        const file = form.get('video');
        sharedFile = file instanceof File ? file : null;

        return Response.redirect(SHARE_PATH, 303);
    }));
});

self.addEventListener('message', (event) => {
    if (event.data !== 'share-ready') return;
    event.source.postMessage({type: 'shared-video', file: sharedFile});
    pickedUp();
});
