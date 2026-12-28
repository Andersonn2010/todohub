// Name of our app's cache
const CACHE_NAME = "todohub-v17";

// Files we want to save for offline use
const FILES_TO_CACHE = [
    "./manifest.webmanifest",
    "./todohub-logo.svg"
];

// Install event
self.addEventListener("install", function(event) {

    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(function(cache) {
                return cache.addAll(FILES_TO_CACHE);
            })
            .then(function() {
                return self.skipWaiting();
            })
    );

});

// Activate event
self.addEventListener("activate", function(event) {

    event.waitUntil(

        caches.keys().then(function(cacheNames) {

            return Promise.all(

                cacheNames.map(function(cacheName) {

                    if (cacheName !== CACHE_NAME) {
                        return caches.delete(cacheName);
                    }

                })

            );

        }).then(function() {

            return self.clients.claim();

        })

    );

});


// Fetch event
self.addEventListener("fetch", function(event) {

    // Only handle GET requests from our own website
    if (
        event.request.method !== "GET" ||
        new URL(event.request.url).origin !== self.location.origin
    ) {
        return;
    }

    const requestUrl = new URL(event.request.url);
    // PHP pages and the app entry must reach the server; never cache session pages.
    if (requestUrl.pathname.endsWith(".php") || requestUrl.pathname === "/") {
        event.respondWith(fetch(event.request));
        return;
    }
    if (requestUrl.pathname.endsWith("/lesson-26-todo-app.html")) {
        event.respondWith(fetch(event.request).then(function(response) {
            if (!response.ok || /no-store/i.test(response.headers.get("Cache-Control") || "")) return response;
            const copy = response.clone();
            return caches.open(CACHE_NAME).then(function(cache) { return cache.put(event.request, copy).then(function() { return response; }); });
        }));
        return;
    }

    event.respondWith(

        caches.match(event.request)

            .then(function(cachedResponse) {

                // If the file exists in cache, return it immediately
                if (cachedResponse) {
                    return cachedResponse;
                }

                // Otherwise, fetch it from the internet
                return fetch(event.request)

                    .then(function(response) {

                        if (!response.ok || response.type !== "basic") {
                            return response;
                        }

                        let responseToCache = response.clone();

                        return caches.open(CACHE_NAME)

                        .then(function(cache) {

                            return cache.put(event.request, responseToCache)

                                .then(function() {

                                    return response;

                                });

                        });
                    });

            })

    );

});
