const assert = require('node:assert/strict');
const { test } = require('node:test');
const fs = require('node:fs');
require('./api-test-runtime.cjs');
const { getBookCoverFallback, getCategoryCover, DEFAULT_BOOK_COVER } = require('../src/constants/bookCovers.ts');

test('catalog images and Vietnamese titles resolve to actual local image files', () => {
  for (const title of [
    'Mắt Biếc', 'Cho Tôi Xin Một Vé Đi Tuổi Thơ', 'Rừng Na Uy', 'Kafka Bên Bờ Biển',
    'Sapiens: Lược Sử Loài Người', 'Homo Deus: Lược Sử Tương Lai', 'Đắc Nhân Tâm',
    'Clean Code - Mã Sạch', 'Clean Architecture - Kiến Trúc Sạch', 'Nhà Giả Kim',
    'Thói Quen Nguyên Tử (Atomic Habits)', 'Dế Mèn Phiêu Lưu Ký', 'Tư Duy Nhanh Và Chậm',
    'Cánh Đồng Bất Tận', 'Quẳng Gánh Lo Đi Và Vui Sống',
  ]) {
    const cover = getBookCoverFallback(title);
    assert.notEqual(cover, DEFAULT_BOOK_COVER, title);
    assert.ok(fs.statSync(cover).size > 1000, title);
  }
  assert.equal(getBookCoverFallback('Sách mới chưa có bìa'), DEFAULT_BOOK_COVER);
  assert.ok(fs.statSync(DEFAULT_BOOK_COVER).size > 1000);
});

test('all backend category slugs have artwork without depending on a network image', () => {
  for (const slug of ['van-hoc', 'ky-nang-song', 'kinh-te-quan-tri', 'cong-nghe-thong-tin',
    'thieu-nhi', 'tam-ly-hoc', 'lich-su-xa-hoi', 'ngoai-ngu', 'danh-muc-moi']) {
    assert.ok(fs.statSync(getCategoryCover(slug)).size > 1000, slug);
  }
});
