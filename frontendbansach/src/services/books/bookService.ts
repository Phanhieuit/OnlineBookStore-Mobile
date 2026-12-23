import { getCollection } from '@/services/api/collection';
import { apiClient } from '@/services/api/client';
import { API_ENDPOINTS } from '@/services/api/endpoints';
import { mapBook, mapCategory, mediaUrl } from '@/services/api/mappers';
import type { ApiBook, ApiCategory, Resource } from '@/services/api/types';
import { promotionService } from '@/services/promotions/promotionService';
import type { BannerItem, Book, BookFilterParams, Category } from '@/types';
import { getBookCoverFallback } from '@/constants/bookCovers';

export const bookService = {
  async getBanners(): Promise<BannerItem[]> {
    const { data } = await apiClient.get<Resource<{ id: number; title: string; subtitle: string; badge: string; image_url: string; category_slug?: string; book_id?: number }[]>>('/banners');
    if (data.data.length) return data.data.map((banner) => ({ id: String(banner.id), title: banner.title, subtitle: banner.subtitle ?? '',
      badge: banner.badge ?? '', image: mediaUrl(banner.image_url), ctaLabel: 'Khám phá sách',
      targetCategory: banner.category_slug, targetBookId: banner.book_id ? String(banner.book_id) : undefined,
      bgColor: '#F7EAE4', accentColor: '#C96B45' }));
    const promotions = await promotionService.getPromotions();
    const bannerBooks = ['Mắt Biếc', 'Sapiens', 'Thói Quen Nguyên Tử'];
    return promotions.map((promotion, index) => ({
      id: promotion.code, badge: promotion.code, title: promotion.name,
      subtitle: promotion.description || 'Ưu đãi từ ' + promotion.min_order_amount.toLocaleString('vi-VN') + ' đ',
      ctaLabel: 'Khám phá sách', image: getBookCoverFallback(bannerBooks[index % bannerBooks.length]),
      bgColor: '#F7EAE4', accentColor: '#C96B45',
    }));
  },

  async getCategories(): Promise<Category[]> {
    return (await getCollection<ApiCategory>(API_ENDPOINTS.BOOKS.CATEGORIES)).map(mapCategory);
  },

  async getBooks(params: BookFilterParams = {}): Promise<Book[]> {
    const books = await getCollection<ApiBook>(API_ENDPOINTS.BOOKS.LIST, {
      search: params.query?.trim() || undefined,
      category: params.category === 'all' ? undefined : params.category,
      author: params.author === 'all' ? undefined : params.author,
      min_price: params.minPrice, max_price: params.maxPrice, min_rating: params.minRating,
      sort: params.sortBy === 'newest' ? 'latest' : (params.sortBy ?? 'latest'),
    });
    return books.map(mapBook);
  },

  async getBookById(id: string): Promise<Book> {
    const { data } = await apiClient.get<Resource<ApiBook>>(API_ENDPOINTS.BOOKS.DETAIL(id));
    return mapBook(data.data);
  },

  async getRelatedBooks(book: Book): Promise<Book[]> {
    return (await bookService.getBooks({ category: book.categorySlug })).filter((item) => item.id !== book.id).slice(0, 6);
  },
};
