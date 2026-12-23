import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { orderService, type CreateOrderPayload } from '@/services/orders/orderService';
import { useAuthStore } from '@/store/authStore';
import { bookKeys } from './useBooks';

export const orderKeys = {
  all: ['orders'] as const,
  detail: (id: string) => ['orders', 'detail', id] as const,
};

export function useOrdersQuery() {
  const userId = useAuthStore((state) => state.user?.id);
  return useQuery({
    queryKey: [...orderKeys.all, 'list', userId],
    queryFn: () => orderService.getOrders(),
    enabled: Boolean(userId),
  });
}

export function useOrderDetailQuery(id: string) {
  const userId = useAuthStore((state) => state.user?.id);
  return useQuery({
    queryKey: [...orderKeys.detail(id), userId],
    queryFn: () => orderService.getOrderById(id),
    enabled: Boolean(id && userId),
  });
}

export function useCreateOrderMutation() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (payload: CreateOrderPayload) => orderService.createOrder(payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: orderKeys.all });
      queryClient.invalidateQueries({ queryKey: bookKeys.all });
      queryClient.invalidateQueries({ queryKey: ['notifications'] });
      queryClient.invalidateQueries({ queryKey: ['payments'] });
    },
  });
}

export function useCancelOrderMutation() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (orderId: string) => orderService.cancelOrder(orderId),
    onSuccess: (updated) => {
      queryClient.invalidateQueries({ queryKey: orderKeys.all });
      queryClient.invalidateQueries({ queryKey: orderKeys.detail(updated.id) });
      queryClient.invalidateQueries({ queryKey: ['notifications'] });
      queryClient.invalidateQueries({ queryKey: ['payments'] });
      queryClient.invalidateQueries({ queryKey: bookKeys.all });
    },
  });
}
