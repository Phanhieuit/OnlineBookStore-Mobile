const assert = require('node:assert/strict');
const http = require('node:http');
const { test } = require('node:test');
require('./api-test-runtime.cjs');
const { resolveApiBaseUrl } = require('../src/services/api/baseUrl.ts');
const { createDevApiProxy } = require('./dev-api-proxy.cjs');

async function listen(server, context) {
  await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));
  context.after(() => new Promise((resolve) => server.close(resolve)));
  return `http://127.0.0.1:${server.address().port}`;
}

test('iPhone API uses the reachable Metro address and port', () => {
  assert.equal(resolveApiBaseUrl({ development: true, platform: 'ios', hostUri: '10.190.2.87:8081' }),
    'http://10.190.2.87:8081/api');
  assert.equal(resolveApiBaseUrl({ development: true, platform: 'ios', hostUri: '192.168.1.42:8082' }),
    'http://192.168.1.42:8082/api');
  assert.equal(resolveApiBaseUrl({ development: true, platform: 'web', webOrigin: 'http://localhost:8081' }),
    'http://localhost:8081/api');
  assert.equal(resolveApiBaseUrl({ development: false, platform: 'ios', configuredUrl: ' https://api.example.com/api/ ' }),
    'https://api.example.com/api');
  assert.equal(resolveApiBaseUrl({ development: true, platform: 'ios', hostUri: '10.190.2.87:8081',
    configuredUrl: 'http://192.168.1.4:8000/api' }), 'http://192.168.1.4:8000/api');
});

test('proxy preserves login body, Bearer authentication, query and validation status', async (context) => {
  const upstreamOrigin = await listen(http.createServer(async (req, res) => {
    let body = '';
    for await (const chunk of req) body += chunk;
    res.writeHead(422, { 'Content-Type': 'application/json' });
    res.end(JSON.stringify({ method: req.method, url: req.url, authorization: req.headers.authorization, body: JSON.parse(body) }));
  }), context);
  const proxy = createDevApiProxy(upstreamOrigin);
  const proxyOrigin = await listen(http.createServer((req, res) => proxy(req, res, () => res.end('metro'))), context);
  const response = await fetch(`${proxyOrigin}/api/login?source=iphone`, {
    method: 'POST', headers: { 'Content-Type': 'application/json', Authorization: 'Bearer test-token' },
    body: JSON.stringify({ identifier: 'test@example.test', password: 'Test1234' }),
  });
  assert.equal(response.status, 422);
  assert.deepEqual(await response.json(), { method: 'POST', url: '/api/login?source=iphone',
    authorization: 'Bearer test-token', body: { identifier: 'test@example.test', password: 'Test1234' } });
});

test('proxy forwards cover images and leaves Metro routes untouched', async (context) => {
  const image = Buffer.from([0xff, 0xd8, 0xff, 0xe0, 0, 1, 2, 3]);
  const upstreamOrigin = await listen(http.createServer((req, res) => {
    res.writeHead(200, { 'Content-Type': 'image/jpeg', 'Content-Length': image.length });
    res.end(image);
  }), context);
  const proxy = createDevApiProxy(upstreamOrigin);
  const proxyOrigin = await listen(http.createServer((req, res) => proxy(req, res, () => res.end('metro-bundle'))), context);
  const cover = await fetch(`${proxyOrigin}/storage/books/cover.jpg`);
  assert.equal(cover.headers.get('content-type'), 'image/jpeg');
  assert.deepEqual(Buffer.from(await cover.arrayBuffer()), image);
  const catalogCover = await fetch(`${proxyOrigin}/images/book-covers/mat-biec.jpg`);
  assert.equal(catalogCover.headers.get('content-type'), 'image/jpeg');
  assert.deepEqual(Buffer.from(await catalogCover.arrayBuffer()), image);
  assert.equal(await (await fetch(`${proxyOrigin}/node_modules/expo-router/entry.bundle`)).text(), 'metro-bundle');
  assert.equal(await (await fetch(`${proxyOrigin}/apiary`)).text(), 'metro-bundle');
});

test('stopped Laravel returns a specific error instead of a generic iPhone network failure', async (context) => {
  const closedServer = http.createServer();
  await new Promise((resolve) => closedServer.listen(0, '127.0.0.1', resolve));
  const closedPort = closedServer.address().port;
  await new Promise((resolve) => closedServer.close(resolve));
  const proxy = createDevApiProxy(`http://127.0.0.1:${closedPort}`);
  const proxyOrigin = await listen(http.createServer((req, res) => proxy(req, res, () => res.end('metro'))), context);
  const response = await fetch(`${proxyOrigin}/api/books`);
  assert.equal(response.status, 502);
  assert.equal((await response.json()).code, 'BACKEND_UNAVAILABLE');
});
