import React, { useMemo, useState } from 'react';
import { FlatList, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { router } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Bell, CheckCheck, Package, Settings, Tag } from 'lucide-react-native';

import { AppHeader } from '@/components/common/AppHeader';
import { EmptyState } from '@/components/common/EmptyState';
import { showToast } from '@/components/common/ToastBanner';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useAppStore } from '@/store/appStore';
import type { NotificationItem, NotificationType } from '@/types';
import { formatDateTime } from '@/utils/format';

const FILTER_TABS: { key: NotificationType | 'ALL'; label: string }[] = [
  { key: 'ALL', label: 'Tất cả' },
  { key: 'ORDER', label: 'Đơn hàng' },
  { key: 'PROMOTION', label: 'Khuyến mãi' },
  { key: 'SYSTEM', label: 'Hệ thống' },
];

export default function NotificationsScreen() {
  const notifications = useAppStore((s) => s.notifications);
  const markNotificationRead = useAppStore((s) => s.markNotificationRead);
  const markAllNotificationsRead = useAppStore(
    (s) => s.markAllNotificationsRead
  );

  const [filter, setFilter] = useState<NotificationType | 'ALL'>('ALL');

  const unreadCount = useMemo(
    () => notifications.filter((n) => !n.read).length,
    [notifications]
  );

  const filtered = useMemo(() => {
    if (filter === 'ALL') return notifications;
    return notifications.filter((n) => n.type === filter);
  }, [notifications, filter]);

  const handlePressItem = (item: NotificationItem) => {
    markNotificationRead(item.id);
    if (item.orderId) {
      router.push({ pathname: '/orders/[id]', params: { id: item.orderId } });
    }
  };

  const renderTypeIcon = (type: NotificationType) => {
    switch (type) {
      case 'ORDER':
        return <Package size={19} color={Palette.primary} />;
      case 'PROMOTION':
        return <Tag size={19} color={Palette.success} />;
      case 'SYSTEM':
      default:
        return <Settings size={19} color={Palette.info} />;
    }
  };

  const getTypeBg = (type: NotificationType) => {
    switch (type) {
      case 'ORDER':
        return Palette.primaryLight;
      case 'PROMOTION':
        return Palette.successLight;
      case 'SYSTEM':
      default:
        return Palette.infoLight;
    }
  };

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      <AppHeader
        title="Thông báo"
        subtitle={
          unreadCount > 0 ? `${unreadCount} thông báo chưa đọc` : 'Đã đọc tất cả'
        }
        rightElement={
          unreadCount > 0 ? (
            <Pressable
              onPress={() => {
                markAllNotificationsRead();
                showToast('Đã đánh dấu tất cả là đã đọc');
              }}
              style={styles.markAllBtn}
            >
              <CheckCheck size={16} color={Palette.primary} />
              <Text style={styles.markAllText}>Đọc hết</Text>
            </Pressable>
          ) : null
        }
      />

      <View style={styles.tabsWrap}>
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={styles.tabsRow}
        >
          {FILTER_TABS.map((tab) => {
            const active = filter === tab.key;
            return (
              <Pressable
                key={tab.key}
                onPress={() => setFilter(tab.key)}
                style={[styles.tabChip, active && styles.tabChipActive]}
              >
                <Text
                  style={[styles.tabText, active && styles.tabTextActive]}
                >
                  {tab.label}
                </Text>
              </Pressable>
            );
          })}
        </ScrollView>
      </View>

      <FlatList
        data={filtered}
        keyExtractor={(item) => item.id}
        contentContainerStyle={styles.listContent}
        ListEmptyComponent={
          <EmptyState
            title="Chưa có thông báo"
            description="Các cập nhật về đơn hàng và ưu đãi mới nhất sẽ xuất hiện tại đây."
            icon={<Bell size={32} color={Palette.primary} />}
          />
        }
        renderItem={({ item }) => (
          <Pressable
            onPress={() => handlePressItem(item)}
            style={({ pressed }) => [
              styles.card,
              !item.read && styles.cardUnread,
              pressed && { opacity: 0.92 },
            ]}
          >
            <View
              style={[
                styles.iconCircle,
                { backgroundColor: getTypeBg(item.type) },
              ]}
            >
              {renderTypeIcon(item.type)}
            </View>

            <View style={{ flex: 1, gap: 4 }}>
              <View style={styles.titleRow}>
                <Text numberOfLines={2} style={styles.itemTitle}>
                  {item.title}
                </Text>
                {!item.read ? <View style={styles.unreadDot} /> : null}
              </View>
              <Text style={styles.itemMessage}>{item.message}</Text>
              <Text style={styles.itemDate}>{formatDateTime(item.createdAt)}</Text>
            </View>
          </Pressable>
        )}
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
    backgroundColor: Palette.background,
  },
  markAllBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: Palette.primaryLight,
    paddingHorizontal: 11,
    paddingVertical: 7,
    borderRadius: Radii.pill,
  },
  markAllText: {
    ...Typography.captionMedium,
    color: Palette.primary,
  },
  tabsWrap: {
    marginBottom: 10,
  },
  tabsRow: {
    paddingHorizontal: 16,
    gap: 8,
    paddingVertical: 4,
  },
  tabChip: {
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: Radii.pill,
    backgroundColor: Palette.surface,
    ...Shadows.soft,
  },
  tabChipActive: {
    backgroundColor: Palette.primary,
  },
  tabText: {
    ...Typography.captionMedium,
    color: Palette.textSecondary,
  },
  tabTextActive: {
    color: Palette.white,
  },
  listContent: {
    paddingHorizontal: 16,
    paddingBottom: 28,
    gap: 10,
  },
  card: {
    flexDirection: 'row',
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    padding: 14,
    gap: 12,
    ...Shadows.soft,
  },
  cardUnread: {
    backgroundColor: '#FFFBF8',
    borderWidth: 1,
    borderColor: Palette.primaryLight,
  },
  iconCircle: {
    width: 42,
    height: 42,
    borderRadius: Radii.md,
    alignItems: 'center',
    justifyContent: 'center',
  },
  titleRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    justifyContent: 'space-between',
    gap: 8,
  },
  itemTitle: {
    flex: 1,
    ...Typography.title,
    fontSize: 14.5,
    color: Palette.textPrimary,
  },
  unreadDot: {
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: Palette.primary,
    marginTop: 5,
  },
  itemMessage: {
    ...Typography.body,
    fontSize: 13.5,
    color: Palette.textSecondary,
    lineHeight: 19,
  },
  itemDate: {
    ...Typography.small,
    color: Palette.textMuted,
    marginTop: 2,
  },
});
