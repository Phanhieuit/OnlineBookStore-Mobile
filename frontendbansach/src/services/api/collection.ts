import { apiClient } from './client';
import type { Collection } from './types';

export async function getCollection<T>(url: string, params: Record<string, unknown> = {}): Promise<T[]> {
  const items: T[] = [];
  let page = 1;
  let lastPage = 1;
  do {
    const { data } = await apiClient.get<Collection<T>>(url, { params: { ...params, per_page: 100, page } });
    items.push(...data.data);
    lastPage = data.meta?.last_page ?? 1;
    page++;
  } while (page <= lastPage);
  return items;
}
