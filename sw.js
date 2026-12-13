// Service worker mínimo para que Corro se pueda instalar (PWA y APK con TWA).
// No guarda nada en caché ni intercepta peticiones: la API, las partidas y los mensajes privados van siempre a la red.
// Solo sirve para enseñar avisos (en Android, new Notification no existe) y abrir Corro al tocarlos.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));
self.addEventListener('notificationclick', e => {
  e.notification.close();
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(ws => {
    const w = ws.find(c => new URL(c.url).pathname.startsWith(new URL(self.registration.scope).pathname));
    return w ? w.focus() : self.clients.openWindow(self.registration.scope);
  }));
});
