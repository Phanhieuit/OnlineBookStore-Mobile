import React from 'react';
import {
  Pressable,
  StyleSheet,
  Text,
  TextInput,
  View,
  type StyleProp,
  type ViewStyle,
} from 'react-native';
import { Search, SlidersHorizontal, X } from 'lucide-react-native';

import { Palette, Radii, Shadows, Typography } from '@/constants/theme';

interface SearchBarProps {
  value?: string;
  onChangeText?: (text: string) => void;
  onSubmitEditing?: () => void;
  onPress?: () => void;
  onFilterPress?: () => void;
  placeholder?: string;
  readOnly?: boolean;
  autoFocus?: boolean;
  showFilter?: boolean;
  activeFilterCount?: number;
  style?: StyleProp<ViewStyle>;
}

export function SearchBar({
  value = '',
  onChangeText,
  onSubmitEditing,
  onPress,
  onFilterPress,
  placeholder = 'Tìm sách, tác giả, danh mục...',
  readOnly = false,
  autoFocus = false,
  showFilter = true,
  activeFilterCount = 0,
  style,
}: SearchBarProps) {
  const content = (
    <View style={[styles.container, style]}>
      <Search size={19} color={Palette.textSecondary} />

      {readOnly ? (
        <Text numberOfLines={1} style={styles.placeholderText}>
          {placeholder}
        </Text>
      ) : (
        <TextInput
          value={value}
          onChangeText={onChangeText}
          onSubmitEditing={onSubmitEditing}
          placeholder={placeholder}
          placeholderTextColor={Palette.textMuted}
          autoFocus={autoFocus}
          returnKeyType="search"
          style={styles.input}
        />
      )}

      {!readOnly && value.length > 0 ? (
        <Pressable
          onPress={() => onChangeText?.('')}
          hitSlop={8}
          style={styles.clearBtn}
          accessibilityLabel="Xóa từ khóa"
        >
          <X size={16} color={Palette.textSecondary} />
        </Pressable>
      ) : null}

      {showFilter ? (
        <Pressable
          onPress={onFilterPress ?? onPress}
          hitSlop={6}
          accessibilityLabel="Bộ lọc sách"
          style={({ pressed }) => [
            styles.filterBtn,
            activeFilterCount > 0 && styles.filterBtnActive,
            pressed && styles.filterBtnPressed,
          ]}
        >
          <SlidersHorizontal
            size={17}
            color={activeFilterCount > 0 ? Palette.white : Palette.primary}
          />
          {activeFilterCount > 0 ? (
            <View style={styles.filterBadge}>
              <Text style={styles.filterBadgeText}>{activeFilterCount}</Text>
            </View>
          ) : null}
        </Pressable>
      ) : null}
    </View>
  );

  if (readOnly && onPress) {
    return (
      <Pressable
        onPress={onPress}
        style={({ pressed }) => pressed && { opacity: 0.92 }}
        accessibilityRole="search"
      >
        {content}
      </Pressable>
    );
  }

  return content;
}

const styles = StyleSheet.create({
  container: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    paddingLeft: 16,
    paddingRight: 8,
    height: 52,
    gap: 10,
    ...Shadows.soft,
  },
  placeholderText: {
    flex: 1,
    ...Typography.body,
    color: Palette.textMuted,
  },
  input: {
    flex: 1,
    ...Typography.body,
    color: Palette.textPrimary,
    paddingVertical: 8,
  },
  clearBtn: {
    width: 28,
    height: 28,
    borderRadius: Radii.pill,
    backgroundColor: Palette.surfaceMuted,
    alignItems: 'center',
    justifyContent: 'center',
  },
  filterBtn: {
    width: 38,
    height: 38,
    borderRadius: Radii.md,
    backgroundColor: Palette.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
  },
  filterBtnActive: {
    backgroundColor: Palette.primary,
  },
  filterBtnPressed: {
    opacity: 0.85,
  },
  filterBadge: {
    position: 'absolute',
    top: -4,
    right: -4,
    minWidth: 16,
    height: 16,
    borderRadius: Radii.pill,
    backgroundColor: Palette.textPrimary,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 3,
  },
  filterBadgeText: {
    fontSize: 10,
    fontWeight: '700',
    color: Palette.white,
  },
});
