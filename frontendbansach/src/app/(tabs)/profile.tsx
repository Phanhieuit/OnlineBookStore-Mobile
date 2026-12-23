import React from 'react';
import { Image } from 'expo-image';
import { Alert, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { router } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';
import {
  Bell,
  ChevronRight,
  CreditCard,
  Heart,
  KeyRound,
  LogOut,
  MapPin,
  Package,
  Settings,
  Sparkles,
  UserCheck,
} from 'lucide-react-native';

import { showToast } from '@/components/common/ToastBanner';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useOrdersQuery } from '@/hooks/useOrders';
import { authService } from '@/services/auth/authService';
import { useAppStore } from '@/store/appStore';
import { GUEST_USER, useAuthStore } from '@/store/authStore';
import { useProfileQuery } from '@/hooks/useProfile';
import { useWishlistStore } from '@/store/wishlistStore';

export default function ProfileScreen() {
  const user = useAuthStore((s) => s.user) ?? GUEST_USER;
  useProfileQuery();
  const wishlistCount = useWishlistStore((s) => s.bookIds.length);
  const unreadNotifs = useAppStore(
    (s) => s.notifications.filter((n) => !n.read).length
  );
  const { data: orders = [] } = useOrdersQuery();

  const handleLogout = () => {
    Alert.alert('Đăng xuất', 'Bạn có chắc chắn muốn đăng xuất khỏi tài khoản?', [
      { text: 'Hủy', style: 'cancel' },
      {
        text: 'Đăng xuất',
        style: 'destructive',
        onPress: async () => {
          await authService.logout();
          showToast('Đã đăng xuất tài khoản');
          router.replace('/(auth)/login');
        },
      },
    ]);
  };

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.scrollContent}
      >
        <Text style={styles.pageTitle}>Tài khoản</Text>

        {/* User Profile Card */}
        <View style={styles.profileCard}>
          <View style={styles.avatar}>
            {user.avatarUrl ? <Image source={user.avatarUrl} style={{ width: '100%', height: '100%', borderRadius: 44 }} /> : <Text style={styles.avatarText}>{user.avatarInitials}</Text>}
          </View>

          <View style={{ flex: 1, gap: 3 }}>
            <View style={styles.nameRow}>
              <Text numberOfLines={1} style={styles.userName}>
                {user.fullName}
              </Text>
              <View style={styles.tierBadge}>
                <Sparkles size={11} color={Palette.primaryDark} />
                <Text style={styles.tierText}>{user.memberTier}</Text>
              </View>
            </View>
            <Text numberOfLines={1} style={styles.userMeta}>
              {user.email}
            </Text>
            <Text style={styles.userMeta}>{user.phone}</Text>
          </View>
        </View>

        {/* Quick Stats */}
        <View style={styles.statsRow}>
          <Pressable
            onPress={() => router.push('/orders')}
            style={styles.statCard}
          >
            <Text style={styles.statValue}>{orders.length}</Text>
            <Text style={styles.statLabel}>Đơn hàng</Text>
          </Pressable>
          <Pressable
            onPress={() => router.push('/(tabs)/wishlist')}
            style={styles.statCard}
          >
            <Text style={styles.statValue}>{wishlistCount}</Text>
            <Text style={styles.statLabel}>Yêu thích</Text>
          </Pressable>
          <Pressable
            onPress={() => router.push('/notifications')}
            style={styles.statCard}
          >
            <Text style={styles.statValue}>{unreadNotifs}</Text>
            <Text style={styles.statLabel}>Thông báo mới</Text>
          </Pressable>
        </View>

        {/* Menu Group 1: Account & Shopping */}
        <View style={styles.menuCard}>
          <MenuItem
            icon={<UserCheck size={19} color={Palette.primary} />}
            label="Thông tin cá nhân"
            onPress={() => router.push('/profile/edit')}
          />
          <MenuItem
            icon={<MapPin size={19} color={Palette.primary} />}
            label="Sổ địa chỉ"
            onPress={() => router.push('/profile/addresses')}
          />
          <MenuItem
            icon={<Package size={19} color={Palette.primary} />}
            label="Đơn hàng của tôi"
            badge={orders.length > 0 ? String(orders.length) : undefined}
            onPress={() => router.push('/orders')}
          />
          <MenuItem
            icon={<Heart size={19} color={Palette.primary} />}
            label="Sách yêu thích"
            badge={wishlistCount > 0 ? String(wishlistCount) : undefined}
            onPress={() => router.push('/(tabs)/wishlist')}
          />
          <MenuItem
            icon={<CreditCard size={19} color={Palette.primary} />}
            label="Lịch sử giao dịch"
            onPress={() => router.push('/profile/transactions')}
            isLast
          />
        </View>

        {/* Menu Group 2: Security & Settings */}
        <View style={styles.menuCard}>
          <MenuItem
            icon={<Bell size={19} color={Palette.primary} />}
            label="Thông báo"
            badge={unreadNotifs > 0 ? `${unreadNotifs} mới` : undefined}
            onPress={() => router.push('/notifications')}
          />
          <MenuItem
            icon={<KeyRound size={19} color={Palette.primary} />}
            label="Đổi mật khẩu"
            onPress={() => router.push('/profile/change-password')}
          />
          <MenuItem
            icon={<Settings size={19} color={Palette.primary} />}
            label="Cài đặt ứng dụng"
            onPress={() => router.push('/profile/settings')}
            isLast
          />
        </View>

        {/* Logout */}
        <Pressable
          onPress={handleLogout}
          style={({ pressed }) => [
            styles.logoutBtn,
            pressed && { opacity: 0.85 },
          ]}
        >
          <LogOut size={19} color={Palette.error} />
          <Text style={styles.logoutText}>Đăng xuất</Text>
        </Pressable>
      </ScrollView>
    </SafeAreaView>
  );
}

function MenuItem({
  icon,
  label,
  badge,
  onPress,
  isLast = false,
}: {
  icon: React.ReactNode;
  label: string;
  badge?: string;
  onPress: () => void;
  isLast?: boolean;
}) {
  return (
    <Pressable
      onPress={onPress}
      style={({ pressed }) => [
        styles.menuItem,
        !isLast && styles.menuItemBorder,
        pressed && styles.menuItemPressed,
      ]}
    >
      <View style={styles.menuIconWrap}>{icon}</View>
      <Text style={styles.menuLabel}>{label}</Text>
      {badge ? (
        <View style={styles.menuBadge}>
          <Text style={styles.menuBadgeText}>{badge}</Text>
        </View>
      ) : null}
      <ChevronRight size={18} color={Palette.textMuted} />
    </Pressable>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
    backgroundColor: Palette.background,
  },
  scrollContent: {
    paddingHorizontal: 16,
    paddingTop: 12,
    paddingBottom: 28,
    gap: 14,
  },
  pageTitle: {
    ...Typography.h1,
    color: Palette.textPrimary,
  },
  profileCard: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    padding: 18,
    gap: 14,
    ...Shadows.card,
  },
  avatar: {
    width: 62,
    height: 62,
    borderRadius: Radii.pill,
    backgroundColor: Palette.primary,
    alignItems: 'center',
    justifyContent: 'center',
  },
  avatarText: {
    ...Typography.h2,
    color: Palette.white,
  },
  nameRow: {
    flexDirection: 'row',
    alignItems: 'center',
    flexWrap: 'wrap',
    gap: 8,
  },
  userName: {
    ...Typography.h3,
    fontSize: 18,
    color: Palette.textPrimary,
  },
  tierBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: Palette.secondaryLight,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: Radii.pill,
  },
  tierText: {
    fontSize: 11,
    fontWeight: '700',
    color: Palette.primaryDark,
  },
  userMeta: {
    ...Typography.caption,
    fontSize: 13,
    color: Palette.textSecondary,
  },
  statsRow: {
    flexDirection: 'row',
    gap: 10,
  },
  statCard: {
    flex: 1,
    backgroundColor: Palette.surface,
    borderRadius: Radii.lg,
    paddingVertical: 14,
    alignItems: 'center',
    gap: 2,
    ...Shadows.soft,
  },
  statValue: {
    ...Typography.h2,
    color: Palette.primary,
  },
  statLabel: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  menuCard: {
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    paddingHorizontal: 14,
    ...Shadows.card,
  },
  menuItem: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 14,
    gap: 12,
  },
  menuItemBorder: {
    borderBottomWidth: 1,
    borderBottomColor: Palette.borderSubtle,
  },
  menuItemPressed: {
    opacity: 0.72,
  },
  menuIconWrap: {
    width: 36,
    height: 36,
    borderRadius: Radii.md,
    backgroundColor: Palette.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
  },
  menuLabel: {
    flex: 1,
    ...Typography.title,
    fontSize: 14.5,
    color: Palette.textPrimary,
  },
  menuBadge: {
    backgroundColor: Palette.primaryLight,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: Radii.pill,
  },
  menuBadgeText: {
    ...Typography.small,
    color: Palette.primaryDark,
    fontWeight: '700',
  },
  logoutBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    backgroundColor: Palette.errorLight,
    borderRadius: Radii.xl,
    paddingVertical: 15,
    marginTop: 4,
  },
  logoutText: {
    ...Typography.title,
    color: Palette.error,
  },
});
