import { useEffect } from 'react';
import { useBooksQuery } from '@/hooks/useBooks';
import { useCartStore } from '@/store/cartStore';

export function useCartCatalog() {
  const query = useBooksQuery();
  const refreshBooks = useCartStore((state) => state.refreshBooks);
  useEffect(() => { if (query.data) refreshBooks(query.data); }, [query.data, refreshBooks]);
  return query;
}
