import React, { useEffect, useState } from 'react';
import { Animated, StyleSheet, Text, View } from 'react-native';
import { router, useLocalSearchParams } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';
import { CheckCircle2, PackageCheck, ShoppingBag } from 'lucide-react-native';

import { PrimaryButton } from '@/components/common/PrimaryButton';
import { SecondaryButton } from '@/components/common/SecondaryButton';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';

export default function OrderSuccessScreen() {
  const { orderId, orderCode } = useLocalSearchParams<{
    orderId?: string;
    orderCode?: string;
  }>();

  const [scaleAnim] = useState(() => new Animated.Value(0.6));
  const [opacityAnim] = useState(() => new Animated.Value(0));

  useEffect(() => {
    Animated.parallel([
      Animated.spring(scaleAnim, {
        toValue: 1,
        friction: 6,
        tension: 65,
        useNativeDriver: true,
      }),
      Animated.timing(opacityAnim, {
        toValue: 1,
        duration: 380,
        useNativeDriver: true,
      }),
    ]).start();
  }, [opacityAnim, scaleAnim]);

  return (
    <SafeAreaView style={styles.safe}>
      <View style={styles.container}>
        <Animated.View
          style={[
            styles.card,
            { opacity: opacityAnim, transform: [{ scale: scaleAnim }] },
          ]}
        >
          <View style={styles.iconCircle}>
            <CheckCircle2 size={54} color={Palette.success} strokeWidth={1.8} />
          </View>

          <Text style={styles.title}>Đặt hàng thành công!</Text>
          <Text style={styles.subtitle}>
            Cảm ơn bạn đã tin tưởng BookStore. Chúng tôi đang chuẩn bị những cuốn sách của bạn một cách cẩn thận nhất.
          </Text>

          <View style={styles.orderCodeBox}>
            <Text style={styles.orderCodeLabel}>Mã đơn hàng</Text>
            <Text style={styles.orderCodeValue}>
              #{orderCode ?? 'BS2026999'}
            </Text>
          </View>

          <View style={styles.actions}>
            <PrimaryButton
              title="Theo dõi đơn hàng"
              onPress={() => {
                if (orderId) {
                  router.replace({
                    pathname: '/orders/[id]',
                    params: { id: orderId },
                  });
                } else {
                  router.replace('/orders');
                }
              }}
              icon={<PackageCheck size={18} color={Palette.white} />}
            />
            <SecondaryButton
              title="Tiếp tục mua sắm"
              variant="soft"
              onPress={() => router.replace('/(tabs)')}
              icon={<ShoppingBag size={18} color={Palette.primary} />}
            />
          </View>
        </Animated.View>
      </View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
    backgroundColor: Palette.background,
  },
  container: {
    flex: 1,
    justifyContent: 'center',
    paddingHorizontal: 22,
  },
  card: {
    backgroundColor: Palette.surface,
    borderRadius: 24,
    padding: 26,
    alignItems: 'center',
    gap: 14,
    ...Shadows.card,
  },
  iconCircle: {
    width: 96,
    height: 96,
    borderRadius: Radii.pill,
    backgroundColor: Palette.successLight,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 6,
  },
  title: {
    ...Typography.h1,
    color: Palette.textPrimary,
    textAlign: 'center',
  },
  subtitle: {
    ...Typography.body,
    color: Palette.textSecondary,
    textAlign: 'center',
    lineHeight: 22,
  },
  orderCodeBox: {
    width: '100%',
    backgroundColor: Palette.background,
    borderRadius: Radii.lg,
    paddingVertical: 14,
    paddingHorizontal: 16,
    alignItems: 'center',
    gap: 4,
    marginVertical: 4,
  },
  orderCodeLabel: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  orderCodeValue: {
    ...Typography.h2,
    color: Palette.primary,
    letterSpacing: 0.6,
  },
  actions: {
    width: '100%',
    gap: 10,
    marginTop: 8,
  },
});
