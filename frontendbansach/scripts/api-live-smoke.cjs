const assert = require('node:assert/strict');
require('./api-test-runtime.cjs');

// Default is read-only. Writes are permitted only to the dedicated local test server.
const full = process.env.BOOKSTORE_TEST_DATABASE === 'online_bookstore_test';
const apiUrl = process.env.EXPO_PUBLIC_API_URL || 'http://127.0.0.1:8000/api';
if (full && apiUrl !== 'http://127.0.0.1:8001/api') {
  throw new Error('Full smoke checks require the isolated test server at http://127.0.0.1:8001/api.');
}
process.env.EXPO_PUBLIC_API_URL = apiUrl;
const { bookService } = require('../src/services/books/bookService.ts');
const { authService } = require('../src/services/auth/authService.ts');
const { profileService } = require('../src/services/auth/profileService.ts');
const { orderService } = require('../src/services/orders/orderService.ts');
const { useAuthStore } = require('../src/store/authStore.ts');
const { promotionService } = require('../src/services/promotions/promotionService.ts');
const { apiClient } = require('../src/services/api/client.ts');
const { queryClient } = require('../src/services/api/queryClient.ts');

(async () => {
  let pendingOrder;
  let stockBefore;
  let selected;
  try {
    const books = await bookService.getBooks();
    const categories = await bookService.getCategories();
    assert.ok(books.length > 0);
    assert.ok(categories.length > 0);
    assert.equal((await bookService.getBookById(books[0].id)).id, books[0].id);
    const filtered = await bookService.getBooks({ query: books[0].title, minPrice: 1, sortBy: 'price_asc' });
    assert.ok(filtered.some((book) => book.id === books[0].id));
    await bookService.getBanners();
    const promotions = await promotionService.getPromotions();
    await assert.rejects(() => apiClient.get('/books?search[]=invalid'), (error) => error.status === 422);
    console.log('PASS live catalog, search, categories, book detail, promotion banners, malformed search');
    console.log('Backend returned ' + books.length + ' books and ' + categories.length + ' categories.');
    if (!full) return;

    const suffix = Date.now();
    const email = 'integration-' + suffix + '@example.test';
    const password = 'Integration123';
    const phone = '09' + String(suffix).slice(-8);
    const registration = await authService.register({ fullName: 'API Integration Test', email, phone, password, confirmPassword: password });
    assert.equal(registration.user.email, email);
    await authService.logout();
    await authService.login({ identifier: email, password, rememberMe: true });
    assert.equal((await profileService.getProfile()).email, email);
    await useAuthStore.getState().updateUserProfile({ fullName: 'Updated Integration Test', email, phone });
    assert.equal((await profileService.getProfile()).fullName, 'Updated Integration Test');
    await profileService.addAddress({
      recipientName: 'API Integration Test', phone, street: '123 Integration Street',
      ward: 'Test Ward', district: 'Test District', city: 'Test City', isDefault: true, label: 'Khác',
    });
    let profile = await useAuthStore.getState().refreshProfile();
    const address = profile.addresses[0];
    assert.equal(address.city, 'Test City');
    await profileService.setDefaultAddress(address.id);
    console.log('PASS live registration, Bearer login, profile update, address creation/default');
    const { accountService } = require('../src/services/account/accountService.ts');
    const { paymentService } = require('../src/services/payments/paymentService.ts');
    const sessionToken = useAuthStore.getState().token;
    const savedBook = books.find((book) => book.stock > 2);
    await accountService.saveCart([{book:savedBook,quantity:2,selected:true}], sessionToken);
    assert.equal((await accountService.cart(sessionToken))[0].quantity,2);
    await accountService.favorite(savedBook.id,true,sessionToken);
    assert.ok((await accountService.favorites(sessionToken)).includes(savedBook.id));
    await authService.logout();
    await authService.login({identifier:email,password,rememberMe:true});
    const secondSession = useAuthStore.getState().token;
    assert.equal((await accountService.cart(secondSession))[0].quantity,2);
    assert.ok((await accountService.favorites(secondSession)).includes(savedBook.id));
    await accountService.savePreferences({promotion_notifications:false});
    assert.equal((await accountService.preferences()).promotion_notifications,false);
    await apiClient.patch('/user/addresses/'+address.id,{recipient_name:'Updated Receiver',phone,province:'Test City',district:'Test District',ward:'Test Ward',street_address:'456 Updated Street'});
    assert.equal((await profileService.getProfile()).addresses[0].street,'456 Updated Street');
    console.log('PASS live saved cart/favorites across sessions, preferences and address editing');


    selected = books.find((book) => book.stock >= 3);
    assert.ok(selected, 'Test database needs one stocked book');
    stockBefore = (await bookService.getBookById(selected.id)).stock;
    await assert.rejects(() => apiClient.post('/orders', {
      shipping_name: 'API Integration Test', shipping_phone: phone, shipping_address: '123 Integration Street',
      items: [{ book_id: Number(selected.id), quantity: 1 }, { book_id: Number(selected.id), quantity: 1 }],
    }), (error) => error.status === 422);
    let voucherCode;
    const subtotal = selected.price * 3;
    const promotion = promotions.find((item) => item.min_order_amount <= subtotal);
    if (promotion) {
      const validation = await promotionService.validate(promotion.code, subtotal);
      assert.ok(validation.valid);
      voucherCode = validation.code;
    }
    pendingOrder = await orderService.createOrder({
      items: [{ book: selected, quantity: 3, selected: true }],
      subtotal: 0, discountAmount: 0, shippingFee: 0, totalAmount: 0, voucherCode, paymentMethod: 'COD',
      shippingInfo: { fullName: 'API Integration Test', phone, address: '123 Integration Street' },
    });
    assert.equal(pendingOrder.subtotal, subtotal);
    assert.equal(pendingOrder.status, 'PENDING');
    assert.ok(pendingOrder.totalAmount > 0);
    assert.equal((await bookService.getBookById(selected.id)).stock, stockBefore - 3);
    assert.ok((await orderService.getOrders()).some((order) => order.id === pendingOrder.id));
    assert.equal((await orderService.getOrderById(pendingOrder.id)).id, pendingOrder.id);
    await assert.rejects(() => apiClient.post('/orders/' + pendingOrder.id + '/cancel', { cancel_reason: ['invalid'] }), (error) => error.status === 422);
    assert.equal((await orderService.getOrderById(pendingOrder.id)).status, 'PENDING');
    const cancelled = await orderService.cancelOrder(pendingOrder.id);
    assert.equal(cancelled.status, 'CANCELLED');
    assert.equal((await bookService.getBookById(selected.id)).stock, stockBefore);
    pendingOrder = null;
    console.log('PASS live order creation/list/detail, server totals, duplicate validation, cancellation and exact stock restore');
    const notice = (await accountService.notifications()).find((item)=>item.orderId === cancelled.id);
    assert.ok(notice);
    await accountService.read(notice.id);
    assert.equal((await accountService.notifications()).find((item)=>item.id===notice.id).read,true);
    const tracking = (await apiClient.get('/orders/'+cancelled.id+'/tracking')).data.data;
    assert.equal(tracking.events.length,2);
    const payments = await paymentService.transactions();
    assert.ok(payments.some((payment)=>String(payment.order.id)===cancelled.id));
    assert.equal((await paymentService.methods()).find((method)=>method.id==='cod').available,true);
    console.log('PASS live server notifications, read state, tracking history and payment history');


    await profileService.removeAddress(address.id);
    assert.equal((await profileService.getProfile()).addresses.length, 0);
    await authService.forgotPassword(email);
    await authService.changePassword(password, 'ChangedIntegration123');
    await authService.logout();
    await authService.login({ identifier: phone, password: 'ChangedIntegration123', rememberMe: false });
    const previousToken = useAuthStore.getState().token;
    await authService.logout();
    await assert.rejects(() => apiClient.get('/user/profile', { headers: { Authorization: 'Bearer ' + previousToken } }), (error) => error.status === 401);
    console.log('PASS live address deletion, forgot/change password, phone login, logout token revocation');
  } finally {
    if (pendingOrder && useAuthStore.getState().token) await orderService.cancelOrder(pendingOrder.id);
    if (useAuthStore.getState().token) await authService.logout();
    queryClient.clear();
  }
})().catch((error) => { console.error(error); process.exitCode = 1; });
