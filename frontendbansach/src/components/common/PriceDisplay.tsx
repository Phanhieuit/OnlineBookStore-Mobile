import React from 'react';
import { StyleSheet, Text, View, type StyleProp, type ViewStyle } from 'react-native';

import { Palette, Typography } from '@/constants/theme';
import { calculateDiscountPercent, formatCurrency } from '@/utils/format';
import { DiscountBadge } from './DiscountBadge';

interface PriceDisplayProps {
  price: number;
  originalPrice?: number;
  size?: 'sm' | 'md' | 'lg';
  showBadge?: boolean;
  style?: StyleProp<ViewStyle>;
}

export function PriceDisplay({
  price,
  originalPrice,
  size = 'md',
  showBadge = false,
  style,
}: PriceDisplayProps) {
  const hasDiscount = Boolean(originalPrice && originalPrice > price);
  const discountPercent = hasDiscount
    ? calculateDiscountPercent(price, originalPrice!)
    : 0;

  return (
    <View style={[styles.container, style]}>
      <View style={styles.row}>
        <Text
          style={[
            styles.price,
            size === 'sm' && styles.priceSm,
            size === 'lg' && styles.priceLg,
          ]}
        >
          {formatCurrency(price)}
        </Text>
        {showBadge && discountPercent > 0 ? (
          <DiscountBadge percent={discountPercent} variant="soft" />
        ) : null}
      </View>
      {hasDiscount ? (
        <Text
          style={[
            styles.originalPrice,
            size === 'lg' && styles.originalPriceLg,
          ]}
        >
          {formatCurrency(originalPrice!)}
        </Text>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    gap: 2,
  },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    flexWrap: 'wrap',
  },
  price: {
    ...Typography.title,
    color: Palette.primary,
    fontWeight: '700',
  },
  priceSm: {
    fontSize: 14,
  },
  priceLg: {
    fontSize: 22,
    lineHeight: 28,
  },
  originalPrice: {
    ...Typography.caption,
    color: Palette.textSecondary,
    textDecorationLine: 'line-through',
  },
  originalPriceLg: {
    fontSize: 14,
  },
});
