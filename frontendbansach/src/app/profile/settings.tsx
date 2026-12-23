import React from 'react';
import { Pressable, ScrollView, StyleSheet, Switch, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Bell, Info, Mail, Trash2 } from 'lucide-react-native';

import { AppHeader } from '@/components/common/AppHeader';
import { showToast } from '@/components/common/ToastBanner';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useAppStore } from '@/store/appStore';
import { enablePush, pushAvailable } from '@/services/account/pushService';
import { authService } from '@/services/auth/authService';
import { router } from 'expo-router';

export default function SettingsScreen() {
  const notificationsEnabled = useAppStore((s) => s.notificationsEnabled);
  const promoEmailsEnabled = useAppStore((s) => s.promoEmailsEnabled);
  const toggleNotificationsEnabled = useAppStore(
    (s) => s.toggleNotificationsEnabled
  );
  const togglePromoEmailsEnabled = useAppStore(
    (s) => s.togglePromoEmailsEnabled
  );
  const clearSearchHistory = useAppStore((s) => s.clearSearchHistory);

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      <AppHeader title="Cài đặt" />

      <ScrollView contentContainerStyle={styles.scrollContent}>
        {pushAvailable ? <Pressable style={styles.card} onPress={() => { void enablePush().then(() => showToast('Đã bật thông báo trên thiết bị')).catch((error) => showToast(error.message, 'error')); }}>
          <Text>Bật thông báo trên thiết bị</Text>
        </Pressable> : null}
        <Pressable style={styles.card} onPress={() => { void authService.logoutAll().then(() => router.replace('/(auth)/login')).catch((error) => showToast(error.message, 'error')); }}>
          <Text>Đăng xuất tất cả thiết bị</Text>
        </Pressable>
        <View style={styles.card}>
          <View style={[styles.row, styles.rowBorder]}>
            <View style={styles.iconBox}>
              <Bell size={18} color={Palette.primary} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.rowTitle}>Thông báo đơn hàng</Text>
              <Text style={styles.rowSub}>
                Cập nhật trạng thái vận chuyển và giao hàng
              </Text>
            </View>
            <Switch
              value={notificationsEnabled}
              onValueChange={toggleNotificationsEnabled}
              trackColor={{ false: Palette.border, true: Palette.secondary }}
              thumbColor={notificationsEnabled ? Palette.primary : Palette.surface}
            />
          </View>

          <View style={styles.row}>
            <View style={styles.iconBox}>
              <Mail size={18} color={Palette.primary} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.rowTitle}>Tin tức & Khuyến mãi</Text>
              <Text style={styles.rowSub}>
                Nhận thông báo sách mới và mã giảm giá
              </Text>
            </View>
            <Switch
              value={promoEmailsEnabled}
              onValueChange={togglePromoEmailsEnabled}
              trackColor={{ false: Palette.border, true: Palette.secondary }}
              thumbColor={promoEmailsEnabled ? Palette.primary : Palette.surface}
            />
          </View>
        </View>

        <View style={styles.card}>
          <Pressable
            onPress={() => {
              clearSearchHistory();
              showToast('Đã xóa lịch sử tìm kiếm');
            }}
            style={[styles.row, styles.rowBorder]}
          >
            <View style={styles.iconBox}>
              <Trash2 size={18} color={Palette.primary} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.rowTitle}>Xóa lịch sử tìm kiếm</Text>
              <Text style={styles.rowSub}>Làm sạch các từ khóa đã tìm gần đây</Text>
            </View>
          </Pressable>

          <View style={styles.row}>
            <View style={styles.iconBox}>
              <Info size={18} color={Palette.primary} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.rowTitle}>BookStore Mobile</Text>
              <Text style={styles.rowSub}>Phiên bản 1.0.0 • Expo SDK 58</Text>
            </View>
          </View>
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
    backgroundColor: Palette.background,
  },
  scrollContent: {
    padding: 16,
    gap: 14,
  },
  card: {
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    paddingHorizontal: 16,
    ...Shadows.card,
  },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 14,
    gap: 12,
  },
  rowBorder: {
    borderBottomWidth: 1,
    borderBottomColor: Palette.borderSubtle,
  },
  iconBox: {
    width: 38,
    height: 38,
    borderRadius: Radii.md,
    backgroundColor: Palette.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
  },
  rowTitle: {
    ...Typography.title,
    fontSize: 14.5,
    color: Palette.textPrimary,
  },
  rowSub: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
});
