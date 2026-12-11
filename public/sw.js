self.addEventListener('install', function () {
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', function () {
    // Network-first passthrough. Tidak menyimpan halaman login/beranda ke cache
    // agar data member tidak tampil basi atau bocor ke perangkat lain.
});
