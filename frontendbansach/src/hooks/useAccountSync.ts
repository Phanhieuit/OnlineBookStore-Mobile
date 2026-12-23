import { useEffect, useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { AppState } from 'react-native';
import { accountService } from '@/services/account/accountService';
import { useAuthStore } from '@/store/authStore';
import { useCartStore } from '@/store/cartStore';
import { useWishlistStore } from '@/store/wishlistStore';
import { useAppStore } from '@/store/appStore';
import { showToast } from '@/components/common/ToastBanner';
import { registerSyncSession } from '@/services/account/syncSession';

export function useAccountSync() {
  const token = useAuthStore((state) => state.token);
  const [readyToken, setReadyToken] = useState<string | null>(null);
  const [syncError, setSyncError] = useState<string | null>(null);
  const [attempt, setAttempt] = useState(0);
  useEffect(() => {
    if (!token) return;
    let disposed = false;
    let timer: ReturnType<typeof setTimeout> | undefined;
    let queue = Promise.resolve();
    let unsubscribeCart: (() => void) | undefined;
    let unsubscribeFavorites: (() => void) | undefined;
    let unregisterSession: (() => void) | undefined;
    const valid = () => !disposed && useAuthStore.getState().token === token;
    const enqueue = (operation: () => Promise<void>) => {
      queue = queue.then(async () => {
        if (!valid()) return;
        try { await operation(); }
        catch (error) { if (valid()) showToast(error instanceof Error ? error.message : 'Chưa đồng bộ được dữ liệu. Vui lòng thử lại.', 'error'); }
      });
    };
    const hydrate = async () => {
      try {
        if (!useCartStore.persist.hasHydrated()) await new Promise<void>((resolve) => {
          const stop = useCartStore.persist.onFinishHydration(() => { stop(); resolve(); });
        });
        if (!useWishlistStore.persist.hasHydrated()) await new Promise<void>((resolve) => {
          const stop = useWishlistStore.persist.onFinishHydration(() => { stop(); resolve(); });
        });
        const [cart, favorites] = await Promise.all([accountService.cart(token), accountService.favorites(token)]);
        if (!valid()) return;
        useCartStore.setState({ items: cart });
        useWishlistStore.setState({ bookIds: favorites });
        let cartSignature = JSON.stringify(cart.map((item) => [item.book.id, item.quantity]));
        unsubscribeCart = useCartStore.subscribe((state) => {
          const signature = JSON.stringify(state.items.map((item) => [item.book.id, item.quantity]));
          if (signature === cartSignature || !valid()) return;
          cartSignature = signature;
          clearTimeout(timer);
          timer = setTimeout(() => enqueue(() => accountService.saveCart(useCartStore.getState().items, token)), 250);
        });
        unsubscribeFavorites = useWishlistStore.subscribe((state, previous) => {
          if (!valid()) return;
          for (const id of new Set([...state.bookIds, ...previous.bookIds])) {
            const selected = state.bookIds.includes(id);
            if (selected !== previous.bookIds.includes(id)) enqueue(() => accountService.favorite(id, selected, token));
          }
        });
        unregisterSession = registerSyncSession(token, async () => {
          clearTimeout(timer);
          enqueue(() => accountService.saveCart(useCartStore.getState().items, token));
          await queue;
        });
        setReadyToken(token);
        setSyncError(null);
      } catch (error) {
        if (valid()) setSyncError(error instanceof Error ? error.message : 'Không tải được giỏ hàng đã lưu.');
      }
    };
    void hydrate();
    return () => { disposed = true; clearTimeout(timer); unsubscribeCart?.(); unsubscribeFavorites?.(); unregisterSession?.(); };
  }, [token, attempt]);

  const notifications = useQuery({
    queryKey: ['notifications', token], queryFn: accountService.notifications, enabled: Boolean(token),
    refetchInterval: 30000,
  });
  const preferences = useQuery({
    queryKey: ['preferences', token], queryFn: accountService.preferences, enabled: Boolean(token),
  });
  const refetchNotifications = notifications.refetch;
  useEffect(() => {
    if (notifications.data) useAppStore.setState({ notifications: notifications.data });
  }, [notifications.data]);
  useEffect(() => {
    if (preferences.data) useAppStore.setState({ notificationsEnabled: preferences.data.order_notifications,
      promoEmailsEnabled: preferences.data.promotion_notifications });
  }, [preferences.data]);
  useEffect(() => {
    const subscription = AppState.addEventListener('change', (state) => {
      if (state === 'active' && token) void refetchNotifications();
    });
    return () => subscription.remove();
  }, [token, refetchNotifications]);
  return { loading: Boolean(token && token !== readyToken), error: syncError,
    retry: () => { setSyncError(null); setAttempt((value) => value + 1); } };
}
