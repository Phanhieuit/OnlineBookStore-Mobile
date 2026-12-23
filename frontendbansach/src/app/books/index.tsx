import React, { useMemo, useState } from 'react';
import {
  Modal,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { useLocalSearchParams } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Check, RotateCcw, X } from 'lucide-react-native';

import { BookGrid } from '@/components/books/BookGrid';
import { AppHeader } from '@/components/common/AppHeader';
import { EmptyState } from '@/components/common/EmptyState';
import { ErrorState } from '@/components/common/ErrorState';
import { LoadingState } from '@/components/common/LoadingState';
import { PrimaryButton } from '@/components/common/PrimaryButton';
import { SearchBar } from '@/components/common/SearchBar';
import { SecondaryButton } from '@/components/common/SecondaryButton';
import { showToast } from '@/components/common/ToastBanner';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useBooksQuery, useCategoriesQuery } from '@/hooks/useBooks';
import type { Book, BookSortOption, CategorySlug } from '@/types';

const SORT_OPTIONS: { value: BookSortOption; label: string }[] = [
  { value: 'popular', label: 'Phổ biến' },
  { value: 'bestseller', label: 'Bán chạy' },
  { value: 'newest', label: 'Mới nhất' },
  { value: 'price_asc', label: 'Giá tăng dần' },
  { value: 'price_desc', label: 'Giá giảm dần' },
];

const PRICE_RANGES: {
  id: string;
  label: string;
  min?: number;
  max?: number;
}[] = [
  { id: 'all', label: 'Tất cả mức giá' },
  { id: 'under100', label: 'Dưới 100.000đ', max: 99999 },
  { id: '100to200', label: '100.000đ – 200.000đ', min: 100000, max: 200000 },
  { id: 'over200', label: 'Trên 200.000đ', min: 200001 },
];

const RATING_FILTERS = [
  { value: 0, label: 'Tất cả' },
  { value: 4.5, label: 'Từ 4.5 ★' },
  { value: 4.8, label: 'Từ 4.8 ★' },
  { value: 5, label: '5.0 ★' },
];

export default function BookListingScreen() {
  const params = useLocalSearchParams<{
    category?: CategorySlug;
    sort?: BookSortOption;
    q?: string;
  }>();

  const [query, setQuery] = useState(params.q ?? '');
  const [selectedCategory, setSelectedCategory] = useState<CategorySlug | 'all'>(
    params.category ?? 'all'
  );
  const [sortBy, setSortBy] = useState<BookSortOption>(params.sort ?? 'popular');
  const [priceRangeId, setPriceRangeId] = useState<string>('all');
  const [selectedAuthor, setSelectedAuthor] = useState<string>('all');
  const [minRating, setMinRating] = useState<number>(0);
  const [filterVisible, setFilterVisible] = useState(false);

  const { data: categories = [] } = useCategoriesQuery();
  const { data: catalog = [] } = useBooksQuery();
  const authors = useMemo(() => [...new Set(catalog.map((book) => book.author).filter(Boolean))].sort(), [catalog]);
  const activePriceRange = useMemo(
    () => PRICE_RANGES.find((r) => r.id === priceRangeId) ?? PRICE_RANGES[0],
    [priceRangeId]
  );

  const activeFilterCount =
    (selectedCategory !== 'all' ? 1 : 0) +
    (priceRangeId !== 'all' ? 1 : 0) +
    (selectedAuthor !== 'all' ? 1 : 0) +
    (minRating > 0 ? 1 : 0);

  const {
    data: books = [],
    isLoading,
    isError,
    refetch,
  } = useBooksQuery({
    query,
    category: selectedCategory,
    author: selectedAuthor,
    minPrice: activePriceRange.min,
    maxPrice: activePriceRange.max,
    minRating,
    sortBy,
  });

  const handleResetFilters = () => {
    setQuery('');
    setSelectedCategory('all');
    setPriceRangeId('all');
    setSelectedAuthor('all');
    setMinRating(0);
    setSortBy('popular');
  };

  const handleQuickAdd = (book: Book) => {
    showToast(`Đã thêm "${book.title}" vào giỏ hàng`);
  };

  const activeCategoryName =
    selectedCategory === 'all'
      ? 'Tất cả sách'
      : categories.find((c) => c.slug === selectedCategory)?.name ?? 'Danh sách sách';

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      <AppHeader
        title={activeCategoryName}
        subtitle={`${books.length} đầu sách phù hợp`}
      />

      <View style={styles.topControls}>
        <SearchBar
          value={query}
          onChangeText={setQuery}
          placeholder="Lọc theo tên sách, tác giả..."
          onFilterPress={() => setFilterVisible(true)}
          activeFilterCount={activeFilterCount}
        />

        {/* Category Pills */}
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={styles.chipsRow}
        >
          <Pressable
            onPress={() => setSelectedCategory('all')}
            style={[
              styles.chip,
              selectedCategory === 'all' && styles.chipActive,
            ]}
          >
            <Text
              style={[
                styles.chipText,
                selectedCategory === 'all' && styles.chipTextActive,
              ]}
            >
              Tất cả
            </Text>
          </Pressable>

          {categories.map((cat) => {
            const active = selectedCategory === cat.slug;
            return (
              <Pressable
                key={cat.id}
                onPress={() => setSelectedCategory(cat.slug)}
                style={[styles.chip, active && styles.chipActive]}
              >
                <Text style={[styles.chipText, active && styles.chipTextActive]}>
                  {cat.name}
                </Text>
              </Pressable>
            );
          })}
        </ScrollView>

        {/* Sort Pills */}
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={styles.sortRow}
        >
          {SORT_OPTIONS.map((opt) => {
            const active = sortBy === opt.value;
            return (
              <Pressable
                key={opt.value}
                onPress={() => setSortBy(opt.value)}
                style={[styles.sortChip, active && styles.sortChipActive]}
              >
                <Text
                  style={[styles.sortText, active && styles.sortTextActive]}
                >
                  {opt.label}
                </Text>
              </Pressable>
            );
          })}
        </ScrollView>
      </View>

      {isLoading && books.length === 0 ? (
        <LoadingState message="Đang tìm sách phù hợp..." />
      ) : isError ? (
        <ErrorState onRetry={refetch} />
      ) : (
        <BookGrid
          books={books}
          onQuickAdd={handleQuickAdd}
          ListEmptyComponent={
            <EmptyState
              title="Không tìm thấy cuốn sách nào"
              description="Hãy thử thay đổi từ khóa tìm kiếm hoặc đặt lại bộ lọc để xem thêm nhiều đầu sách hay."
              actionLabel="Đặt lại bộ lọc"
              onAction={handleResetFilters}
            />
          }
        />
      )}

      {/* Filter Modal */}
      <Modal
        visible={filterVisible}
        animationType="slide"
        transparent
        onRequestClose={() => setFilterVisible(false)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.modalSheet}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Bộ lọc nâng cao</Text>
              <Pressable
                onPress={() => setFilterVisible(false)}
                hitSlop={10}
                style={styles.closeBtn}
              >
                <X size={20} color={Palette.textPrimary} />
              </Pressable>
            </View>

            <ScrollView
              showsVerticalScrollIndicator={false}
              contentContainerStyle={styles.modalBody}
            >
              {/* Price Filter */}
              <View style={styles.filterGroup}>
                <Text style={styles.filterGroupTitle}>Khoảng giá</Text>
                <View style={styles.wrapChips}>
                  {PRICE_RANGES.map((range) => {
                    const active = priceRangeId === range.id;
                    return (
                      <Pressable
                        key={range.id}
                        onPress={() => setPriceRangeId(range.id)}
                        style={[styles.modalChip, active && styles.modalChipActive]}
                      >
                        <Text
                          style={[
                            styles.modalChipText,
                            active && styles.modalChipTextActive,
                          ]}
                        >
                          {range.label}
                        </Text>
                      </Pressable>
                    );
                  })}
                </View>
              </View>

              {/* Rating Filter */}
              <View style={styles.filterGroup}>
                <Text style={styles.filterGroupTitle}>Đánh giá tối thiểu</Text>
                <View style={styles.wrapChips}>
                  {RATING_FILTERS.map((rf) => {
                    const active = minRating === rf.value;
                    return (
                      <Pressable
                        key={String(rf.value)}
                        onPress={() => setMinRating(rf.value)}
                        style={[styles.modalChip, active && styles.modalChipActive]}
                      >
                        <Text
                          style={[
                            styles.modalChipText,
                            active && styles.modalChipTextActive,
                          ]}
                        >
                          {rf.label}
                        </Text>
                      </Pressable>
                    );
                  })}
                </View>
              </View>

              {/* Author Filter */}
              <View style={styles.filterGroup}>
                <Text style={styles.filterGroupTitle}>Tác giả</Text>
                <View style={styles.wrapChips}>
                  <Pressable
                    onPress={() => setSelectedAuthor('all')}
                    style={[
                      styles.modalChip,
                      selectedAuthor === 'all' && styles.modalChipActive,
                    ]}
                  >
                    <Text
                      style={[
                        styles.modalChipText,
                        selectedAuthor === 'all' && styles.modalChipTextActive,
                      ]}
                    >
                      Tất cả tác giả
                    </Text>
                  </Pressable>
                  {authors.map((author) => {
                    const active = selectedAuthor === author;
                    return (
                      <Pressable
                        key={author}
                        onPress={() => setSelectedAuthor(author)}
                        style={[styles.modalChip, active && styles.modalChipActive]}
                      >
                        <Text
                          style={[
                            styles.modalChipText,
                            active && styles.modalChipTextActive,
                          ]}
                        >
                          {author}
                        </Text>
                      </Pressable>
                    );
                  })}
                </View>
              </View>
            </ScrollView>

            <View style={styles.modalFooter}>
              <SecondaryButton
                title="Đặt lại"
                variant="soft"
                onPress={handleResetFilters}
                icon={<RotateCcw size={16} color={Palette.primary} />}
                style={{ flex: 1 }}
              />
              <PrimaryButton
                title={`Xem ${books.length} sách`}
                onPress={() => setFilterVisible(false)}
                icon={<Check size={17} color={Palette.white} />}
                style={{ flex: 1.5 }}
              />
            </View>
          </View>
        </View>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
    backgroundColor: Palette.background,
  },
  topControls: {
    paddingHorizontal: 16,
    gap: 10,
    marginBottom: 12,
  },
  chipsRow: {
    gap: 8,
    paddingVertical: 2,
  },
  chip: {
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: Radii.pill,
    backgroundColor: Palette.surface,
    ...Shadows.soft,
  },
  chipActive: {
    backgroundColor: Palette.primary,
  },
  chipText: {
    ...Typography.captionMedium,
    color: Palette.textPrimary,
  },
  chipTextActive: {
    color: Palette.white,
  },
  sortRow: {
    gap: 8,
  },
  sortChip: {
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: Radii.md,
    backgroundColor: Palette.surfaceMuted,
  },
  sortChipActive: {
    backgroundColor: Palette.textPrimary,
  },
  sortText: {
    ...Typography.caption,
    fontWeight: '600',
    color: Palette.textSecondary,
  },
  sortTextActive: {
    color: Palette.white,
  },
  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(26,26,26,0.42)',
    justifyContent: 'flex-end',
  },
  modalSheet: {
    backgroundColor: Palette.background,
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    maxHeight: '82%',
    paddingTop: 18,
    paddingBottom: 24,
  },
  modalHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 20,
    paddingBottom: 14,
    borderBottomWidth: 1,
    borderBottomColor: Palette.border,
  },
  modalTitle: {
    ...Typography.h2,
    color: Palette.textPrimary,
  },
  closeBtn: {
    width: 36,
    height: 36,
    borderRadius: Radii.pill,
    backgroundColor: Palette.surface,
    alignItems: 'center',
    justifyContent: 'center',
  },
  modalBody: {
    paddingHorizontal: 20,
    paddingVertical: 18,
    gap: 22,
  },
  filterGroup: {
    gap: 10,
  },
  filterGroupTitle: {
    ...Typography.title,
    color: Palette.textPrimary,
  },
  wrapChips: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
  },
  modalChip: {
    paddingHorizontal: 13,
    paddingVertical: 8,
    borderRadius: Radii.md,
    backgroundColor: Palette.surface,
    borderWidth: 1,
    borderColor: Palette.border,
  },
  modalChipActive: {
    backgroundColor: Palette.primaryLight,
    borderColor: Palette.primary,
  },
  modalChipText: {
    ...Typography.captionMedium,
    color: Palette.textPrimary,
  },
  modalChipTextActive: {
    color: Palette.primary,
  },
  modalFooter: {
    flexDirection: 'row',
    gap: 12,
    paddingHorizontal: 20,
    paddingTop: 12,
    borderTopWidth: 1,
    borderTopColor: Palette.border,
  },
});
