import type { BookCoverSource } from '@/types';

export const DEFAULT_BOOK_COVER = require('@/assets/images/books/book-placeholder.jpg');

const covers: [string, BookCoverSource][] = [
  ['mat biec', require('@/assets/images/books/mat-biec.jpg')],
  ['cho toi xin mot ve di tuoi tho', require('@/assets/images/books/cho-toi-xin-mot-ve-di-tuoi-tho.jpg')],
  ['rung na uy', require('@/assets/images/books/norwegian-wood.jpg')],
  ['kafka ben bo bien', require('@/assets/images/books/kafka-ben-bo-bien.jpg')],
  ['sapiens', require('@/assets/images/books/sapiens.jpg')],
  ['homo deus', require('@/assets/images/books/homo-deus.jpg')],
  ['dac nhan tam', require('@/assets/images/books/how-to-win-friends.jpg')],
  ['clean code', require('@/assets/images/books/clean-code.jpg')],
  ['clean architecture', require('@/assets/images/books/clean-architecture.jpg')],
  ['nha gia kim', require('@/assets/images/books/the-alchemist.jpg')],
  ['thoi quen nguyen tu', require('@/assets/images/books/atomic-habits.jpg')],
  ['atomic habits', require('@/assets/images/books/atomic-habits.jpg')],
  ['de men phieu luu ky', require('@/assets/images/books/de-men-phieu-luu-ky.jpg')],
  ['tu duy nhanh va cham', require('@/assets/images/books/thinking-fast-and-slow.jpg')],
  ['canh dong bat tan', require('@/assets/images/books/canh-dong-bat-tan.jpg')],
  ['quang ganh lo di va vui song', require('@/assets/images/books/quang-ganh-lo-di-va-vui-song.jpg')],
];

function normalize(value: string): string {
  return value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/đ/g, 'd').replace(/[^a-z0-9]+/g, ' ').trim();
}

export function getBookCoverFallback(title = ''): BookCoverSource {
  const normalized = normalize(title);
  return covers.find(([name]) => normalized === name || normalized.startsWith(`${name} `))?.[1] ?? DEFAULT_BOOK_COVER;
}

export function getCategoryCover(slug: string): BookCoverSource {
  const name = normalize(slug);
  if (name.startsWith('cong nghe')) return getBookCoverFallback('Clean Code');
  if (name.startsWith('kinh te')) return require('@/assets/images/books/psychology-of-money.jpg');
  if (name.startsWith('tam ly')) return getBookCoverFallback('Tư Duy Nhanh Và Chậm');
  if (name.startsWith('ky nang')) return getBookCoverFallback('Thói Quen Nguyên Tử');
  if (name.startsWith('thieu nhi')) return getBookCoverFallback('Dế Mèn Phiêu Lưu Ký');
  if (name.startsWith('lich su')) return getBookCoverFallback('Sapiens');
  if (name.startsWith('ngoai ngu')) return require('@/assets/images/books/the-little-prince.jpg');
  if (name.startsWith('van hoc') || name.startsWith('tieu thuyet')) return getBookCoverFallback('Mắt Biếc');
  return DEFAULT_BOOK_COVER;
}
