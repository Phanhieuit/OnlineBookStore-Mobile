import React, { useEffect, useRef, useState } from 'react';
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
import { BookImage } from '@/components/books/BookImage';
import { router } from 'expo-router';
import { ArrowRight } from 'lucide-react-native';

import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import type { BannerItem } from '@/types';

interface BannerCarouselProps {
  banners: BannerItem[];
}

export function BannerCarousel({ banners }: BannerCarouselProps) {
  const { width } = useWindowDimensions();
  const cardWidth = Math.min(width - 32, 560);
  const flatListRef = useRef<FlatList<BannerItem>>(null);
  const [activeIndex, setActiveIndex] = useState(0);

  useEffect(() => {
    if (banners.length <= 1) return;
    const timer = setInterval(() => {
      setActiveIndex((prev) => {
        const next = (prev + 1) % banners.length;
        flatListRef.current?.scrollToIndex({ index: next, animated: true });
        return next;
      });
    }, 4500);

    return () => clearInterval(timer);
  }, [banners.length]);

  const handleMomentumScrollEnd = (e: NativeSyntheticEvent<NativeScrollEvent>) => {
    const offsetX = e.nativeEvent.contentOffset.x;
    const nextIndex = Math.round(offsetX / (cardWidth + 12));
    if (nextIndex >= 0 && nextIndex < banners.length) {
      setActiveIndex(nextIndex);
    }
  };

  const handleBannerPress = (banner: BannerItem) => {
    if (banner.targetBookId) {
      router.push({ pathname: '/books/[id]', params: { id: banner.targetBookId } });
    } else if (banner.targetCategory) {
      router.push({ pathname: '/books', params: { category: banner.targetCategory } });
    } else {
      router.push('/books');
    }
  };

  if (banners.length === 0) return null;

  return (
    <View style={styles.wrapper}>
      <FlatList
        ref={flatListRef}
        data={banners}
        keyExtractor={(item) => item.id}
        horizontal
        pagingEnabled={false}
        snapToInterval={cardWidth + 12}
        decelerationRate="fast"
        showsHorizontalScrollIndicator={false}
        onMomentumScrollEnd={handleMomentumScrollEnd}
        contentContainerStyle={styles.listContent}
        getItemLayout={(_, index) => ({
          length: cardWidth + 12,
          offset: (cardWidth + 12) * index,
          index,
        })}
        renderItem={({ item }) => (
          <Pressable
            onPress={() => handleBannerPress(item)}
            style={({ pressed }) => [
              styles.bannerCard,
              { width: cardWidth, backgroundColor: item.bgColor },
              pressed && { opacity: 0.95 },
            ]}
          >
            <View style={styles.decorCircle} />

            <View style={styles.leftContent}>
              <View style={styles.badge}>
                <Text style={styles.badgeText}>{item.badge}</Text>
              </View>
              <Text numberOfLines={2} style={styles.title}>
                {item.title}
              </Text>
              <Text numberOfLines={2} style={styles.subtitle}>
                {item.subtitle}
              </Text>

              <View style={styles.ctaPill}>
                <Text style={styles.ctaText}>{item.ctaLabel}</Text>
                <ArrowRight size={14} color={Palette.textPrimary} />
              </View>
            </View>

            <View style={styles.rightCoverWrap}>
              <BookImage
                source={item.image}
                title={item.title}
                style={styles.bookImage}
                contentFit="cover"
                transition={200}
              />
            </View>
          </Pressable>
        )}
      />

      <View style={styles.dotsRow}>
        {banners.map((banner, idx) => (
          <View
            key={banner.id}
            style={[
              styles.dot,
              idx === activeIndex ? styles.dotActive : styles.dotInactive,
            ]}
          />
        ))}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  wrapper: {
    gap: 10,
  },
  listContent: {
    paddingHorizontal: 16,
    gap: 12,
  },
  bannerCard: {
    borderRadius: Radii.xl,
    padding: 18,
    minHeight: 168,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    overflow: 'hidden',
    gap: 12,
    ...Shadows.card,
  },
  decorCircle: {
    position: 'absolute',
    right: -32,
    top: -32,
    width: 150,
    height: 150,
    borderRadius: 75,
    backgroundColor: 'rgba(255,255,255,0.08)',
  },
  leftContent: {
    flex: 1,
    gap: 7,
    alignItems: 'flex-start',
  },
  badge: {
    backgroundColor: 'rgba(255,255,255,0.18)',
    paddingHorizontal: 9,
    paddingVertical: 4,
    borderRadius: Radii.pill,
  },
  badgeText: {
    fontSize: 10,
    fontWeight: '700',
    color: Palette.white,
    letterSpacing: 0.7,
  },
  title: {
    ...Typography.h2,
    fontSize: 19,
    lineHeight: 24,
    color: Palette.white,
  },
  subtitle: {
    ...Typography.caption,
    color: 'rgba(255,255,255,0.85)',
    lineHeight: 17,
  },
  ctaPill: {
    marginTop: 4,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: Palette.white,
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: Radii.pill,
  },
  ctaText: {
    ...Typography.captionMedium,
    color: Palette.textPrimary,
  },
  rightCoverWrap: {
    width: 84,
    aspectRatio: 0.68,
    borderRadius: Radii.md,
    overflow: 'hidden',
    transform: [{ rotate: '4deg' }],
    backgroundColor: Palette.surfaceMuted,
    ...Shadows.floating,
  },
  bookImage: {
    width: '100%',
    height: '100%',
  },
  dotsRow: {
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 6,
  },
  dot: {
    height: 6,
    borderRadius: Radii.pill,
  },
  dotActive: {
    width: 20,
    backgroundColor: Palette.primary,
  },
  dotInactive: {
    width: 6,
    backgroundColor: Palette.secondary,
  },
});
