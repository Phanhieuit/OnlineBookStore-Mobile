const assert = require('node:assert/strict');
const { test, before, after } = require('node:test');
const http = require('node:http');
const { values } = require('./api-test-runtime.cjs');

const category = { id: 3, slug: 'danh-muc-moi', name: 'Danh mục từ database', description: null, books_count: 2 };
const book = { id: 7, title: 'Sách từ backend', sale_price: 100000, stock_quantity: 5, sold_count: 3,
  status: 'active', cover_url: 'http://localhost:8000/storage/books/real.jpg', category,
  author: { name: 'Tác giả thật' }, publisher: { name: 'NXB thật' }, average_rating: 4.5, reviews_count: 1,
  reviews: [{ id: 1, user: { name: 'Độc Giả' }, rating: 5, comment: 'Hay', created_at: '2026-12-10T00:00:00Z' }],
  created_at: '2026-12-10T00:00:00Z' };
let user = { id: 9, name: 'Khách thật', email: 'real@example.test', phone: '0900000001', addresses: [],
  created_at: '2026-12-10T00:00:00Z' };
let order = { id: 12, order_code: 'ORD-REAL', ordered_at: '2026-12-10T00:00:00Z',
  order_status: 'processing', payment_method: 'bank_transfer', payment_status: 'unpaid',
  shipping_name: 'Khách thật', shipping_phone: '0900000001', shipping_address: '123 Địa chỉ thật',
  subtotal: 200000, shipping_fee: 25000, discount_amount: 0, total_amount: 225000,
  items: [{ book_id: 7, book_title: book.title, cover_url: book.cover_url, quantity: 2, unit_price: 100000 }] };
const promotion = { code: 'REAL10', name: 'Ưu đãi thật', description: 'Mã từ database', discount_type: 'percent',
  discount_value: 10, min_order_amount: 100000, max_discount_amount: 15000, end_date: '2027-01-01T00:00:00Z' };
const requests = [];
let expired = false;
let disconnectNextOrder = false;
let services;
const server = http.createServer(async (req, res) => {
  const url = new URL(req.url, 'http://localhost');
  let raw = '';
  for await (const chunk of req) raw += chunk;
  const body = raw ? JSON.parse(raw) : {};
  requests.push({ method: req.method, path: url.pathname, query: Object.fromEntries(url.searchParams), body, token: req.headers.authorization });
  requests[requests.length - 1].idempotencyKey = req.headers['idempotency-key'];
  if (disconnectNextOrder && req.method === 'POST' && url.pathname === '/api/orders') { disconnectNextOrder = false; req.socket.destroy(); return; }
  res.setHeader('Content-Type', 'application/json');
  const send = (value, status = 200) => { res.statusCode = status; res.end(JSON.stringify(value)); };
  if (expired && req.headers.authorization) return send({ message: 'Unauthenticated.' }, 401);
  if (url.pathname === '/api/books') {
    const secondPage = url.searchParams.get('page') === '2';
    return send({ data: [{ ...book, id: secondPage ? 8 : 7 }],
      meta: { last_page: url.searchParams.get('search') === 'pagination' ? 2 : 1 } });
  }
  if (url.pathname === '/api/books/7') return send({ data: book });
  if (url.pathname === '/api/banners') return send({ data: [] });
  if (url.pathname === '/api/categories') return send({ data: [category] });
  if (url.pathname === '/api/promotions') return send({ data: [promotion] });
  if (url.pathname === '/api/promotions/validate') {
    if (body.code !== 'REAL10') return send({ message: 'Invalid', errors: { code: ['Mã không hợp lệ'] } }, 422);
    return send({ ...promotion, valid: true, discount_amount: Math.min(body.subtotal * .1, 15000), message: 'Đã áp dụng REAL10' });
  }
  if (url.pathname === '/api/login' || url.pathname === '/api/register') return send({ user, token: '9|real-token' });
  if (url.pathname === '/api/forgot-password') return send({ message: 'Kiểm tra hộp thư' });
  if (url.pathname === '/api/change-password') return send({ message: 'Đã đổi mật khẩu' });
  if (url.pathname === '/api/logout') return send({ message: 'Đã đăng xuất' });
  if (url.pathname === '/api/user/profile') {
    if (req.method === 'PUT') user = { ...user, name: body.name, email: body.email, phone: body.phone };
    return send({ data: user });
  }
  if (url.pathname === '/api/user/addresses') { user.addresses = [{ ...body, id: 4 }]; return send({ data: user.addresses[0] }, 201); }
  if (url.pathname === '/api/user/addresses/4/default') { user.addresses[0].is_default = true; return send({ data: user.addresses[0] }); }
  if (url.pathname === '/api/user/addresses/4') { user.addresses = []; return send({ message: 'Deleted' }); }
  if (url.pathname === '/api/orders/12/cancel') { order = { ...order, order_status: 'cancelled' }; return send({ data: order }); }
  if (url.pathname === '/api/orders/12') return send({ data: order });
  if (url.pathname === '/api/orders') return req.method === 'GET' ? send({ data: [order], meta: { last_page: 1 } }) : send({ data: order }, 201);
  send({ message: 'Unknown endpoint: ' + url.pathname }, 404);
});

before(async () => {
  await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));
  process.env.EXPO_PUBLIC_API_URL = 'http://127.0.0.1:' + server.address().port + '/api';
  services = {
    book: require('../src/services/books/bookService.ts').bookService,
    auth: require('../src/services/auth/authService.ts').authService,
    profile: require('../src/services/auth/profileService.ts').profileService,
    order: require('../src/services/orders/orderService.ts').orderService,
    store: require('../src/store/authStore.ts').useAuthStore,
    cart: require('../src/store/cartStore.ts'),
    client: require('../src/services/api/client.ts').apiClient,
  };
});
after(async () => {
  require('../src/services/api/queryClient.ts').queryClient.clear();
  await new Promise((resolve) => server.close(resolve));
});

test('catalog unwraps Laravel resources, follows pagination and translates all filters', async () => {
  const books = await services.book.getBooks({ query: 'pagination', category: category.slug, author: 'Tác giả thật',
    minPrice: 50000, maxPrice: 200000, minRating: 4, sortBy: 'newest' });
  assert.equal(books.length, 2);
  assert.equal(books[0].id, '7'); assert.equal(books[1].id, '8');
  assert.equal(books[0].categorySlug, category.slug); assert.equal(books[0].price, 100000);
  assert.equal(books[0].originalPrice, 100000); assert.equal(books[0].reviews[0].userName, 'Độc Giả');
  assert.equal(new URL(books[0].coverImage).port, String(server.address().port));
  const request = requests.find((entry) => entry.path === '/api/books');
  assert.equal(request.query.min_price, '50000'); assert.equal(request.query.max_price, '200000');
  assert.equal(request.query.min_rating, '4'); assert.equal(request.query.sort, 'latest');
  assert.equal(request.query.category, category.slug); assert.equal(request.query.author, 'Tác giả thật');
  assert.equal((await services.book.getCategories())[0].slug, category.slug);
  assert.equal((await services.book.getBookById('7')).title, book.title);
  assert.equal((await services.book.getBanners())[0].badge, 'REAL10');
});

test('registration, login, profile and password operations send Laravel field names', async () => {
  await services.auth.register({ fullName: user.name, email: user.email, phone: user.phone, password: 'Secure123', confirmPassword: 'Secure123' });
  const registration = requests.find((entry) => entry.path === '/api/register').body;
  assert.equal(registration.name, user.name); assert.equal(registration.password_confirmation, 'Secure123');
  assert.equal(registration.fullName, undefined);
  await services.auth.login({ identifier: user.email, password: 'Secure123', rememberMe: true });
  await services.store.getState().updateUserProfile({ fullName: 'Tên mới', email: user.email, phone: user.phone });
  assert.equal(services.store.getState().user.fullName, 'Tên mới');
  await services.auth.changePassword('Secure123', 'Changed123');
  const change = requests.find((entry) => entry.path === '/api/change-password');
  assert.equal(change.body.current_password, 'Secure123'); assert.equal(change.body.password_confirmation, 'Changed123');
  assert.equal(change.token, 'Bearer 9|real-token');
  assert.equal((await services.auth.forgotPassword(user.email)).message, 'Kiểm tra hộp thư');
});

test('addresses are persisted through the backend and refreshed from profile', async () => {
  await services.profile.addAddress({ recipientName: 'Người nhận', phone: user.phone, street: '123 Đường thật',
    ward: 'Phường 1', district: 'Quận 1', city: 'TP.HCM', isDefault: true, label: 'Khác' });
  const updated = await services.store.getState().refreshProfile();
  assert.equal(updated.addresses[0].street, '123 Đường thật');
  assert.equal(updated.addresses[0].city, 'TP.HCM'); assert.equal(updated.addresses[0].id, '4');
  await services.profile.setDefaultAddress('4');
  await services.profile.removeAddress('4');
  assert.equal((await services.store.getState().refreshProfile()).addresses.length, 0);
});

test('orders use server totals and map statuses while sending only IDs and quantities', async () => {
  const realBook = await services.book.getBookById('7');
  const created = await services.order.createOrder({
    items: [{ book: realBook, quantity: 2, selected: true }], subtotal: 1, discountAmount: 1, shippingFee: 1, totalAmount: 1,
    voucherCode: 'REAL10', paymentMethod: 'BANK_TRANSFER',
    shippingInfo: { fullName: user.name, phone: user.phone, address: '123 Địa chỉ thật', note: 'Ghi chú' },
  });
  assert.equal(created.totalAmount, 225000); assert.equal(created.status, 'PREPARING');
  assert.equal(created.paymentMethod, 'BANK_TRANSFER'); assert.equal(created.paymentStatus, 'unpaid');
  const request = requests.find((entry) => entry.path === '/api/orders' && entry.method === 'POST');
  assert.deepEqual(request.body.items, [{ book_id: 7, quantity: 2 }]); assert.equal(request.body.payment_method, 'bank_transfer');
  assert.equal(request.body.promotion_code, 'REAL10'); assert.equal(request.body.totalAmount, undefined);
  assert.equal(request.body.subtotal, undefined); assert.equal(request.token, 'Bearer 9|real-token');
  assert.equal((await services.order.getOrders())[0].id, '12');
  assert.equal((await services.order.getOrderById('12')).orderCode, 'ORD-REAL');
  assert.equal((await services.order.cancelOrder('12')).status, 'CANCELLED');
});

test('voucher validation uses the backend, respects caps and clears when the cart changes', async () => {
  const cart = services.cart.useCartStore;
  cart.getState().addItem(await services.book.getBookById('7'), 2);
  assert.equal((await cart.getState().applyVoucher('REAL10')).ok, true);
  const state = cart.getState();
  assert.equal(services.cart.computeCartSummary(state.items, state.appliedVoucherCode, state.appliedVoucher).voucherDiscount, 15000);
  cart.getState().updateQuantity('7', 1);
  assert.equal(cart.getState().appliedVoucherCode, null);
  const invalid = await cart.getState().applyVoucher('FAKE');
  assert.equal(invalid.ok, false); assert.equal(invalid.message, 'Mã không hợp lệ');
});

test('a checkout retry after connection loss reuses its saved idempotency key', async () => {
  const payload = { items: [{ book: await services.book.getBookById('7'), quantity: 2, selected: true }],
    subtotal: 200000, discountAmount: 0, shippingFee: 25000, totalAmount: 225000, paymentMethod: 'COD',
    shippingInfo: { fullName: 'Customer', phone: '0900000001', address: '123 Test Street' } };
  disconnectNextOrder = true;
  await assert.rejects(() => services.order.createOrder(payload), (error) => error.status === 0);
  const first = requests.at(-1).idempotencyKey;
  assert.ok(first);
  const orderModule = require.resolve('../src/services/orders/orderService.ts');
  delete require.cache[orderModule];
  const restarted = require(orderModule).orderService;
  await restarted.createOrder(payload);
  assert.equal(requests.at(-1).idempotencyKey, first);
  await restarted.createOrder(payload);
  assert.notEqual(requests.at(-1).idempotencyKey, first);
});

test('expired authentication clears account state and cached data', async () => {
  expired = true;
  await assert.rejects(() => services.order.getOrders(), (error) => error.status === 401);
  assert.equal(services.store.getState().isAuthenticated, false);
  assert.equal(services.store.getState().user, null);
  assert.equal(services.cart.useCartStore.getState().items.length, 0);
  assert.equal(values.get('bookstore_access_token'), undefined);
});
