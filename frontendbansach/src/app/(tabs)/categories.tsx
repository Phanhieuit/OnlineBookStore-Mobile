import React from 'react';
import { FlatList, Pressable, StyleSheet, Text, View } from 'react-native';
import { router } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ArrowRight } from 'lucide-react-native';

import { CategoryItem } from '@/components/books/CategoryItem';
import { ErrorState } from '@/components/common/ErrorState';
import { LoadingState } from '@/components/common/LoadingState';
import { SearchBar } from '@/components/common/SearchBar';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useCategoriesQuery } from '@/hooks/useBooks';

export default function CategoriesScreen() {
  const { data: categories = [], isLoading, isError, refetch } = useCategoriesQuery();

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      <View style={styles.header}>
        <Text style={styles.title}>Danh mục sách</Text>
        <Text style={styles.subtitle}>
          Khám phá kho tàng tri thức theo từng lĩnh vực yêu thích
        </Text>
      </View>

      <View style={styles.searchWrap}>
        <SearchBar
          readOnly
          placeholder="Tìm theo tên sách hoặc tác giả..."
          onPress={() => router.push('/search')}
          onFilterPress={() => router.push('/books')}
        />
      </View>

      {isLoading && categories.length === 0 ? (
        <LoadingState message="Đang tải danh mục..." />
      ) : isError ? (
        <ErrorState onRetry={refetch} />
      ) : (
        <FlatList
          data={categories}
          keyExtractor={(item) => item.id}
          numColumns={2}
          showsVerticalScrollIndicator={false}
          columnWrapperStyle={styles.columnWrapper}
          contentContainerStyle={styles.listContent}
          ListHeaderComponent={
            <Pressable
              onPress={() => router.push('/books')}
              style={({ pressed }) => [
                styles.allBooksBanner,
                pressed && { opacity: 0.92 },
              ]}
            >
              <View style={{ flex: 1, gap: 3 }}>
                <Text style={styles.allBooksTitle}>Xem toàn bộ kho sách</Text>
                <Text style={styles.allBooksSub}>
                  Lọc theo giá, tác giả, đánh giá & sắp xếp nhanh
                </Text>
              </View>
              <View style={styles.allBooksArrow}>
                <ArrowRight size={18} color={Palette.primary} />
              </View>
            </Pressable>
          }
          renderItem={({ item }) => (
            <View style={styles.cell}>
              <CategoryItem
                category={item}
                variant="card"
                onPress={() =>
                  router.push({
                    pathname: '/books',
                    params: { category: item.slug },
                  })
                }
              />
            </View>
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
    paddingBottom: 12,
    gap: 4,
  },
  title: {
    ...Typography.h1,
    color: Palette.textPrimary,
  },
  subtitle: {
    ...Typography.body,
    color: Palette.textSecondary,
  },
  searchWrap: {
    paddingHorizontal: 16,
    marginBottom: 14,
  },
  listContent: {
    paddingHorizontal: 16,
    paddingBottom: 28,
    gap: 12,
  },
  columnWrapper: {
    gap: 12,
  },
  cell: {
    flex: 1,
    maxWidth: '50%',
  },
  allBooksBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: Palette.primary,
    borderRadius: Radii.xl,
    padding: 18,
    marginBottom: 4,
    gap: 12,
    ...Shadows.card,
  },
  allBooksTitle: {
    ...Typography.h3,
    color: Palette.white,
  },
  allBooksSub: {
    ...Typography.caption,
    color: 'rgba(255,255,255,0.86)',
  },
  allBooksArrow: {
    width: 38,
    height: 38,
    borderRadius: Radii.pill,
    backgroundColor: Palette.white,
    alignItems: 'center',
    justifyContent: 'center',
  },
});
