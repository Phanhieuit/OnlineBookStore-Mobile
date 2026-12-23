import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { Star } from 'lucide-react-native';

import { Palette, Typography } from '@/constants/theme';

interface RatingStarsProps {
  rating: number;
  reviewCount?: number;
  size?: number;
  compact?: boolean;
}

export function RatingStars({
  rating,
  reviewCount,
  size = 13,
  compact = false,
}: RatingStarsProps) {
  if (compact) {
    return (
      <View style={styles.row}>
        <Star size={size} color={Palette.star} fill={Palette.star} />
        <Text style={styles.ratingText}>{rating.toFixed(1)}</Text>
        {typeof reviewCount === 'number' ? (
          <Text style={styles.countText}>({reviewCount})</Text>
        ) : null}
      </View>
    );
  }

  return (
    <View style={styles.row}>
      <View style={styles.starsRow}>
        {[1, 2, 3, 4, 5].map((index) => {
          const filled = rating >= index - 0.3;
          return (
            <Star
              key={index}
              size={size}
              color={filled ? Palette.star : Palette.border}
              fill={filled ? Palette.star : 'transparent'}
            />
          );
        })}
      </View>
      <Text style={styles.ratingText}>{rating.toFixed(1)}</Text>
      {typeof reviewCount === 'number' ? (
        <Text style={styles.countText}>({reviewCount} đánh giá)</Text>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  starsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 2,
  },
  ratingText: {
    ...Typography.captionMedium,
    color: Palette.textPrimary,
  },
  countText: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
});
