import React, { useMemo } from 'react';
import { FlatList, Pressable, StyleSheet, Text, View } from 'react-native';
import { BookImage } from '@/components/books/BookImage';
import { router } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Heart, ShoppingCart, Trash2 } from 'lucide-react-native';

import { EmptyState } from '@/components/common/EmptyState';
import { PriceDisplay } from '@/components/common/PriceDisplay';
import { PrimaryButton } from '@/components/common/PrimaryButton';
import { RatingStars } from '@/components/common/RatingStars';
import { showToast } from '@/components/common/ToastBanner';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useBooksQuery } from '@/hooks/useBooks';
import { ErrorState } from '@/components/common/ErrorState';
import { LoadingState } from '@/components/common/LoadingState';
import { useCartStore } from '@/store/cartStore';
import { useWishlistStore } from '@/store/wishlistStore';
import type { Book } from '@/types';

export default function WishlistScreen() {
  const bookIds = useWishlistStore((s) => s.bookIds);
  const removeWishlist = useWishlistStore((s) => s.removeWishlist);
  const addItem = useCartStore((s) => s.addItem);
  const { data: books = [], isLoading, isError, refetch } = useBooksQuery();

  const wishlistedBooks = useMemo(
    () =>
      bookIds
        .map((id) => books.find((b) => b.id === id))
        .filter((b): b is Book => Boolean(b)),
    [bookIds, books]
  );

  const handleAddToCart = (book: Book) => {
    if (book.stock < 1) { showToast('Sách đã hết hàng', 'error'); return; }
    addItem(book, 1);
    showToast(`Đã thêm "${book.title}" vào giỏ hàng`);
  };

  const handleRemove = (book: Book) => {
    removeWishlist(book.id);
    showToast(`Đã xóa "${book.title}" khỏi yêu thích`);
  };

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      <View style={styles.header}>
        <View>
          <Text style={styles.title}>Sách yêu thích</Text>
          <Text style={styles.subtitle}>
            {wishlistedBooks.length} đầu sách đang được lưu
          </Text>
        </View>
      </View>

      {isLoading ? <LoadingState /> : isError ? <ErrorState onRetry={refetch} /> : wishlistedBooks.length === 0 ? (
        <EmptyState
          title="Chưa có sách yêu thích"
          description="Nhấn biểu tượng trái tim trên cuốn sách bạn quan tâm để lưu lại và theo dõi dễ dàng."
          icon={<Heart size={34} color={Palette.primary} strokeWidth={1.7} />}
          actionLabel="Khám phá sách hay"
          onAction={() => router.push('/books')}
        />
      ) : (
        <FlatList
          data={wishlistedBooks}
          keyExtractor={(item) => item.id}
          showsVerticalScrollIndicator={false}
          contentContainerStyle={styles.listContent}
          renderItem={({ item }) => (
            <Pressable
              onPress={() =>
                router.push({ pathname: '/books/[id]', params: { id: item.id } })
              }
              style={({ pressed }) => [styles.card, pressed && { opacity: 0.94 }]}
            >
              <View style={styles.coverWrap}>
                <BookImage
                  source={item.coverImage}
                  title={item.title}
                  style={styles.cover}
                  contentFit="cover"
                />
              </View>

              <View style={styles.info}>
                <View style={styles.topRow}>
                  <Text style={styles.category}>{item.categoryName}</Text>
                  <Pressable
                    onPress={() => handleRemove(item)}
                    hitSlop={10}
                    accessibilityLabel="Xóa khỏi yêu thích"
                  >
                    <Trash2 size={17} color={Palette.textSecondary} />
                  </Pressable>
                </View>

                <Text numberOfLines={2} style={styles.bookTitle}>
                  {item.title}
                </Text>
                <Text numberOfLines={1} style={styles.author}>
                  {item.author}
                </Text>

                <RatingStars
                  rating={item.rating}
                  reviewCount={item.reviewCount}
                  compact
                />

                <View style={styles.bottomRow}>
                  <PriceDisplay
                    price={item.price}
                    originalPrice={item.originalPrice}
                    size="sm"
                    showBadge
                  />
                  <PrimaryButton
                    title="Thêm vào giỏ"
                    size="md"
                    onPress={() => handleAddToCart(item)}
                    icon={<ShoppingCart size={14} color={Palette.white} />}
                    style={styles.addBtn}
                    textStyle={{ fontSize: 12 }}
                  />
                </View>
              </View>
            </Pressable>
          )}
        />
      )}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
    backgroundColor: Palette.background,
  },
  header: {
    paddingHorizontal: 16,
    paddingTop: 12,
    paddingBottom: 14,
  },
  title: {
    ...Typography.h1,
    color: Palette.textPrimary,
  },
  subtitle: {
    ...Typography.body,
    color: Palette.textSecondary,
    marginTop: 2,
  },
  listContent: {
    paddingHorizontal: 16,
    paddingBottom: 28,
    gap: 12,
  },
  card: {
    flexDirection: 'row',
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    padding: 12,
    gap: 14,
    ...Shadows.card,
  },
  coverWrap: {
    width: 88,
    aspectRatio: 0.68,
    borderRadius: Radii.md,
    overflow: 'hidden',
    backgroundColor: Palette.surfaceMuted,
  },
  cover: {
    width: '100%',
    height: '100%',
  },
  info: {
    flex: 1,
    justifyContent: 'space-between',
    gap: 4,
  },
  topRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  category: {
    ...Typography.small,
    color: Palette.primary,
    fontWeight: '600',
  },
  bookTitle: {
    ...Typography.title,
    color: Palette.textPrimary,
  },
  author: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  bottomRow: {
    flexDirection: 'row',
    alignItems: 'flex-end',
    justifyContent: 'space-between',
    gap: 8,
    marginTop: 6,
  },
  addBtn: {
    height: 36,
    paddingHorizontal: 12,
    borderRadius: Radii.md,
  },
});
