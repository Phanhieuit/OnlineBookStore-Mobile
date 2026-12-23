const http = require('node:http');
const https = require('node:https');

// Fixed upstream: this development proxy cannot forward to a caller-supplied host.
function createDevApiProxy(backendUrl = 'http://127.0.0.1:8000') {
  const backend = new URL(backendUrl);
  if (!['http:', 'https:'].includes(backend.protocol)) {
    throw new Error('BOOKSTORE_BACKEND_URL must use HTTP or HTTPS.');
  }
  const transport = backend.protocol === 'https:' ? https : http;

  return function proxy(req, res, next) {
    const path = new URL(req.url, 'http://localhost');
    if (!/^\/(api|storage)(\/|$)/.test(path.pathname)
      && !path.pathname.startsWith('/images/book-covers/')) {
      next();
      return;
    }

    const headers = { ...req.headers, host: backend.host };
    for (const name of ['connection', 'proxy-connection', 'keep-alive', 'upgrade', 'transfer-encoding']) {
      delete headers[name];
    }
    const upstream = transport.request({
      hostname: backend.hostname,
      port: backend.port || (backend.protocol === 'https:' ? 443 : 80),
      method: req.method,
      path: path.pathname + path.search,
      headers,
    }, (response) => {
      res.writeHead(response.statusCode, response.headers);
      response.pipe(res);
      response.on('error', () => res.destroy());
    });

    upstream.setTimeout(12000, () => upstream.destroy(new Error('Backend timeout')));
    upstream.on('error', () => {
      if (res.destroyed) return;
      if (res.headersSent) { res.destroy(); return; }
      res.writeHead(502, { 'Content-Type': 'application/json; charset=utf-8' });
      res.end(JSON.stringify({
        message: 'Không kết nối được Laravel. Hãy chạy backend tại máy tính, cổng 8000.',
        code: 'BACKEND_UNAVAILABLE',
      }));
    });
    req.on('aborted', () => upstream.destroy());
    res.on('close', () => { if (!res.writableEnded) upstream.destroy(); });
    req.pipe(upstream);
  };
}

module.exports = { createDevApiProxy };
