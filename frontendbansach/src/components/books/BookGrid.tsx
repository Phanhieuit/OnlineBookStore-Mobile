import React from 'react';
import { FlatList, StyleSheet, View, type StyleProp, type ViewStyle } from 'react-native';

import type { Book } from '@/types';
import { BookCard } from './BookCard';

interface BookGridProps {
  books: Book[];
  ListHeaderComponent?: React.ReactElement | null;
  ListEmptyComponent?: React.ReactElement | null;
  contentContainerStyle?: StyleProp<ViewStyle>;
  onQuickAdd?: (book: Book) => void;
  scrollEnabled?: boolean;
}

export function BookGrid({
  books,
  ListHeaderComponent,
  ListEmptyComponent,
  contentContainerStyle,
  onQuickAdd,
  scrollEnabled = true,
}: BookGridProps) {
  return (
    <FlatList
      data={books}
      keyExtractor={(item) => item.id}
      numColumns={2}
      scrollEnabled={scrollEnabled}
      showsVerticalScrollIndicator={false}
      ListHeaderComponent={ListHeaderComponent ?? undefined}
      ListEmptyComponent={ListEmptyComponent ?? undefined}
      columnWrapperStyle={styles.columnWrapper}
      contentContainerStyle={[styles.contentContainer, contentContainerStyle]}
      renderItem={({ item }) => (
        <View style={styles.cell}>
          <BookCard book={item} variant="grid" onQuickAdd={onQuickAdd} />
        </View>
      )}
    />
  );
}

const styles = StyleSheet.create({
  contentContainer: {
    paddingHorizontal: 16,
    paddingBottom: 28,
    gap: 14,
  },
  columnWrapper: {
    gap: 12,
  },
  cell: {
    flex: 1,
    maxWidth: '50%',
  },
});
