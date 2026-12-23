import React, { useMemo, useState } from 'react';
import {
  FlatList,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { router } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Clock, Flame, Search, Trash2, X } from 'lucide-react-native';

import { BookCard } from '@/components/books/BookCard';
import { AppHeader } from '@/components/common/AppHeader';
import { EmptyState } from '@/components/common/EmptyState';
import { LoadingState } from '@/components/common/LoadingState';
import { SearchBar } from '@/components/common/SearchBar';
import { showToast } from '@/components/common/ToastBanner';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useBooksQuery } from '@/hooks/useBooks';
import { useAppStore } from '@/store/appStore';

const POPULAR_KEYWORDS = [
  'Atomic Habits',
  'Cha Giàu Cha Nghèo',
  'Nhà Giả Kim',
  'Đắc Nhân Tâm',
  'Tâm lý học',
  'Paulo Coelho',
  'Clean Code',
  'Cây Cam Ngọt Của Tôi',
];

export default function SearchScreen() {
  const [query, setQuery] = useState('');
  const searchHistory = useAppStore((s) => s.searchHistory);
  const addSearchHistory = useAppStore((s) => s.addSearchHistory);
  const removeSearchHistoryItem = useAppStore((s) => s.removeSearchHistoryItem);
  const clearSearchHistory = useAppStore((s) => s.clearSearchHistory);

  const trimmedQuery = query.trim();
  const { data: results = [], isLoading } = useBooksQuery({
    query: trimmedQuery,
  });

  const liveSuggestions = useMemo(() => {
    if (!trimmedQuery) return [];
    return results.slice(0, 4);
  }, [results, trimmedQuery]);

  const handleSelectTerm = (term: string) => {
    setQuery(term);
    addSearchHistory(term);
  };

  const handleSubmit = () => {
    if (trimmedQuery) {
      addSearchHistory(trimmedQuery);
    }
  };

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      <AppHeader title="Tìm kiếm sách" />

      <View style={styles.searchBarWrap}>
        <SearchBar
          value={query}
          onChangeText={setQuery}
          onSubmitEditing={handleSubmit}
          autoFocus
          showFilter
          onFilterPress={() =>
            router.push({ pathname: '/books', params: { q: trimmedQuery } })
          }
          placeholder="Nhập tên sách, tác giả, NXB..."
        />
      </View>

      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        {!trimmedQuery ? (
          <ScrollView
            showsVerticalScrollIndicator={false}
            keyboardShouldPersistTaps="handled"
            contentContainerStyle={styles.discoveryContent}
          >
            {/* Search History */}
            {searchHistory.length > 0 ? (
              <View style={styles.section}>
                <View style={styles.sectionHeader}>
                  <View style={styles.sectionTitleRow}>
                    <Clock size={16} color={Palette.textSecondary} />
                    <Text style={styles.sectionTitle}>Lịch sử tìm kiếm</Text>
                  </View>
                  <Pressable onPress={clearSearchHistory} hitSlop={8}>
                    <View style={styles.clearAllRow}>
                      <Trash2 size={14} color={Palette.textSecondary} />
                      <Text style={styles.clearAllText}>Xóa tất cả</Text>
                    </View>
                  </Pressable>
                </View>

                <View style={styles.chipsWrap}>
                  {searchHistory.map((term) => (
                    <View key={term} style={styles.historyChip}>
                      <Pressable
                        onPress={() => handleSelectTerm(term)}
                        style={{ paddingVertical: 6, paddingLeft: 12 }}
                      >
                        <Text style={styles.chipText}>{term}</Text>
                      </Pressable>
                      <Pressable
                        onPress={() => removeSearchHistoryItem(term)}
                        hitSlop={6}
                        style={{ paddingHorizontal: 8, paddingVertical: 6 }}
                      >
                        <X size={13} color={Palette.textSecondary} />
                      </Pressable>
                    </View>
                  ))}
                </View>
              </View>
            ) : null}

            {/* Popular Keywords */}
            <View style={styles.section}>
              <View style={styles.sectionTitleRow}>
                <Flame size={17} color={Palette.primary} />
                <Text style={styles.sectionTitle}>Từ khóa phổ biến</Text>
              </View>

              <View style={styles.chipsWrap}>
                {POPULAR_KEYWORDS.map((kw) => (
                  <Pressable
                    key={kw}
                    onPress={() => handleSelectTerm(kw)}
                    style={({ pressed }) => [
                      styles.popularChip,
                      pressed && { opacity: 0.8 },
                    ]}
                  >
                    <Text style={styles.popularChipText}>{kw}</Text>
                  </Pressable>
                ))}
              </View>
            </View>
          </ScrollView>
        ) : isLoading ? (
          <LoadingState message="Đang tìm kiếm sách..." />
        ) : (
          <FlatList
            data={results}
            keyExtractor={(item) => item.id}
            keyboardShouldPersistTaps="handled"
            showsVerticalScrollIndicator={false}
            contentContainerStyle={styles.resultsContent}
            ListHeaderComponent={
              results.length > 0 ? (
                <View style={styles.suggestionsWrap}>
                  <Text style={styles.resultCountText}>
                    Tìm thấy {results.length} kết quả cho “{trimmedQuery}”
                  </Text>
                  <View style={styles.quickSuggestBox}>
                    {liveSuggestions.map((s) => (
                      <Pressable
                        key={`sug-${s.id}`}
                        onPress={() => {
                          addSearchHistory(s.title);
                          router.push({
                            pathname: '/books/[id]',
                            params: { id: s.id },
                          });
                        }}
                        style={styles.suggestionRow}
                      >
                        <Search size={14} color={Palette.textSecondary} />
                        <Text numberOfLines={1} style={styles.suggestionTitle}>
                          {s.title}
                        </Text>
                        <Text numberOfLines={1} style={styles.suggestionAuthor}>
                          {s.author}
                        </Text>
                      </Pressable>
                    ))}
                  </View>
                </View>
              ) : undefined
            }
            ListEmptyComponent={
              <EmptyState
                title="Không tìm thấy kết quả"
                description={`Không có cuốn sách hoặc tác giả nào khớp với "${trimmedQuery}".`}
                actionLabel="Xem tất cả sách"
                onAction={() => router.push('/books')}
              />
            }
            renderItem={({ item }) => (
              <BookCard
                book={item}
                variant="horizontal"
                onQuickAdd={(b) =>
                  showToast(`Đã thêm "${b.title}" vào giỏ hàng`)
                }
              />
            )}
          />
        )}
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
    backgroundColor: Palette.background,
  },
  searchBarWrap: {
    paddingHorizontal: 16,
    marginBottom: 14,
  },
  discoveryContent: {
    paddingHorizontal: 16,
    paddingBottom: 32,
    gap: 24,
  },
  section: {
    gap: 12,
  },
  sectionHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  sectionTitleRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 7,
  },
  sectionTitle: {
    ...Typography.h3,
    fontSize: 16,
    color: Palette.textPrimary,
  },
  clearAllRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  clearAllText: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  chipsWrap: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
  },
  historyChip: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: Palette.surface,
    borderRadius: Radii.pill,
    ...Shadows.soft,
  },
  chipText: {
    ...Typography.captionMedium,
    color: Palette.textPrimary,
  },
  popularChip: {
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: Radii.pill,
    backgroundColor: Palette.primaryLight,
  },
  popularChipText: {
    ...Typography.captionMedium,
    color: Palette.primaryDark,
  },
  resultsContent: {
    paddingHorizontal: 16,
    paddingBottom: 28,
    gap: 12,
  },
  suggestionsWrap: {
    gap: 10,
    marginBottom: 4,
  },
  resultCountText: {
    ...Typography.captionMedium,
    color: Palette.textSecondary,
  },
  quickSuggestBox: {
    backgroundColor: Palette.surface,
    borderRadius: Radii.lg,
    paddingVertical: 4,
    paddingHorizontal: 12,
    ...Shadows.soft,
  },
  suggestionRow: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 10,
    gap: 8,
    borderBottomWidth: 1,
    borderBottomColor: Palette.borderSubtle,
  },
  suggestionTitle: {
    flex: 1,
    ...Typography.bodyMedium,
    fontSize: 13,
    color: Palette.textPrimary,
  },
  suggestionAuthor: {
    ...Typography.caption,
    color: Palette.textSecondary,
    maxWidth: 120,
  },
});
