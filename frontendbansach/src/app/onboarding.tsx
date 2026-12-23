import React, { useRef, useState } from 'react';
import {
  FlatList,
  Pressable,
  StyleSheet,
  Text,
  View,
  useWindowDimensions,
  type NativeScrollEvent,
  type NativeSyntheticEvent,
} from 'react-native';
import { Image } from 'expo-image';
import { router } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ArrowRight } from 'lucide-react-native';

import { PrimaryButton } from '@/components/common/PrimaryButton';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useAppStore } from '@/store/appStore';
import { useAuthStore } from '@/store/authStore';

const SLIDES = [
  {
    id: 'slide-1',
    tag: 'THƯ VIỆN PHONG PHÚ',
    title: 'Khám phá hàng ngàn đầu sách',
    description:
      'Từ văn học kinh điển, tiểu thuyết đương đại đến kinh tế, tâm lý học và công nghệ – được tuyển chọn kỹ lưỡng mỗi ngày.',
    image: require('@/assets/images/onboarding-1.jpg'),
  },
  {
    id: 'slide-2',
    tag: 'GỢI Ý THÔNG MINH',
    title: 'Tìm kiếm những cuốn sách phù hợp',
    description:
      'Lọc nhanh theo thể loại, tác giả, mức giá, đánh giá từ cộng đồng độc giả và lưu ngay vào tủ sách yêu thích.',
    image: require('@/assets/images/onboarding-2.jpg'),
  },
  {
    id: 'slide-3',
    tag: 'TRẢI NGHIỆM TIỆN LỢI',
    title: 'Đặt hàng dễ dàng, giao sách tận nhà',
    description:
      'Đóng gói tỉ mỉ chống sốc, theo dõi hành trình đơn hàng minh bạch và hỗ trợ nhiều phương thức thanh toán linh hoạt.',
    image: require('@/assets/images/onboarding-3.jpg'),
  },
];

export default function OnboardingScreen() {
  const { width } = useWindowDimensions();
  const listRef = useRef<FlatList>(null);
  const [activeIndex, setActiveIndex] = useState(0);

  const completeOnboarding = useAppStore((s) => s.completeOnboarding);
  const isAuthenticated = useAuthStore((s) => s.isAuthenticated);

  const finishOnboarding = () => {
    completeOnboarding();
    if (isAuthenticated) {
      router.replace('/(tabs)');
    } else {
      router.replace('/(auth)/login');
    }
  };

  const handleNext = () => {
    if (activeIndex < SLIDES.length - 1) {
      const next = activeIndex + 1;
      listRef.current?.scrollToIndex({ index: next, animated: true });
      setActiveIndex(next);
    } else {
      finishOnboarding();
    }
  };

  const handleMomentumEnd = (e: NativeSyntheticEvent<NativeScrollEvent>) => {
    const idx = Math.round(e.nativeEvent.contentOffset.x / width);
    if (idx >= 0 && idx < SLIDES.length) {
      setActiveIndex(idx);
    }
  };

  const isLast = activeIndex === SLIDES.length - 1;

  return (
    <SafeAreaView style={styles.container}>
      <View style={styles.topBar}>
        <View style={styles.brandChip}>
          <Text style={styles.brandChipText}>BookStore</Text>
        </View>

        <Pressable
          onPress={finishOnboarding}
          hitSlop={10}
          style={({ pressed }) => [styles.skipBtn, pressed && { opacity: 0.65 }]}
        >
          <Text style={styles.skipText}>Bỏ qua</Text>
        </Pressable>
      </View>

      <FlatList
        ref={listRef}
        data={SLIDES}
        keyExtractor={(item) => item.id}
        horizontal
        pagingEnabled
        showsHorizontalScrollIndicator={false}
        onMomentumScrollEnd={handleMomentumEnd}
        renderItem={({ item }) => (
          <View style={[styles.slide, { width }]}>
            <View style={styles.illustrationFrame}>
              <Image
                source={item.image}
                style={styles.illustration}
                contentFit="cover"
                transition={250}
              />
            </View>

            <View style={styles.copyBox}>
              <View style={styles.tagPill}>
                <Text style={styles.tagText}>{item.tag}</Text>
              </View>
              <Text style={styles.title}>{item.title}</Text>
              <Text style={styles.description}>{item.description}</Text>
            </View>
          </View>
        )}
      />

      <View style={styles.bottomBar}>
        <View style={styles.pagination}>
          {SLIDES.map((s, i) => (
            <View
              key={s.id}
              style={[styles.dot, i === activeIndex ? styles.dotActive : styles.dotInactive]}
            />
          ))}
        </View>

        <PrimaryButton
          title={isLast ? 'Bắt đầu' : 'Tiếp tục'}
          onPress={handleNext}
          icon={<ArrowRight size={18} color={Palette.white} />}
          style={styles.ctaButton}
        />
      </View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: Palette.background,
  },
  topBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 20,
    paddingTop: 8,
    paddingBottom: 12,
  },
  brandChip: {
    backgroundColor: Palette.primaryLight,
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: Radii.pill,
  },
  brandChipText: {
    ...Typography.captionMedium,
    color: Palette.primary,
    fontWeight: '700',
  },
  skipBtn: {
    paddingHorizontal: 10,
    paddingVertical: 6,
  },
  skipText: {
    ...Typography.bodyMedium,
    color: Palette.textSecondary,
  },
  slide: {
    flex: 1,
    paddingHorizontal: 24,
    justifyContent: 'center',
    alignItems: 'center',
    gap: 28,
  },
  illustrationFrame: {
    width: '100%',
    maxWidth: 320,
    aspectRatio: 1,
    borderRadius: 28,
    overflow: 'hidden',
    backgroundColor: Palette.surface,
    ...Shadows.card,
  },
  illustration: {
    width: '100%',
    height: '100%',
  },
  copyBox: {
    alignItems: 'center',
    gap: 10,
    maxWidth: 340,
  },
  tagPill: {
    backgroundColor: Palette.secondaryLight,
    paddingHorizontal: 12,
    paddingVertical: 5,
    borderRadius: Radii.pill,
  },
  tagText: {
    fontSize: 11,
    fontWeight: '700',
    letterSpacing: 0.7,
    color: Palette.primaryDark,
  },
  title: {
    ...Typography.h1,
    fontSize: 25,
    lineHeight: 33,
    color: Palette.textPrimary,
    textAlign: 'center',
  },
  description: {
    ...Typography.body,
    color: Palette.textSecondary,
    textAlign: 'center',
    lineHeight: 22,
  },
  bottomBar: {
    paddingHorizontal: 24,
    paddingBottom: 24,
    paddingTop: 12,
    gap: 20,
  },
  pagination: {
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 8,
  },
  dot: {
    height: 7,
    borderRadius: Radii.pill,
  },
  dotActive: {
    width: 26,
    backgroundColor: Palette.primary,
  },
  dotInactive: {
    width: 7,
    backgroundColor: Palette.secondary,
  },
  ctaButton: {
    width: '100%',
  },
});
