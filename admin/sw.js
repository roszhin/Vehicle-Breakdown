const CACHE_NAME = 'mechanic-reports-v1';
const urlsToCache = [
  './reports.php',
  './config/database.php',
  '../auth/login.php',
  './dashboard.php',
  './users.php',
  './mechanics.php',
  './logout.php',
  // Add other CSS, JS, and image files your page uses
];

// Install event - cache essential files
self.addEventListener('install', function(event) {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(function(cache) {
        console.log('Opened cache');
        return cache.addAll(urlsToCache);
      })
  );
});

// Fetch event - serve from cache if available
self.addEventListener('fetch', function(event) {
  // Skip non-GET requests and chrome-extension requests
  if (event.request.method !== 'GET' || event.request.url.startsWith('chrome-extension://')) {
    return;
  }

  event.respondWith(
    caches.match(event.request)
      .then(function(response) {
        // Cache hit - return response
        if (response) {
          return response;
        }

        // Clone the request because it's a one-time use stream
        const fetchRequest = event.request.clone();

        return fetch(fetchRequest).then(
          function(response) {
            // Check if we received a valid response
            if (!response || response.status !== 200 || response.type !== 'basic') {
              return response;
            }

            // Clone the response because it's a one-time use stream
            const responseToCache = response.clone();

            caches.open(CACHE_NAME)
              .then(function(cache) {
                // Don't cache API calls or dynamic content
                if (!event.request.url.includes('/api/') && 
                    !event.request.url.includes('download_report')) {
                  cache.put(event.request, responseToCache);
                }
              });

            return response;
          }
        ).catch(function(error) {
          // If both cache and network fail, show offline page
          console.log('Fetch failed; returning offline page.', error);
          
          // For HTML requests, return cached page
          if (event.request.headers.get('accept').includes('text/html')) {
            return caches.match('./reports.php');
          }
        });
      }
    )
  );
});

// Activate event - clean up old caches
self.addEventListener('activate', function(event) {
  event.waitUntil(
    caches.keys().then(function(cacheNames) {
      return Promise.all(
        cacheNames.map(function(cacheName) {
          if (cacheName !== CACHE_NAME) {
            console.log('Deleting old cache:', cacheName);
            return caches.delete(cacheName);
          }
        })
      );
    })
  );
});