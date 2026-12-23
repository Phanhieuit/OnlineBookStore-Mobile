import React, { useState } from 'react';
import {
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { BookImage } from '@/components/books/BookImage';
import { router, useLocalSearchParams } from 'expo-router';
import { SafeAreaView, useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  BadgeCheck,
  CheckCircle2,
  Heart,
  ShoppingBag,
  ShoppingCart,
  Zap,
} from 'lucide-react-native';

import { BookCarousel } from '@/components/books/BookCarousel';
import { ReviewEditor } from '@/components/books/ReviewEditor';
import { useAuthStore } from '@/store/authStore';
import { apiClient } from '@/services/api/client';
import { ErrorState } from '@/components/common/ErrorState';
import { LoadingState } from '@/components/common/LoadingState';
import { PriceDisplay } from '@/components/common/PriceDisplay';
import { PrimaryButton } from '@/components/common/PrimaryButton';
import { QuantitySelector } from '@/components/common/QuantitySelector';
import { RatingStars } from '@/components/common/RatingStars';
import { SecondaryButton } from '@/components/common/SecondaryButton';
import { showToast } from '@/components/common/ToastBanner';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useBookDetailQuery, useRelatedBooksQuery } from '@/hooks/useBooks';
import { useCartStore } from '@/store/cartStore';
import { useWishlistStore } from '@/store/wishlistStore';
import { formatDateShort } from '@/utils/format';

export default function BookDetailScreen() {
  const userId = useAuthStore((state) => state.user?.id);
  const { id } = useLocalSearchParams<{ id: string }>();
  const insets = useSafeAreaInsets();
  const [quantity, setQuantity] = useState(1);
  const [expandedDesc, setExpandedDesc] = useState(false);

  const { data: book, isLoading, isError, refetch } = useBookDetailQuery(id ?? '');
  const { data: relatedBooks = [] } = useRelatedBooksQuery(book);

  const isWishlisted = useWishlistStore((s) =>
    book ? s.bookIds.includes(book.id) : false
  );
  const toggleWishlist = useWishlistStore((s) => s.toggleWishlist);
  const addItem = useCartStore((s) => s.addItem);
  const cartCount = useCartStore((s) =>
    s.items.reduce((sum, item) => sum + item.quantity, 0)
  );

  if (isLoading) {
    return (
      <SafeAreaView style={styles.safe}>
        <LoadingState message="Đang tải thông tin sách..." />
      </SafeAreaView>
    );
  }

  if (isError || !book) {
    return (
      <SafeAreaView style={styles.safe}>
        <ErrorState onRetry={refetch} />
      </SafeAreaView>
    );
  }

  const handleToggleWishlist = () => {
    const added = toggleWishlist(book.id);
    showToast(
      added ? 'Đã thêm vào danh sách yêu thích' : 'Đã xóa khỏi danh sách yêu thích'
    );
  };

  const handleAddToCart = () => {
    addItem(book, quantity);
    showToast(`Đã thêm ${quantity} cuốn "${book.title}" vào giỏ hàng`);
  };

  const handleBuyNow = () => {
    addItem(book, quantity);
    router.push('/checkout');
  };

  const inStock = book.stock > 0;

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      {/* Top Bar */}
      <View style={styles.topBar}>
        <Pressable
          onPress={() => (router.canGoBack() ? router.back() : router.replace('/(tabs)'))}
          hitSlop={8}
          style={({ pressed }) => [styles.iconBtn, pressed && styles.iconBtnPressed]}
          accessibilityLabel="Quay lại"
        >
          <ArrowLeft size={20} color={Palette.textPrimary} />
        </Pressable>

        <Text numberOfLines={1} style={styles.topBarTitle}>
          Chi tiết sách
        </Text>

        <View style={styles.topActions}>
          <Pressable
            onPress={handleToggleWishlist}
            hitSlop={8}
            style={({ pressed }) => [styles.iconBtn, pressed && styles.iconBtnPressed]}
            accessibilityLabel="Yêu thích"
          >
            <Heart
              size={20}
              color={isWishlisted ? Palette.error : Palette.textPrimary}
              fill={isWishlisted ? Palette.error : 'transparent'}
            />
          </Pressable>

          <Pressable
            onPress={() => router.push('/(tabs)/cart')}
            hitSlop={8}
            style={({ pressed }) => [styles.iconBtn, pressed && styles.iconBtnPressed]}
            accessibilityLabel="Giỏ hàng"
          >
            <ShoppingBag size={20} color={Palette.textPrimary} />
            {cartCount > 0 ? (
              <View style={styles.cartBadge}>
                <Text style={styles.cartBadgeText}>
                  {cartCount > 99 ? '99+' : cartCount}
                </Text>
              </View>
            ) : null}
          </Pressable>
        </View>
      </View>

      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.scrollContent}
      >
        {/* Hero Cover Showcase */}
        <View style={styles.heroBackdrop}>
          <View style={styles.coverCard}>
            <BookImage
              source={book.coverImage}
            title={book.title}
              style={styles.coverImage}
              contentFit="cover"
              transition={250}
            />
          </View>
        </View>

        {/* Main Info Card */}
        <View style={styles.mainSection}>
          <View style={styles.metaTopRow}>
            <Pressable
              onPress={() =>
                router.push({
                  pathname: '/books',
                  params: { category: book.categorySlug },
                })
              }
              style={styles.categoryChip}
            >
              <Text style={styles.categoryText}>{book.categoryName}</Text>
            </Pressable>

            <View
              style={[
                styles.stockPill,
                { backgroundColor: inStock ? Palette.successLight : Palette.errorLight },
              ]}
            >
              <CheckCircle2
                size={13}
                color={inStock ? Palette.success : Palette.error}
              />
              <Text
                style={[
                  styles.stockText,
                  { color: inStock ? Palette.success : Palette.error },
                ]}
              >
                {inStock ? `Còn hàng (${book.stock} cuốn)` : 'Tạm hết hàng'}
              </Text>
            </View>
          </View>

          <Text style={styles.title}>{book.title}</Text>

          <View style={styles.authorPubRow}>
            <Text style={styles.authorLabel}>
              Tác giả: <Text style={styles.authorValue}>{book.author}</Text>
            </Text>
            <Text style={styles.dotSep}>•</Text>
            <Text style={styles.authorLabel}>{book.publisher}</Text>
          </View>

          <View style={styles.ratingRow}>
            <RatingStars rating={book.rating} reviewCount={book.reviewCount} size={15} />
            <Text style={styles.soldText}>
              Đã bán {book.soldCount.toLocaleString('vi-VN')}
            </Text>
          </View>

          <View style={styles.priceBox}>
            <PriceDisplay
              price={book.price}
              originalPrice={book.originalPrice}
              size="lg"
              showBadge
            />
          </View>

          {/* Quantity Row */}
          <View style={styles.quantityRow}>
            <View>
              <Text style={styles.quantityLabel}>Số lượng muốn mua</Text>
              <Text style={styles.quantitySub}>
                Tối đa {book.stock} cuốn có sẵn
              </Text>
            </View>
            <QuantitySelector
              value={quantity}
              min={1}
              max={book.stock}
              onChange={setQuantity}
            />
          </View>
        </View>

        {/* Description */}
        <View style={styles.sectionCard}>
          <Text style={styles.sectionHeading}>Giới thiệu nội dung</Text>
          <Text
            numberOfLines={expandedDesc ? undefined : 4}
            style={styles.description}
          >
            {book.description}
          </Text>
          <Pressable
            onPress={() => setExpandedDesc((prev) => !prev)}
            hitSlop={8}
          >
            <Text style={styles.readMoreText}>
              {expandedDesc ? 'Thu gọn' : 'Đọc thêm'}
            </Text>
          </Pressable>
        </View>

        {/* Specs Table */}
        <View style={styles.sectionCard}>
          <Text style={styles.sectionHeading}>Thông tin chi tiết</Text>
          <View style={styles.specsList}>
            <SpecRow label="Nhà xuất bản" value={book.publisher} />
            <SpecRow label="Năm xuất bản" value={String(book.publishYear)} />
            <SpecRow label="Số trang" value={`${book.pages} trang`} />
            {book.coverType ? <SpecRow label="Hình thức bìa" value={book.coverType} /> : null}
            {book.dimensions ? <SpecRow label="Kích thước" value={book.dimensions} /> : null}
            <SpecRow label="Ngôn ngữ" value={book.language} />
            <SpecRow label="Mã ISBN" value={book.isbn} isLast />
          </View>
        </View>

        {/* Customer Reviews */}
        <View style={styles.sectionCard}>
          <View style={styles.reviewHeader}>
            <Text style={styles.sectionHeading}>Đánh giá của khách hàng</Text>
            <RatingStars rating={book.rating} compact />
          </View>

          <ReviewEditor bookId={book.id} />
          {book.reviews.length === 0 ? (
            <Text style={styles.noReviewText}>
              Chưa có nhận xét chi tiết cho ấn bản này. Hãy là độc giả đầu tiên chia sẻ cảm nhận sau khi mua sách!
            </Text>
          ) : (
            <View style={styles.reviewsList}>
              {book.reviews.map((rev) => (
                <View key={rev.id} style={styles.reviewItem}>
                  <View style={styles.reviewTop}>
                    <View style={styles.reviewerBadge}>
                      <Text style={styles.reviewerInitials}>
                        {rev.userInitials}
                      </Text>
                    </View>
                    <View style={{ flex: 1, gap: 2 }}>
                      <View style={styles.reviewerNameRow}>
                        <Text style={styles.reviewerName}>{rev.userName}</Text>
                        {rev.verifiedPurchase ? (
                          <View style={styles.verifiedTag}>
                            <BadgeCheck size={12} color={Palette.success} />
                            <Text style={styles.verifiedText}>Đã mua</Text>
                          </View>
                        ) : null}
                      </View>
                      <Text style={styles.reviewDate}>
                        {formatDateShort(rev.createdAt)}
                      </Text>
                    </View>
                    <RatingStars rating={rev.rating} compact size={12} />
                  </View>
                  <Text style={styles.reviewComment}>{rev.comment}</Text>
                  {rev.userId === userId ? <Pressable onPress={() => {
                    void apiClient.delete('/reviews/' + rev.id).then(() => { showToast('Đã xóa đánh giá'); void refetch(); })
                      .catch((error) => showToast(error.message, 'error'));
                  }}><Text style={{ color: Palette.error }}>Xóa đánh giá của tôi</Text></Pressable> : null}
                </View>
              ))}
            </View>
          )}
        </View>

        {/* Related Books */}
        <View style={{ marginTop: 6 }}>
          <BookCarousel
            title="Sách liên quan"
            subtitle="Có thể bạn cũng yêu thích"
            books={relatedBooks}
            onQuickAdd={(b) => showToast(`Đã thêm "${b.title}" vào giỏ hàng`)}
          />
        </View>
      </ScrollView>

      {/* Bottom Sticky Action Bar */}
      <View
        style={[
          styles.bottomBar,
          { paddingBottom: Math.max(insets.bottom, 12) },
        ]}
      >
        <Pressable
          onPress={handleToggleWishlist}
          accessibilityLabel="Yêu thích"
          style={[
            styles.wishlistSquare,
            isWishlisted && styles.wishlistSquareActive,
          ]}
        >
          <Heart
            size={21}
            color={isWishlisted ? Palette.error : Palette.textPrimary}
            fill={isWishlisted ? Palette.error : 'transparent'}
          />
        </Pressable>

        <SecondaryButton
          title="Thêm vào giỏ"
          onPress={handleAddToCart}
          disabled={!inStock}
          icon={<ShoppingCart size={17} color={Palette.primary} />}
          style={{ flex: 1 }}
        />

        <PrimaryButton
          title="Mua ngay"
          onPress={handleBuyNow}
          disabled={!inStock}
          icon={<Zap size={17} color={Palette.white} />}
          style={{ flex: 1 }}
        />
      </View>
    </SafeAreaView>
  );
}

function SpecRow({
  label,
  value,
  isLast = false,
}: {
  label: string;
  value: string;
  isLast?: boolean;
}) {
  return (
    <View style={[styles.specRow, !isLast && styles.specRowBorder]}>
      <Text style={styles.specLabel}>{label}</Text>
      <Text style={styles.specValue}>{value}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
    backgroundColor: Palette.background,
  },
  topBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    paddingVertical: 10,
    gap: 12,
  },
  topBarTitle: {
    flex: 1,
    textAlign: 'center',
    ...Typography.h3,
    color: Palette.textPrimary,
  },
  topActions: {
    flexDirection: 'row',
    gap: 8,
  },
  iconBtn: {
    width: 40,
    height: 40,
    borderRadius: Radii.md,
    backgroundColor: Palette.surface,
    alignItems: 'center',
    justifyContent: 'center',
    ...Shadows.soft,
  },
  iconBtnPressed: {
    backgroundColor: Palette.surfaceMuted,
  },
  cartBadge: {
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
  cartBadgeText: {
    fontSize: 10,
    fontWeight: '700',
    color: Palette.white,
  },
  scrollContent: {
    paddingBottom: 28,
    gap: 14,
  },
  heroBackdrop: {
    backgroundColor: Palette.secondaryLight,
    marginHorizontal: 16,
    borderRadius: 24,
    paddingVertical: 26,
    alignItems: 'center',
    justifyContent: 'center',
  },
  coverCard: {
    width: 186,
    aspectRatio: 0.68,
    borderRadius: Radii.lg,
    overflow: 'hidden',
    backgroundColor: Palette.surface,
    ...Shadows.floating,
  },
  coverImage: {
    width: '100%',
    height: '100%',
  },
  mainSection: {
    backgroundColor: Palette.surface,
    marginHorizontal: 16,
    borderRadius: Radii.xl,
    padding: 18,
    gap: 10,
    ...Shadows.card,
  },
  metaTopRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
  },
  categoryChip: {
    backgroundColor: Palette.primaryLight,
    paddingHorizontal: 11,
    paddingVertical: 5,
    borderRadius: Radii.pill,
  },
  categoryText: {
    ...Typography.captionMedium,
    color: Palette.primary,
  },
  stockPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: Radii.pill,
  },
  stockText: {
    ...Typography.captionMedium,
  },
  title: {
    ...Typography.h1,
    fontSize: 22,
    lineHeight: 29,
    color: Palette.textPrimary,
    marginTop: 2,
  },
  authorPubRow: {
    flexDirection: 'row',
    alignItems: 'center',
    flexWrap: 'wrap',
    gap: 6,
  },
  authorLabel: {
    ...Typography.body,
    color: Palette.textSecondary,
  },
  authorValue: {
    color: Palette.textPrimary,
    fontWeight: '600',
  },
  dotSep: {
    color: Palette.textMuted,
  },
  ratingRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginTop: 2,
  },
  soldText: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  priceBox: {
    paddingTop: 6,
    paddingBottom: 8,
    borderBottomWidth: 1,
    borderBottomColor: Palette.borderSubtle,
  },
  quantityRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingTop: 4,
  },
  quantityLabel: {
    ...Typography.title,
    color: Palette.textPrimary,
  },
  quantitySub: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  sectionCard: {
    backgroundColor: Palette.surface,
    marginHorizontal: 16,
    borderRadius: Radii.xl,
    padding: 18,
    gap: 10,
    ...Shadows.card,
  },
  sectionHeading: {
    ...Typography.h3,
    color: Palette.textPrimary,
  },
  description: {
    ...Typography.body,
    color: Palette.textSecondary,
    lineHeight: 22,
  },
  readMoreText: {
    ...Typography.captionMedium,
    color: Palette.primary,
  },
  specsList: {
    marginTop: 2,
  },
  specRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingVertical: 10,
    gap: 12,
  },
  specRowBorder: {
    borderBottomWidth: 1,
    borderBottomColor: Palette.borderSubtle,
  },
  specLabel: {
    ...Typography.body,
    color: Palette.textSecondary,
  },
  specValue: {
    ...Typography.bodyMedium,
    color: Palette.textPrimary,
    textAlign: 'right',
    flexShrink: 1,
  },
  reviewHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  noReviewText: {
    ...Typography.body,
    color: Palette.textSecondary,
    lineHeight: 21,
  },
  reviewsList: {
    gap: 12,
    marginTop: 4,
  },
  reviewItem: {
    backgroundColor: Palette.background,
    borderRadius: Radii.lg,
    padding: 14,
    gap: 8,
  },
  reviewTop: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  reviewerBadge: {
    width: 36,
    height: 36,
    borderRadius: Radii.pill,
    backgroundColor: Palette.secondaryLight,
    alignItems: 'center',
    justifyContent: 'center',
  },
  reviewerInitials: {
    ...Typography.captionMedium,
    color: Palette.primaryDark,
    fontWeight: '700',
  },
  reviewerNameRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  reviewerName: {
    ...Typography.title,
    fontSize: 13.5,
    color: Palette.textPrimary,
  },
  verifiedTag: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 3,
    backgroundColor: Palette.successLight,
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: Radii.pill,
  },
  verifiedText: {
    fontSize: 10,
    fontWeight: '600',
    color: Palette.success,
  },
  reviewDate: {
    ...Typography.small,
    color: Palette.textSecondary,
  },
  reviewComment: {
    ...Typography.body,
    fontSize: 13.5,
    color: Palette.textPrimary,
    lineHeight: 20,
  },
  bottomBar: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    paddingHorizontal: 16,
    paddingTop: 12,
    backgroundColor: Palette.surface,
    borderTopWidth: 1,
    borderTopColor: Palette.borderSubtle,
    ...Shadows.floating,
  },
  wishlistSquare: {
    width: 52,
    height: 52,
    borderRadius: Radii.lg,
    borderWidth: 1.2,
    borderColor: Palette.border,
    backgroundColor: Palette.background,
    alignItems: 'center',
    justifyContent: 'center',
  },
  wishlistSquareActive: {
    borderColor: Palette.errorLight,
    backgroundColor: Palette.errorLight,
  },
});
