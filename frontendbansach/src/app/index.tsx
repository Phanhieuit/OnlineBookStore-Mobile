import React, { useEffect, useState } from 'react';
import { Animated, StyleSheet, Text, View } from 'react-native';
import { Image } from 'expo-image';
import { router } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';

import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useAppStore } from '@/store/appStore';
import { useAuthStore } from '@/store/authStore';

export default function SplashRoute() {
  const isHydrated = useAuthStore((s) => s.isHydrated);
  const isAuthenticated = useAuthStore((s) => s.isAuthenticated);
  const hasCompletedOnboarding = useAppStore((s) => s.hasCompletedOnboarding);

  const [fadeAnim] = useState(() => new Animated.Value(0));
  const [scaleAnim] = useState(() => new Animated.Value(0.88));
  const [textFade] = useState(() => new Animated.Value(0));

  useEffect(() => {
    Animated.sequence([
      Animated.parallel([
        Animated.timing(fadeAnim, {
          toValue: 1,
          duration: 550,
          useNativeDriver: true,
        }),
        Animated.spring(scaleAnim, {
          toValue: 1,
          friction: 7,
          tension: 50,
          useNativeDriver: true,
        }),
      ]),
      Animated.timing(textFade, {
        toValue: 1,
        duration: 400,
        useNativeDriver: true,
      }),
    ]).start();
  }, [fadeAnim, scaleAnim, textFade]);

  useEffect(() => {
    if (!isHydrated) return;

    const timer = setTimeout(() => {
      if (!hasCompletedOnboarding) {
        router.replace('/onboarding');
      } else if (isAuthenticated) {
        router.replace('/(tabs)');
      } else {
        router.replace('/(auth)/login');
      }
    }, 1550);

    return () => clearTimeout(timer);
  }, [isHydrated, isAuthenticated, hasCompletedOnboarding]);

  return (
    <SafeAreaView style={styles.container}>
      <View style={styles.decorTop} />
      <View style={styles.decorBottom} />

      <Animated.View
        style={[
          styles.logoContainer,
          {
            opacity: fadeAnim,
            transform: [{ scale: scaleAnim }],
          },
        ]}
      >
        <View style={styles.logoCard}>
          <Image
            source={require('@/assets/images/bookstore-logo.jpg')}
            style={styles.logoImage}
            contentFit="cover"
          />
        </View>
      </Animated.View>

      <Animated.View style={[styles.textContainer, { opacity: textFade }]}>
        <Text style={styles.brandName}>BookStore</Text>
        <Text style={styles.slogan}>Discover your next favorite book</Text>
      </Animated.View>

      <Animated.View style={[styles.footer, { opacity: textFade }]}>
        <View style={styles.loadingDots}>
          <View style={[styles.dot, styles.dotPrimary]} />
          <View style={[styles.dot, styles.dotSecondary]} />
          <View style={[styles.dot, styles.dotMuted]} />
        </View>
        <Text style={styles.version}>Phiên bản 1.0 • Tuyển chọn tri thức</Text>
      </Animated.View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: Palette.background,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 24,
  },
  decorTop: {
    position: 'absolute',
    top: -80,
    right: -70,
    width: 240,
    height: 240,
    borderRadius: 120,
    backgroundColor: Palette.secondaryLight,
    opacity: 0.7,
  },
  decorBottom: {
    position: 'absolute',
    bottom: -90,
    left: -80,
    width: 260,
    height: 260,
    borderRadius: 130,
    backgroundColor: Palette.primaryLight,
    opacity: 0.75,
  },
  logoContainer: {
    marginBottom: 24,
  },
  logoCard: {
    width: 112,
    height: 112,
    borderRadius: 28,
    overflow: 'hidden',
    backgroundColor: Palette.surface,
    ...Shadows.floating,
  },
  logoImage: {
    width: '100%',
    height: '100%',
  },
  textContainer: {
    alignItems: 'center',
    gap: 8,
  },
  brandName: {
    ...Typography.display,
    fontSize: 34,
    lineHeight: 42,
    color: Palette.textPrimary,
    letterSpacing: -0.6,
  },
  slogan: {
    ...Typography.bodyMedium,
    fontSize: 15,
    color: Palette.primary,
    letterSpacing: 0.2,
  },
  footer: {
    position: 'absolute',
    bottom: 40,
    alignItems: 'center',
    gap: 12,
  },
  loadingDots: {
    flexDirection: 'row',
    gap: 6,
    alignItems: 'center',
  },
  dot: {
    width: 7,
    height: 7,
    borderRadius: Radii.pill,
  },
  dotPrimary: {
    width: 20,
    backgroundColor: Palette.primary,
  },
  dotSecondary: {
    backgroundColor: Palette.secondary,
  },
  dotMuted: {
    backgroundColor: Palette.border,
  },
  version: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
});
