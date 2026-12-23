import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import {
  BookOpen,
  Brain,
  Cpu,
  Feather,
  GraduationCap,
  Sparkles,
  Sun,
  TrendingUp,
} from 'lucide-react-native';

import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import type { Category } from '@/types';
import { getCategoryCover } from '@/constants/bookCovers';
import { BookImage } from './BookImage';

interface CategoryItemProps {
  category: Category;
  onPress: () => void;
  variant?: 'pill' | 'card';
  selected?: boolean;
}

function renderCategoryIcon(iconName: string, color: string, size = 20) {
  switch (iconName) {
    case 'Feather':
      return <Feather size={size} color={color} />;
    case 'TrendingUp':
      return <TrendingUp size={size} color={color} />;
    case 'Brain':
      return <Brain size={size} color={color} />;
    case 'Sparkles':
      return <Sparkles size={size} color={color} />;
    case 'Sun':
      return <Sun size={size} color={color} />;
    case 'Cpu':
      return <Cpu size={size} color={color} />;
    case 'GraduationCap':
      return <GraduationCap size={size} color={color} />;
    case 'BookOpen':
    default:
      return <BookOpen size={size} color={color} />;
  }
}

export function CategoryItem({
  category,
  onPress,
  variant = 'pill',
  selected = false,
}: CategoryItemProps) {
  if (variant === 'card') {
    return (
      <Pressable
        onPress={onPress}
        style={({ pressed }) => [
          styles.card,
          pressed && styles.pressed,
        ]}
      >
        <View style={[styles.categoryArtwork, { backgroundColor: category.tintColor }]}>
          <BookImage source={category.coverImage ?? getCategoryCover(category.slug)}
            title={category.name} style={styles.categoryCover} contentFit="contain" />
          <View style={[styles.artworkIcon, { backgroundColor: category.tintColor }]}>
            {renderCategoryIcon(category.iconName, category.accentColor, 18)}
          </View>
        </View>
        <View style={styles.cardBody}>
          <Text numberOfLines={1} style={styles.cardTitle}>
            {category.name}
          </Text>
          <Text numberOfLines={2} style={styles.cardDesc}>
            {category.description}
          </Text>
          {typeof category.bookCount === 'number' ? (
            <Text style={styles.cardCount}>{category.bookCount} đầu sách</Text>
          ) : null}
        </View>
      </Pressable>
    );
  }

  return (
    <Pressable
      onPress={onPress}
      style={({ pressed }) => [
        styles.pill,
        selected && styles.pillSelected,
        pressed && styles.pressed,
      ]}
    >
      <View
        style={[
          styles.pillIconWrap,
          { backgroundColor: selected ? 'rgba(255,255,255,0.22)' : category.tintColor },
        ]}
      >
        {renderCategoryIcon(
          category.iconName,
          selected ? Palette.white : category.accentColor,
          17
        )}
      </View>
      <Text
        numberOfLines={1}
        style={[styles.pillText, selected && styles.pillTextSelected]}
      >
        {category.name}
      </Text>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  categoryArtwork: {
    width: '100%',
    height: 132,
    borderRadius: Radii.lg,
    overflow: 'hidden',
    alignItems: 'center',
    justifyContent: 'center',
  },
  categoryCover: {
    width: '66%',
    height: '90%',
    transform: [{ rotate: '-5deg' }],
  },
  artworkIcon: {
    position: 'absolute', right: 8, bottom: 8, width: 32, height: 32,
    borderRadius: Radii.md, alignItems: 'center', justifyContent: 'center',
  },
  pill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: Palette.surface,
    borderRadius: Radii.pill,
    paddingVertical: 8,
    paddingLeft: 8,
    paddingRight: 14,
    gap: 8,
    ...Shadows.soft,
  },
  pillSelected: {
    backgroundColor: Palette.primary,
  },
  pillIconWrap: {
    width: 32,
    height: 32,
    borderRadius: Radii.pill,
    alignItems: 'center',
    justifyContent: 'center',
  },
  pillText: {
    ...Typography.captionMedium,
    fontSize: 13,
    color: Palette.textPrimary,
  },
  pillTextSelected: {
    color: Palette.white,
  },
  card: {
    flex: 1,
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    padding: 16,
    gap: 12,
    ...Shadows.card,
  },
  cardIconWrap: {
    width: 48,
    height: 48,
    borderRadius: Radii.lg,
    alignItems: 'center',
    justifyContent: 'center',
  },
  cardBody: {
    gap: 4,
  },
  cardTitle: {
    ...Typography.h3,
    fontSize: 16,
    color: Palette.textPrimary,
  },
  cardDesc: {
    ...Typography.caption,
    color: Palette.textSecondary,
    lineHeight: 17,
  },
  cardCount: {
    ...Typography.small,
    color: Palette.primary,
    fontWeight: '600',
    marginTop: 4,
  },
  pressed: {
    opacity: 0.9,
    transform: [{ scale: 0.98 }],
  },
});
