import React, { useMemo, useState } from 'react';
import { Image } from 'expo-image';
import {
  FlatList,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { router } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Bell, ChevronRight, ShoppingBag } from 'lucide-react-native';

import { BookCard } from '@/components/books/BookCard';
import { BookCarousel } from '@/components/books/BookCarousel';
import { CategoryItem } from '@/components/books/CategoryItem';
import { ErrorState } from '@/components/common/ErrorState';
import { LoadingState } from '@/components/common/LoadingState';
import { SearchBar } from '@/components/common/SearchBar';
import { showToast } from '@/components/common/ToastBanner';
import { BannerCarousel } from '@/components/home/BannerCarousel';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useBannersQuery, useBooksQuery, useCategoriesQuery } from '@/hooks/useBooks';
import { useAppStore } from '@/store/appStore';
import { GUEST_USER, useAuthStore } from '@/store/authStore';
import { useCartStore } from '@/store/cartStore';
import type { Book } from '@/types';

export default function HomeScreen() {
  const user = useAuthStore((s) => s.user) ?? GUEST_USER;
  const cartCount = useCartStore((s) =>
    s.items.reduce((sum, item) => sum + item.quantity, 0)
  );
  const unreadNotifications = useAppStore(
    (s) => s.notifications.filter((n) => !n.read).length
  );

  const [refreshing, setRefreshing] = useState(false);

  const {
    data: books = [],
    isLoading: booksLoading,
    isError: booksError,
    refetch: refetchBooks,
  } = useBooksQuery();
  const { data: categories = [], refetch: refetchCategories } = useCategoriesQuery();
  const { data: banners = [], refetch: refetchBanners } = useBannersQuery();

  const featuredBooks = useMemo(
    () => [...books].sort((a, b) => b.rating - a.rating || b.reviewCount - a.reviewCount).slice(0, 8),
    [books]
  );
  const bestsellerBooks = useMemo(
    () => [...books].filter((b) => b.soldCount > 0).sort((a, b) => b.soldCount - a.soldCount).slice(0, 8),
    [books]
  );
  const newBooks = useMemo(() => books.slice(0, 8), [books]);
  const recommendedBooks = useMemo(
    () => books.filter((b) => b.stock > 0).slice(0, 8),
    [books]
  );

  const handleRefresh = async () => {
    setRefreshing(true);
    await Promise.all([refetchBooks(), refetchCategories(), refetchBanners()]);
    setRefreshing(false);
  };

  const handleQuickAdd = (book: Book) => {
    showToast(`Đã thêm "${book.title}" vào giỏ hàng`);
  };

  const firstName = user.fullName.trim().split(/\s+/).slice(-1)[0] || 'Bạn';

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.scrollContent}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={handleRefresh}
            tintColor={Palette.primary}
            colors={[Palette.primary]}
          />
        }
      >
        {/* Header */}
        <View style={styles.header}>
          <Pressable
            onPress={() => router.push('/(tabs)/profile')}
            style={styles.userRow}
          >
            <View style={styles.avatar}>
              {user.avatarUrl ? <Image source={user.avatarUrl} style={{ width: '100%', height: '100%', borderRadius: 30 }} /> : <Text style={styles.avatarText}>{user.avatarInitials}</Text>}
            </View>
            <View style={styles.greetingBox}>
              <Text style={styles.greetingSub}>Chào mừng trở lại</Text>
              <Text numberOfLines={1} style={styles.greetingName}>
                Xin chào, {firstName}
              </Text>
            </View>
          </Pressable>

          <View style={styles.headerActions}>
            <Pressable
              onPress={() => router.push('/notifications')}
              accessibilityLabel="Thông báo"
              style={({ pressed }) => [styles.iconBtn, pressed && styles.iconBtnPressed]}
            >
              <Bell size={20} color={Palette.textPrimary} />
              {unreadNotifications > 0 ? (
                <View style={styles.badge}>
                  <Text style={styles.badgeText}>
                    {unreadNotifications > 9 ? '9+' : unreadNotifications}
                  </Text>
                </View>
              ) : null}
            </Pressable>

            <Pressable
              onPress={() => router.push('/(tabs)/cart')}
              accessibilityLabel="Giỏ hàng"
              style={({ pressed }) => [styles.iconBtn, pressed && styles.iconBtnPressed]}
            >
              <ShoppingBag size={20} color={Palette.textPrimary} />
              {cartCount > 0 ? (
                <View style={styles.badge}>
                  <Text style={styles.badgeText}>
                    {cartCount > 99 ? '99+' : cartCount}
                  </Text>
                </View>
              ) : null}
            </Pressable>
          </View>
        </View>

        {/* Search Bar */}
        <View style={styles.searchWrap}>
          <SearchBar
            readOnly
            placeholder="Tìm sách, tác giả, danh mục..."
            onPress={() => router.push('/search')}
            onFilterPress={() => router.push('/books')}
          />
        </View>

        {booksLoading && books.length === 0 ? (
          <LoadingState message="Đang mở kệ sách BookStore..." />
        ) : booksError ? (
          <ErrorState onRetry={refetchBooks} />
        ) : (
          <View style={styles.sections}>
            {/* Promotional Banners */}
            <BannerCarousel banners={banners} />

            {/* Categories */}
            <View style={styles.categorySection}>
              <View style={styles.sectionHeader}>
                <Text style={styles.sectionTitle}>Danh mục sách</Text>
                <Pressable
                  onPress={() => router.push('/(tabs)/categories')}
                  hitSlop={8}
                  style={styles.seeAllBtn}
                >
                  <Text style={styles.seeAllText}>Tất cả</Text>
                  <ChevronRight size={15} color={Palette.primary} />
                </Pressable>
              </View>

              <FlatList
                data={categories}
                keyExtractor={(item) => item.id}
                horizontal
                showsHorizontalScrollIndicator={false}
                contentContainerStyle={styles.categoryList}
                renderItem={({ item }) => (
                  <CategoryItem
                    category={item}
                    onPress={() =>
                      router.push({
                        pathname: '/books',
                        params: { category: item.slug },
                      })
                    }
                  />
                )}
              />
            </View>

            {/* Featured Books */}
            <BookCarousel
              title="Sách nổi bật"
              subtitle="Tuyển chọn được độc giả yêu thích nhất"
              books={featuredBooks}
              onSeeAll={() => router.push('/books')}
              onQuickAdd={handleQuickAdd}
            />

            {/* Bestsellers */}
            <BookCarousel
              title="Sách bán chạy"
              subtitle="Những đầu sách được đặt mua nhiều nhất"
              books={bestsellerBooks}
              onSeeAll={() =>
                router.push({ pathname: '/books', params: { sort: 'bestseller' } })
              }
              onQuickAdd={handleQuickAdd}
            />

            {/* New Releases */}
            <BookCarousel
              title="Sách mới cập nhật"
              subtitle="Những đầu sách vừa có trên BookStore"
              books={newBooks}
              showNewBadge
              onSeeAll={() =>
                router.push({ pathname: '/books', params: { sort: 'newest' } })
              }
              onQuickAdd={handleQuickAdd}
            />

            {/* Recommended for You */}
            <View style={styles.recommendedSection}>
              <View style={styles.sectionHeader}>
                <View style={{ gap: 2 }}>
                  <Text style={styles.sectionTitle}>Gợi ý dành cho bạn</Text>
                  <Text style={styles.sectionSub}>
                    Phù hợp với gu đọc sách của bạn
                  </Text>
                </View>
                <Pressable
                  onPress={() => router.push('/books')}
                  hitSlop={8}
                  style={styles.seeAllBtn}
                >
                  <Text style={styles.seeAllText}>Khám phá</Text>
                  <ChevronRight size={15} color={Palette.primary} />
                </Pressable>
              </View>

              <View style={styles.recommendedGrid}>
                {recommendedBooks.map((book) => (
                  <View key={book.id} style={styles.recommendedCell}>
                    <BookCard
                      book={book}
                      variant="grid"
                      onQuickAdd={handleQuickAdd}
                    />
                  </View>
                ))}
              </View>
            </View>
          </View>
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
    backgroundColor: Palette.background,
  },
  scrollContent: {
    paddingBottom: 28,
  },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    paddingTop: 10,
    paddingBottom: 14,
    gap: 12,
  },
  userRow: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  avatar: {
    width: 44,
    height: 44,
    borderRadius: Radii.pill,
    backgroundColor: Palette.primary,
    alignItems: 'center',
    justifyContent: 'center',
    ...Shadows.soft,
  },
  avatarText: {
    ...Typography.title,
    color: Palette.white,
    fontWeight: '700',
  },
  greetingBox: {
    flex: 1,
    gap: 1,
  },
  greetingSub: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  greetingName: {
    ...Typography.h3,
    fontSize: 18,
    color: Palette.textPrimary,
  },
  headerActions: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  iconBtn: {
    width: 42,
    height: 42,
    borderRadius: Radii.lg,
    backgroundColor: Palette.surface,
    alignItems: 'center',
    justifyContent: 'center',
    ...Shadows.soft,
  },
  iconBtnPressed: {
    backgroundColor: Palette.surfaceMuted,
    transform: [{ scale: 0.96 }],
  },
  badge: {
    position: 'absolute',
    top: -4,
    right: -4,
    minWidth: 18,
    height: 18,
    borderRadius: Radii.pill,
    backgroundColor: Palette.primary,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 4,
    borderWidth: 1.5,
    borderColor: Palette.background,
  },
  badgeText: {
    fontSize: 10,
    fontWeight: '700',
    color: Palette.white,
  },
  searchWrap: {
    paddingHorizontal: 16,
    marginBottom: 18,
  },
  sections: {
    gap: 24,
  },
  categorySection: {
    gap: 12,
  },
  sectionHeader: {
    flexDirection: 'row',
    alignItems: 'flex-end',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
  },
  sectionTitle: {
    ...Typography.h2,
    fontSize: 19,
    color: Palette.textPrimary,
  },
  sectionSub: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  seeAllBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 2,
    paddingVertical: 4,
  },
  seeAllText: {
    ...Typography.captionMedium,
    color: Palette.primary,
  },
  categoryList: {
    paddingHorizontal: 16,
    gap: 10,
    paddingVertical: 2,
  },
  recommendedSection: {
    gap: 14,
  },
  recommendedGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    paddingHorizontal: 16,
    gap: 12,
  },
  recommendedCell: {
    width: '48.2%',
  },
});
