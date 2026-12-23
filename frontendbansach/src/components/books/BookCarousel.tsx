import React from 'react';
import { FlatList, Pressable, StyleSheet, Text, View } from 'react-native';
import { ChevronRight } from 'lucide-react-native';

import { Palette, Typography } from '@/constants/theme';
import type { Book } from '@/types';
import { BookCard } from './BookCard';

interface BookCarouselProps {
  title: string;
  subtitle?: string;
  books: Book[];
  onSeeAll?: () => void;
  showNewBadge?: boolean;
  onQuickAdd?: (book: Book) => void;
}

export function BookCarousel({
  title,
  subtitle,
  books,
  onSeeAll,
  showNewBadge = false,
  onQuickAdd,
}: BookCarouselProps) {
  if (books.length === 0) return null;

  return (
    <View style={styles.section}>
      <View style={styles.headerRow}>
        <View style={styles.headerText}>
          <Text style={styles.title}>{title}</Text>
          {subtitle ? <Text style={styles.subtitle}>{subtitle}</Text> : null}
        </View>

        {onSeeAll ? (
          <Pressable
            onPress={onSeeAll}
            hitSlop={8}
            style={({ pressed }) => [styles.seeAllBtn, pressed && { opacity: 0.7 }]}
          >
            <Text style={styles.seeAllText}>Xem tất cả</Text>
            <ChevronRight size={15} color={Palette.primary} />
          </Pressable>
        ) : null}
      </View>

      <FlatList
        data={books}
        keyExtractor={(item) => item.id}
        horizontal
        showsHorizontalScrollIndicator={false}
        contentContainerStyle={styles.listContent}
        renderItem={({ item }) => (
          <BookCard
            book={item}
            variant="carousel"
            showNewBadge={showNewBadge}
            onQuickAdd={onQuickAdd}
          />
        )}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  section: {
    gap: 12,
  },
  headerRow: {
    flexDirection: 'row',
    alignItems: 'flex-end',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
  },
  headerText: {
    flex: 1,
    gap: 2,
  },
  title: {
    ...Typography.h2,
    fontSize: 19,
    color: Palette.textPrimary,
  },
  subtitle: {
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
  listContent: {
    paddingHorizontal: 16,
    gap: 12,
    paddingBottom: 6,
  },
});
