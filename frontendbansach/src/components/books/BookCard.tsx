import React from 'react';
import { Pressable, StyleSheet, Text, View, type StyleProp, type ViewStyle } from 'react-native';
import { BookImage } from '@/components/books/BookImage';
import { router } from 'expo-router';
import { Heart, Plus } from 'lucide-react-native';

import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useCartStore } from '@/store/cartStore';
import { useWishlistStore } from '@/store/wishlistStore';
import type { Book } from '@/types';
import { calculateDiscountPercent } from '@/utils/format';
import { DiscountBadge } from '@/components/common/DiscountBadge';
import { PriceDisplay } from '@/components/common/PriceDisplay';
import { RatingStars } from '@/components/common/RatingStars';

interface BookCardProps {
  book: Book;
  variant?: 'carousel' | 'grid' | 'horizontal';
  showNewBadge?: boolean;
  style?: StyleProp<ViewStyle>;
  onQuickAdd?: (book: Book) => void;
}

export const BookCard = React.memo(function BookCard({
  book,
  variant = 'carousel',
  showNewBadge = false,
  style,
  onQuickAdd,
}: BookCardProps) {
  const isWishlisted = useWishlistStore((s) => s.bookIds.includes(book.id));
  const toggleWishlist = useWishlistStore((s) => s.toggleWishlist);
  const addItem = useCartStore((s) => s.addItem);

  const discountPercent = calculateDiscountPercent(book.price, book.originalPrice);

  const handleOpenDetail = () => {
    router.push({ pathname: '/books/[id]', params: { id: book.id } });
  };

  const handleAddToCart = () => {
    if (book.stock <= 0) return;
    addItem(book, 1);
    onQuickAdd?.(book);
  };

  if (variant === 'horizontal') {
    return (
      <Pressable
        onPress={handleOpenDetail}
        style={({ pressed }) => [
          styles.horizontalCard,
          pressed && styles.pressed,
          style,
        ]}
      >
        <View style={styles.horizontalImageWrap}>
          <BookImage
            source={book.coverImage}
            title={book.title}
            style={styles.coverImg}
            contentFit="cover"
            transition={200}
          />
          {showNewBadge || book.isNew ? (
            <View style={styles.newBadgeSmall}>
              <Text style={styles.newBadgeText}>NEW</Text>
            </View>
          ) : null}
        </View>

        <View style={styles.horizontalContent}>
          <View style={styles.horizontalTopRow}>
            <Text style={styles.categoryLabel}>{book.categoryName}</Text>
            <Pressable
              onPress={() => toggleWishlist(book.id)}
              hitSlop={10}
              accessibilityLabel="Yêu thích"
            >
              <Heart
                size={18}
                color={isWishlisted ? Palette.error : Palette.textMuted}
                fill={isWishlisted ? Palette.error : 'transparent'}
              />
            </Pressable>
          </View>

          <Text numberOfLines={2} style={styles.title}>
            {book.title}
          </Text>
          <Text numberOfLines={1} style={styles.author}>
            {book.author}
          </Text>

          <RatingStars rating={book.rating} reviewCount={book.reviewCount} compact />

          <View style={styles.horizontalBottomRow}>
            <PriceDisplay
              price={book.price}
              originalPrice={book.originalPrice}
              size="sm"
              showBadge
            />
            <Pressable
              onPress={handleAddToCart}
              hitSlop={6}
              accessibilityLabel={`Thêm ${book.title} vào giỏ`}
              style={({ pressed }) => [styles.quickAddBtn, pressed && styles.quickAddPressed]}
            >
              <Plus size={16} color={Palette.white} />
            </Pressable>
          </View>
        </View>
      </Pressable>
    );
  }

  return (
    <Pressable
      onPress={handleOpenDetail}
      style={({ pressed }) => [
        styles.card,
        variant === 'carousel' ? styles.carouselWidth : styles.gridWidth,
        pressed && styles.pressed,
        style,
      ]}
    >
      <View style={styles.coverWrapper}>
        <View style={styles.coverShadowBox}>
          <BookImage
            source={book.coverImage}
            title={book.title}
            style={styles.coverImg}
            contentFit="cover"
            transition={220}
          />
        </View>

        <View style={styles.topLeftBadges}>
          {showNewBadge || book.isNew ? (
            <View style={styles.newBadge}>
              <Text style={styles.newBadgeText}>NEW</Text>
            </View>
          ) : null}
          {discountPercent > 0 ? <DiscountBadge percent={discountPercent} /> : null}
        </View>

        <Pressable
          onPress={() => toggleWishlist(book.id)}
          hitSlop={8}
          accessibilityLabel={isWishlisted ? 'Bỏ yêu thích' : 'Thêm yêu thích'}
          style={({ pressed }) => [
            styles.wishlistBtn,
            pressed && { transform: [{ scale: 0.9 }] },
          ]}
        >
          <Heart
            size={15}
            color={isWishlisted ? Palette.error : Palette.textSecondary}
            fill={isWishlisted ? Palette.error : 'transparent'}
          />
        </Pressable>
      </View>

      <View style={styles.infoBox}>
        <Text numberOfLines={2} style={styles.title}>
          {book.title}
        </Text>
        <Text numberOfLines={1} style={styles.author}>
          {book.author}
        </Text>

        <RatingStars rating={book.rating} reviewCount={book.reviewCount} compact size={12} />

        <View style={styles.priceActionRow}>
          <PriceDisplay
            price={book.price}
            originalPrice={book.originalPrice}
            size="sm"
          />
          <Pressable
            onPress={handleAddToCart}
            hitSlop={6}
            accessibilityLabel={`Thêm ${book.title} vào giỏ`}
            style={({ pressed }) => [styles.quickAddBtn, pressed && styles.quickAddPressed]}
          >
            <Plus size={15} color={Palette.white} />
          </Pressable>
        </View>
      </View>
    </Pressable>
  );
});

const styles = StyleSheet.create({
  card: {
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    padding: 10,
    ...Shadows.card,
  },
  carouselWidth: {
    width: 162,
  },
  gridWidth: {
    flex: 1,
  },
  pressed: {
    opacity: 0.94,
    transform: [{ scale: 0.985 }],
  },
  coverWrapper: {
    position: 'relative',
    width: '100%',
    aspectRatio: 0.72,
    borderRadius: Radii.md,
    backgroundColor: Palette.surfaceMuted,
    overflow: 'hidden',
    marginBottom: 10,
  },
  coverShadowBox: {
    flex: 1,
  },
  coverImg: {
    width: '100%',
    height: '100%',
  },
  topLeftBadges: {
    position: 'absolute',
    top: 8,
    left: 8,
    gap: 4,
    alignItems: 'flex-start',
  },
  newBadge: {
    backgroundColor: Palette.success,
    paddingHorizontal: 7,
    paddingVertical: 3,
    borderRadius: Radii.sm,
  },
  newBadgeSmall: {
    position: 'absolute',
    top: 6,
    left: 6,
    backgroundColor: Palette.success,
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 6,
  },
  newBadgeText: {
    fontSize: 10,
    fontWeight: '700',
    color: Palette.white,
    letterSpacing: 0.4,
  },
  wishlistBtn: {
    position: 'absolute',
    top: 8,
    right: 8,
    width: 30,
    height: 30,
    borderRadius: Radii.pill,
    backgroundColor: 'rgba(255,255,255,0.92)',
    alignItems: 'center',
    justifyContent: 'center',
    ...Shadows.soft,
  },
  infoBox: {
    gap: 5,
    flex: 1,
    justifyContent: 'space-between',
  },
  title: {
    ...Typography.title,
    fontSize: 14,
    lineHeight: 19,
    color: Palette.textPrimary,
  },
  author: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  priceActionRow: {
    flexDirection: 'row',
    alignItems: 'flex-end',
    justifyContent: 'space-between',
    marginTop: 4,
    gap: 6,
  },
  quickAddBtn: {
    width: 30,
    height: 30,
    borderRadius: Radii.md,
    backgroundColor: Palette.primary,
    alignItems: 'center',
    justifyContent: 'center',
  },
  quickAddPressed: {
    backgroundColor: Palette.primaryDark,
    transform: [{ scale: 0.92 }],
  },
  horizontalCard: {
    flexDirection: 'row',
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    padding: 12,
    gap: 14,
    ...Shadows.card,
  },
  horizontalImageWrap: {
    width: 86,
    aspectRatio: 0.68,
    borderRadius: Radii.md,
    overflow: 'hidden',
    backgroundColor: Palette.surfaceMuted,
  },
  horizontalContent: {
    flex: 1,
    justifyContent: 'space-between',
    gap: 4,
  },
  horizontalTopRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  categoryLabel: {
    ...Typography.small,
    color: Palette.primary,
    fontWeight: '600',
  },
  horizontalBottomRow: {
    flexDirection: 'row',
    alignItems: 'flex-end',
    justifyContent: 'space-between',
    marginTop: 4,
  },
});
