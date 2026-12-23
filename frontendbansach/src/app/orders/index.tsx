import React, { useMemo, useState } from 'react';
import {
  FlatList,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { BookImage } from '@/components/books/BookImage';
import { router } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ChevronRight, Package } from 'lucide-react-native';

import { AppHeader } from '@/components/common/AppHeader';
import { EmptyState } from '@/components/common/EmptyState';
import { ErrorState } from '@/components/common/ErrorState';
import { LoadingState } from '@/components/common/LoadingState';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useOrdersQuery } from '@/hooks/useOrders';
import type { OrderStatus } from '@/types';
import {
  formatCurrency,
  formatDateTime,
  getOrderStatusMeta,
} from '@/utils/format';

const STATUS_TABS: { key: OrderStatus | 'ALL'; label: string }[] = [
  { key: 'ALL', label: 'Tất cả' },
  { key: 'PENDING', label: 'Chờ xác nhận' },
  { key: 'CONFIRMED', label: 'Đã xác nhận' },
  { key: 'PREPARING', label: 'Đang chuẩn bị' },
  { key: 'SHIPPING', label: 'Đang giao' },
  { key: 'DELIVERED', label: 'Đã giao' },
  { key: 'CANCELLED', label: 'Đã hủy' },
];

export default function OrderHistoryScreen() {
  const [selectedStatus, setSelectedStatus] = useState<OrderStatus | 'ALL'>('ALL');
  const { data: orders = [], isLoading, isError, refetch } = useOrdersQuery();
  const [refreshing, setRefreshing] = useState(false);

  const filteredOrders = useMemo(() => {
    if (selectedStatus === 'ALL') return orders;
    return orders.filter((o) => o.status === selectedStatus);
  }, [orders, selectedStatus]);

  const handleRefresh = async () => {
    setRefreshing(true);
    await refetch();
    setRefreshing(false);
  };

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      <AppHeader
        title="Đơn hàng của tôi"
        subtitle={`${orders.length} đơn hàng đã tạo`}
      />

      <View style={styles.tabsWrap}>
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={styles.tabsRow}
        >
          {STATUS_TABS.map((tab) => {
            const active = selectedStatus === tab.key;
            return (
              <Pressable
                key={tab.key}
                onPress={() => setSelectedStatus(tab.key)}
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

      {isLoading && orders.length === 0 ? (
        <LoadingState message="Đang tải lịch sử đơn hàng..." />
      ) : isError ? (
        <ErrorState onRetry={refetch} />
      ) : (
        <FlatList
          data={filteredOrders}
          keyExtractor={(item) => item.id}
          showsVerticalScrollIndicator={false}
          contentContainerStyle={styles.listContent}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={handleRefresh}
              tintColor={Palette.primary}
            />
          }
          ListEmptyComponent={
            <EmptyState
              title="Chưa có đơn hàng nào"
              description="Các đơn hàng sách của bạn sẽ xuất hiện tại đây để bạn tiện theo dõi."
              icon={<Package size={34} color={Palette.primary} strokeWidth={1.7} />}
              actionLabel="Khám phá sách ngay"
              onAction={() => router.push('/(tabs)')}
            />
          }
          renderItem={({ item }) => {
            const statusMeta = getOrderStatusMeta(item.status);
            const firstItem = item.items[0];
            const totalQty = item.items.reduce((s, i) => s + i.quantity, 0);

            return (
              <Pressable
                onPress={() =>
                  router.push({ pathname: '/orders/[id]', params: { id: item.id } })
                }
                style={({ pressed }) => [styles.card, pressed && { opacity: 0.94 }]}
              >
                <View style={styles.cardHeader}>
                  <View>
                    <Text style={styles.orderCode}>#{item.orderCode}</Text>
                    <Text style={styles.orderDate}>
                      {formatDateTime(item.createdAt)}
                    </Text>
                  </View>

                  <View
                    style={[
                      styles.statusBadge,
                      { backgroundColor: statusMeta.bgColor },
                    ]}
                  >
                    <Text
                      style={[styles.statusText, { color: statusMeta.color }]}
                    >
                      {statusMeta.label}
                    </Text>
                  </View>
                </View>

                {firstItem ? (
                  <View style={styles.previewRow}>
                    <BookImage
                      source={firstItem.coverImage}
                      title={firstItem.title}
                      style={styles.previewCover}
                      contentFit="cover"
                    />
                    <View style={{ flex: 1, gap: 3 }}>
                      <Text numberOfLines={2} style={styles.previewTitle}>
                        {firstItem.title}
                      </Text>
                      <Text style={styles.previewMeta}>
                        {item.items.length > 1
                          ? `Cùng ${item.items.length - 1} đầu sách khác • Tổng ${totalQty} cuốn`
                          : `Số lượng: ${firstItem.quantity} cuốn`}
                      </Text>
                    </View>
                  </View>
                ) : null}

                <View style={styles.cardFooter}>
                  <View>
                    <Text style={styles.totalLabel}>Tổng thanh toán</Text>
                    <Text style={styles.totalValue}>
                      {formatCurrency(item.totalAmount)}
                    </Text>
                  </View>

                  <View style={styles.detailLink}>
                    <Text style={styles.detailLinkText}>Xem chi tiết</Text>
                    <ChevronRight size={16} color={Palette.primary} />
                  </View>
                </View>
              </Pressable>
            );
          }}
        />
      )}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
    backgroundColor: Palette.background,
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
    gap: 12,
  },
  card: {
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    padding: 16,
    gap: 14,
    ...Shadows.card,
  },
  cardHeader: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    justifyContent: 'space-between',
    gap: 8,
  },
  orderCode: {
    ...Typography.h3,
    fontSize: 16,
    color: Palette.textPrimary,
  },
  orderDate: {
    ...Typography.caption,
    color: Palette.textSecondary,
    marginTop: 2,
  },
  statusBadge: {
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: Radii.pill,
  },
  statusText: {
    ...Typography.small,
    fontWeight: '700',
  },
  previewRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    backgroundColor: Palette.background,
    borderRadius: Radii.lg,
    padding: 10,
  },
  previewCover: {
    width: 50,
    aspectRatio: 0.68,
    borderRadius: Radii.sm,
    backgroundColor: Palette.surfaceMuted,
  },
  previewTitle: {
    ...Typography.title,
    fontSize: 14,
    color: Palette.textPrimary,
  },
  previewMeta: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  cardFooter: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingTop: 4,
    borderTopWidth: 1,
    borderTopColor: Palette.borderSubtle,
  },
  totalLabel: {
    ...Typography.small,
    color: Palette.textSecondary,
  },
  totalValue: {
    ...Typography.title,
    fontSize: 16,
    color: Palette.primary,
    fontWeight: '700',
  },
  detailLink: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 2,
  },
  detailLinkText: {
    ...Typography.captionMedium,
    color: Palette.primary,
  },
});
