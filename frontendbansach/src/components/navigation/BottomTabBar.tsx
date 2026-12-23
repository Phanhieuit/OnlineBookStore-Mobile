import React from 'react';
import { Platform, Pressable, StyleSheet, Text, View } from 'react-native';
import type { Tabs } from 'expo-router';
import { Heart, Home, LayoutGrid, ShoppingBag, User } from 'lucide-react-native';

import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useCartStore } from '@/store/cartStore';
import { useWishlistStore } from '@/store/wishlistStore';

type TabBarProps = Parameters<NonNullable<React.ComponentProps<typeof Tabs>['tabBar']>>[0];

const TAB_CONFIG: Record<
  string,
  {
    label: string;
    Icon: typeof Home;
  }
> = {
  index: { label: 'Trang chủ', Icon: Home },
  categories: { label: 'Danh mục', Icon: LayoutGrid },
  wishlist: { label: 'Yêu thích', Icon: Heart },
  cart: { label: 'Giỏ hàng', Icon: ShoppingBag },
  profile: { label: 'Tài khoản', Icon: User },
};

export function BottomTabBar({
  state,
  descriptors,
  emitter,
  navigateToTab,
  insets,
}: TabBarProps) {
  const cartQuantity = useCartStore((s) =>
    s.items.reduce((sum, item) => sum + item.quantity, 0)
  );
  const wishlistCount = useWishlistStore((s) => s.bookIds.length);

  return (
    <View
      style={[
        styles.outerContainer,
        { paddingBottom: Math.max(insets.bottom, Platform.OS === 'android' ? 10 : 8) },
      ]}
    >
      <View style={styles.bar}>
        {state.routes.map((route, index) => {
          const { options } = descriptors[route.key];
          const isFocused = state.index === index;
          const meta = TAB_CONFIG[route.name] ?? { label: route.name, Icon: Home };
          const IconComponent = meta.Icon;
          const color = isFocused ? Palette.primary : Palette.textSecondary;

          const onPress = () => {
            const event = emitter.emit({
              type: 'tabPress',
              target: route.key,
              canPreventDefault: true,
            });
            if (!isFocused && !event.defaultPrevented) {
              navigateToTab(route.key);
            }
          };

          const onLongPress = () => {
            emitter.emit({
              type: 'tabLongPress',
              target: route.key,
            });
          };

          const badgeCount =
            route.name === 'cart'
              ? cartQuantity
              : route.name === 'wishlist'
              ? wishlistCount
              : 0;

          return (
            <Pressable
              key={route.key}
              accessibilityRole="button"
              accessibilityState={isFocused ? { selected: true } : {}}
              accessibilityLabel={options.tabBarAccessibilityLabel ?? meta.label}
              onPress={onPress}
              onLongPress={onLongPress}
              style={({ pressed }) => [
                styles.tabItem,
                pressed && { opacity: 0.75 },
              ]}
            >
              <View style={[styles.iconBox, isFocused && styles.iconBoxActive]}>
                <IconComponent
                  size={21}
                  color={color}
                  strokeWidth={isFocused ? 2.3 : 1.8}
                />
                {badgeCount > 0 ? (
                  <View
                    style={[
                      styles.badge,
                      route.name === 'wishlist' && styles.wishlistBadge,
                    ]}
                  >
                    <Text style={styles.badgeText}>
                      {badgeCount > 99 ? '99+' : badgeCount}
                    </Text>
                  </View>
                ) : null}
              </View>
              <Text
                numberOfLines={1}
                style={[styles.label, { color }, isFocused && styles.labelActive]}
              >
                {meta.label}
              </Text>
            </Pressable>
          );
        })}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  outerContainer: {
    backgroundColor: Palette.surface,
    borderTopWidth: 1,
    borderTopColor: Palette.borderSubtle,
    paddingTop: 8,
    paddingHorizontal: 8,
    ...Shadows.floating,
  },
  bar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-around',
  },
  tabItem: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 3,
    paddingVertical: 2,
  },
  iconBox: {
    position: 'relative',
    paddingHorizontal: 14,
    paddingVertical: 5,
    borderRadius: Radii.pill,
    alignItems: 'center',
    justifyContent: 'center',
  },
  iconBoxActive: {
    backgroundColor: Palette.primaryLight,
  },
  badge: {
    position: 'absolute',
    top: 0,
    right: 6,
    minWidth: 17,
    height: 17,
    borderRadius: Radii.pill,
    backgroundColor: Palette.primary,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 4,
    borderWidth: 1.5,
    borderColor: Palette.surface,
  },
  wishlistBadge: {
    backgroundColor: Palette.textPrimary,
  },
  badgeText: {
    fontSize: 9,
    fontWeight: '700',
    color: Palette.white,
  },
  label: {
    ...Typography.small,
    fontSize: 11,
  },
  labelActive: {
    fontWeight: '700',
  },
});
