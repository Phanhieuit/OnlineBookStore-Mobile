import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { BookImage } from '@/components/books/BookImage';
import { router } from 'expo-router';
import { Check, Trash2 } from 'lucide-react-native';

import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import type { CartItem } from '@/types';
import { formatCurrency } from '@/utils/format';
import { QuantitySelector } from '@/components/common/QuantitySelector';

interface CartItemCardProps {
  item: CartItem;
  onToggleSelect: () => void;
  onUpdateQuantity: (qty: number) => void;
  onRemove: () => void;
}

export const CartItemCard = React.memo(function CartItemCard({
  item,
  onToggleSelect,
  onUpdateQuantity,
  onRemove,
}: CartItemCardProps) {
  const { book, quantity, selected } = item;
  const coverSource = book.coverImage;

  return (
    <View style={styles.card}>
      <Pressable
        onPress={onToggleSelect}
        hitSlop={10}
        accessibilityRole="checkbox"
        accessibilityState={{ checked: selected }}
        style={[styles.checkbox, selected && styles.checkboxSelected]}
      >
        {selected ? <Check size={14} color={Palette.white} strokeWidth={3} /> : null}
      </Pressable>

      <Pressable
        onPress={() => router.push({ pathname: '/books/[id]', params: { id: book.id } })}
        style={styles.coverWrap}
      >
        <BookImage source={coverSource} title={book.title} style={styles.cover} contentFit="cover" />
      </Pressable>

      <View style={styles.info}>
        <View style={styles.topRow}>
          <Pressable
            style={styles.titleWrap}
            onPress={() => router.push({ pathname: '/books/[id]', params: { id: book.id } })}
          >
            <Text numberOfLines={2} style={styles.title}>
              {book.title}
            </Text>
            <Text numberOfLines={1} style={styles.author}>
              {book.author}
            </Text>
            {book.stock < quantity ? <Text style={{ color: Palette.error }}>{book.stock === 0 ? 'Hết hàng' : `Chỉ còn ${book.stock} cuốn`}</Text> : null}
          </Pressable>

          <Pressable
            onPress={onRemove}
            hitSlop={10}
            accessibilityLabel="Xóa sản phẩm"
            style={styles.trashBtn}
          >
            <Trash2 size={17} color={Palette.textSecondary} />
          </Pressable>
        </View>

        <View style={styles.bottomRow}>
          <View>
            <Text style={styles.price}>{formatCurrency(book.price)}</Text>
            {book.originalPrice > book.price ? (
              <Text style={styles.originalPrice}>{formatCurrency(book.originalPrice)}</Text>
            ) : null}
          </View>

          <QuantitySelector
            value={quantity}
            min={1}
            max={book.stock}
            onChange={onUpdateQuantity}
            size="sm"
          />
        </View>
      </View>
    </View>
  );
});

const styles = StyleSheet.create({
  card: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    padding: 12,
    gap: 10,
    ...Shadows.card,
  },
  checkbox: {
    width: 22,
    height: 22,
    borderRadius: 7,
    borderWidth: 1.5,
    borderColor: Palette.border,
    backgroundColor: Palette.background,
    alignItems: 'center',
    justifyContent: 'center',
  },
  checkboxSelected: {
    backgroundColor: Palette.primary,
    borderColor: Palette.primary,
  },
  coverWrap: {
    width: 68,
    aspectRatio: 0.68,
    borderRadius: Radii.md,
    overflow: 'hidden',
    backgroundColor: Palette.surfaceMuted,
  },
  cover: {
    width: '100%',
    height: '100%',
  },
  info: {
    flex: 1,
    gap: 10,
  },
  topRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    justifyContent: 'space-between',
    gap: 8,
  },
  titleWrap: {
    flex: 1,
    gap: 2,
  },
  title: {
    ...Typography.title,
    fontSize: 14,
    color: Palette.textPrimary,
  },
  author: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  trashBtn: {
    padding: 4,
  },
  bottomRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
  },
  price: {
    ...Typography.title,
    fontSize: 15,
    color: Palette.primary,
    fontWeight: '700',
  },
  originalPrice: {
    ...Typography.small,
    color: Palette.textSecondary,
    textDecorationLine: 'line-through',
  },
});
