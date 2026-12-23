import { useQuery } from '@tanstack/react-query';

import { bookService } from '@/services/books/bookService';
import type { Book, BookFilterParams } from '@/types';

export const bookKeys = {
  all: ['books'] as const,
  banners: ['banners'] as const,
  categories: ['categories'] as const,
  list: (params: BookFilterParams) => ['books', 'list', params] as const,
  detail: (id: string) => ['books', 'detail', id] as const,
  related: (id: string) => ['books', 'related', id] as const,
};

export function useBannersQuery() {
  return useQuery({
    queryKey: bookKeys.banners,
    queryFn: () => bookService.getBanners(),
    staleTime: 1000 * 60 * 10,
  });
}

export function useCategoriesQuery() {
  return useQuery({
    queryKey: bookKeys.categories,
    queryFn: () => bookService.getCategories(),
    staleTime: 1000 * 60 * 10,
  });
}

export function useBooksQuery(params: BookFilterParams = {}) {
  return useQuery({
    queryKey: bookKeys.list(params),
    queryFn: () => bookService.getBooks(params),
    staleTime: 1000 * 60 * 5,
  });
}

export function useBookDetailQuery(id: string) {
  return useQuery({
    queryKey: bookKeys.detail(id),
    queryFn: () => bookService.getBookById(id),
    enabled: Boolean(id),
  });
}

export function useRelatedBooksQuery(book?: Book) {
  return useQuery({
    queryKey: bookKeys.related(book?.id ?? ''),
    queryFn: () => bookService.getRelatedBooks(book!),
    enabled: Boolean(book?.id),
  });
}
