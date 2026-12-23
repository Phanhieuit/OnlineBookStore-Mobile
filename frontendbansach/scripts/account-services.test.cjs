const assert = require('node:assert/strict');
const { test, before, after } = require('node:test');
const http = require('node:http');
const { values } = require('./api-test-runtime.cjs');
const requests = [];
const book = { id: 5, title: 'Account Book', sale_price: 90000, stock_quantity: 10, sold_count: 0,
  status: 'active', cover_url: null, created_at: '2026-12-17T00:00:00Z' };
const server = http.createServer(async (request, response) => {
  const chunks = [];
  for await (const chunk of request) chunks.push(chunk);
  const raw = Buffer.concat(chunks).toString();
  const body = raw ? JSON.parse(raw) : {};
  requests.push({ method: request.method, path: request.url, body, authorization: request.headers.authorization });
  response.setHeader('Content-Type', 'application/json');
  if (request.url === '/api/cart') return response.end(JSON.stringify({ data: [{ book, quantity: body.items?.[0]?.quantity ?? 2 }] }));
  if (request.url === '/api/favorites') return response.end(JSON.stringify({ data: [book] }));
  if (request.url.startsWith('/api/favorites/')) return response.end('{}');
  if (request.url === '/api/user/preferences') return response.end(JSON.stringify({ data: { order_notifications: true, promotion_notifications: false } }));
  if (request.url === '/api/notifications') return response.end(JSON.stringify({ data: [{
    id: 8, type: 'ORDER', title: 'Confirmed', message: 'Server message', created_at: '2026-12-17T00:00:00Z', read_at: null, order_id: 7,
  }] }));
  if (request.url.startsWith('/api/notifications/')) return response.end('{}');
  if (request.url === '/api/payment-methods') return response.end(JSON.stringify({ data: [{ id: 'cod', available: true, label: 'COD' }] }));
  if (request.url === '/api/orders/7/payments') return response.end(JSON.stringify({ data: { payment_url: 'https://payment.example.test/session' } }));
  if (request.url.startsWith('/api/payments?')) return response.end(JSON.stringify({ data: { data: [{
    id: 9, amount: 180000, payment_method: 'cod', status: 'pending', created_at: '2026-12-17T00:00:00Z', order: { id: 7, order_code: 'ORDER-7' },
  }] } }));
  response.statusCode = 404;
  response.end('{}');
});
let account, payment;
before(async () => {
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  process.env.EXPO_PUBLIC_API_URL = 'http://127.0.0.1:' + server.address().port + '/api';
  values.set('bookstore_access_token', 'different-current-token');
  account = require('../src/services/account/accountService.ts').accountService;
  payment = require('../src/services/payments/paymentService.ts').paymentService;
});
after(async () => { await new Promise(resolve => server.close(resolve)); });

test('cart/favorites preserve explicit account token and translate server books', async () => {
  const cart = await account.cart('account-token');
  assert.equal(cart[0].book.id, '5');
  assert.equal(cart[0].quantity, 2);
  assert.equal(requests.at(-1).authorization, 'Bearer account-token');
  await account.saveCart([{ ...cart[0], quantity: 4 }], 'account-token');
  assert.deepEqual(requests.at(-1).body, { items: [{ book_id: 5, quantity: 4 }] });
  assert.deepEqual(await account.favorites('account-token'), ['5']);
  await account.favorite('5', true, 'account-token');
  assert.equal(requests.at(-1).method, 'PUT');
  await account.favorite('5', false, 'account-token');
  assert.equal(requests.at(-1).method, 'DELETE');
});

test('server notifications, read actions and preference patches use the correct contract', async () => {
  const notices = await account.notifications();
  assert.equal(notices[0].orderId, '7');
  assert.equal(notices[0].read, false);
  assert.equal(notices[0].message, 'Server message');
  await account.read('8');
  assert.equal(requests.at(-1).path, '/api/notifications/8/read');
  await account.readAll();
  assert.equal(requests.at(-1).path, '/api/notifications/read-all');
  await account.savePreferences({ promotion_notifications: false });
  assert.deepEqual(requests.at(-1).body, { promotion_notifications: false });
  assert.equal((await account.preferences()).promotion_notifications, false);
});

test('payment methods, gateway sessions and transaction history unwrap their API responses', async () => {
  assert.equal((await payment.methods())[0].available, true);
  assert.equal((await payment.start('7')).payment_url, 'https://payment.example.test/session');
  assert.equal((await payment.transactions())[0].order.order_code, 'ORDER-7');
});

test('logging out flushes only the active account synchronization session', async () => {
  const { registerSyncSession, flushAccountSync } = require('../src/services/account/syncSession.ts');
  let count = 0;
  const dispose = registerSyncSession('account-token', async () => { count++; });
  await flushAccountSync('old-token');
  assert.equal(count, 0);
  await flushAccountSync('account-token');
  assert.equal(count, 1);
  dispose();
  await flushAccountSync('account-token');
  assert.equal(count, 1);
});
