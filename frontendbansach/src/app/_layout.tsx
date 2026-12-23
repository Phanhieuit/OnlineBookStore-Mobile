import React, { useEffect } from 'react';
import { QueryClientProvider } from '@tanstack/react-query';
import { Stack } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import { GestureHandlerRootView } from 'react-native-gesture-handler';
import { SafeAreaProvider } from 'react-native-safe-area-context';

import { ToastHost } from '@/components/common/ToastBanner';
import { Palette } from '@/constants/theme';
import { useAuthStore } from '@/store/authStore';
import { queryClient } from '@/services/api/queryClient';
import { useAccountSync } from '@/hooks/useAccountSync';
import { View } from 'react-native';
import { LoadingState } from '@/components/common/LoadingState';
import { ErrorState } from '@/components/common/ErrorState';

SplashScreen.preventAutoHideAsync();

function AccountSync() {
  const sync = useAccountSync();
  if (!sync.loading) return null;
  return <View style={{ position: 'absolute', top: 0, left: 0, right: 0, bottom: 0,
    backgroundColor: Palette.background, zIndex: 100, justifyContent: 'center' }}>
    {sync.error ? <ErrorState message={sync.error} onRetry={sync.retry} /> : <LoadingState message="Đang tải dữ liệu tài khoản..." />}
  </View>;
}

export default function RootLayout() {
  const hydrate = useAuthStore((s) => s.hydrate);
  const isHydrated = useAuthStore((s) => s.isHydrated);
  const isAuthenticated = useAuthStore((s) => s.isAuthenticated);

  useEffect(() => {
    hydrate();
  }, [hydrate]);

  useEffect(() => {
    if (isHydrated) {
      SplashScreen.hideAsync().catch(() => {});
    }
  }, [isHydrated]);

  return (
    <GestureHandlerRootView style={{ flex: 1 }}>
      <SafeAreaProvider>
        <QueryClientProvider client={queryClient}>
          <StatusBar style="dark" />
          <Stack
            screenOptions={{
              headerShown: false,
              contentStyle: { backgroundColor: Palette.background },
              animation: 'slide_from_right',
            }}
          >
            <Stack.Screen name="index" options={{ animation: 'fade' }} />
            <Stack.Screen name="onboarding" options={{ animation: 'fade' }} />
            <Stack.Screen name="(auth)" options={{ animation: 'fade' }} />
            <Stack.Protected guard={isAuthenticated}>
              <Stack.Screen name="(tabs)" options={{ animation: 'fade' }} />
            </Stack.Protected>
            <Stack.Screen name="books/index" />
            <Stack.Screen name="books/[id]" />
            <Stack.Screen name="search/index" options={{ animation: 'fade_from_bottom' }} />
            <Stack.Protected guard={isAuthenticated}>
              <Stack.Screen name="checkout/index" />
              <Stack.Screen name="checkout/success" options={{ gestureEnabled: false }} />
              <Stack.Screen name="orders/index" />
              <Stack.Screen name="orders/[id]" />
              <Stack.Screen name="notifications/index" />
              <Stack.Screen name="profile/edit" />
              <Stack.Screen name="profile/addresses" />
              <Stack.Screen name="profile/transactions" />
              <Stack.Screen name="profile/change-password" />
              <Stack.Screen name="profile/settings" />
            </Stack.Protected>
          </Stack>
          <AccountSync />
          <ToastHost />
        </QueryClientProvider>
      </SafeAreaProvider>
    </GestureHandlerRootView>
  );
}
