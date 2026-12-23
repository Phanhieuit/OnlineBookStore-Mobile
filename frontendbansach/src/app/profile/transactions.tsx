import React from 'react';
import { FlatList, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { CreditCard } from 'lucide-react-native';

import { AppHeader } from '@/components/common/AppHeader';
import { EmptyState } from '@/components/common/EmptyState';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useQuery } from '@tanstack/react-query';
import { paymentService } from '@/services/payments/paymentService';
import type { PaymentMethod } from '@/types';
import { ErrorState } from '@/components/common/ErrorState';
import { LoadingState } from '@/components/common/LoadingState';
import {
  formatCurrency,
  formatDateTime,
  getPaymentMethodLabel,
} from '@/utils/format';

export default function TransactionsScreen() {
  const { data: payments = [], isLoading, isError, refetch } = useQuery({ queryKey: ['payments'], queryFn: paymentService.transactions });
  const transactions = payments.map((payment) => ({
    id: String(payment.id), orderCode: payment.order.order_code, amount: Number(payment.amount), method: payment.payment_method.toUpperCase() as PaymentMethod,
    status: payment.status === 'completed' ? 'SUCCESS' : payment.status === 'refunded' ? 'REFUNDED' : payment.status === 'failed' ? 'FAILED' : 'PENDING',
    createdAt: payment.paid_at ?? payment.created_at,
  }));

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      <AppHeader
        title="Lịch sử giao dịch"
        subtitle={`${transactions.length} giao dịch`}
      />

      <FlatList
        ListHeaderComponent={isLoading ? <LoadingState /> : isError ? <ErrorState onRetry={refetch} /> : undefined}
        data={transactions}
        keyExtractor={(item) => item.id}
        contentContainerStyle={styles.listContent}
        ListEmptyComponent={
          <EmptyState
            title="Chưa có giao dịch nào"
            description="Lịch sử thanh toán đơn hàng sách sẽ được hiển thị tại đây."
            icon={<CreditCard size={32} color={Palette.primary} />}
          />
        }
        renderItem={({ item }) => {
          const isSuccess = item.status === 'SUCCESS';
          const statusLabel =
            item.status === 'SUCCESS'
              ? 'Thành công'
              : item.status === 'PENDING'
              ? 'Chờ thanh toán'
              : item.status === 'FAILED' ? 'Thất bại' : 'Đã hoàn tiền';

          return (
            <View style={styles.card}>
              <View style={styles.iconBox}>
                <CreditCard size={20} color={Palette.primary} />
              </View>
              <View style={{ flex: 1, gap: 3 }}>
                <Text style={styles.orderCode}>Đơn hàng #{item.orderCode}</Text>
                <Text style={styles.method}>
                  {getPaymentMethodLabel(item.method)}
                </Text>
                <Text style={styles.date}>{formatDateTime(item.createdAt)}</Text>
              </View>

              <View style={styles.rightCol}>
                <Text style={styles.amount}>{formatCurrency(item.amount)}</Text>
                <View
                  style={[
                    styles.statusPill,
                    {
                      backgroundColor: isSuccess
                        ? Palette.successLight
                        : Palette.warningLight,
                    },
                  ]}
                >
                  <Text
                    style={[
                      styles.statusText,
                      {
                        color: isSuccess ? Palette.success : Palette.warning,
                      },
                    ]}
                  >
                    {statusLabel}
                  </Text>
                </View>
              </View>
            </View>
          );
        }}
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
    backgroundColor: Palette.background,
  },
  listContent: {
    padding: 16,
    gap: 12,
  },
  card: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    padding: 14,
    gap: 12,
    ...Shadows.card,
  },
  iconBox: {
    width: 44,
    height: 44,
    borderRadius: Radii.md,
    backgroundColor: Palette.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
  },
  orderCode: {
    ...Typography.title,
    color: Palette.textPrimary,
  },
  method: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  date: {
    ...Typography.small,
    color: Palette.textMuted,
  },
  rightCol: {
    alignItems: 'flex-end',
    gap: 5,
  },
  amount: {
    ...Typography.title,
    color: Palette.primary,
    fontWeight: '700',
  },
  statusPill: {
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: Radii.pill,
  },
  statusText: {
    ...Typography.small,
    fontWeight: '700',
  },
});
