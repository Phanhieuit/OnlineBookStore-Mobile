import React, { useState } from 'react';
import * as WebBrowser from 'expo-web-browser';
import { paymentService, type PaymentSession } from '@/services/payments/paymentService';
import {
  Alert,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { BookImage } from '@/components/books/BookImage';
import { router, useLocalSearchParams } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';
import {
  CheckCircle2,
  CreditCard,
  MapPin,
  Package,
  RotateCcw,
} from 'lucide-react-native';

import { AppHeader } from '@/components/common/AppHeader';
import { ErrorState } from '@/components/common/ErrorState';
import { LoadingState } from '@/components/common/LoadingState';
import { PrimaryButton } from '@/components/common/PrimaryButton';
import { SecondaryButton } from '@/components/common/SecondaryButton';
import { showToast } from '@/components/common/ToastBanner';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { bookService } from '@/services/books/bookService';
import {
  useCancelOrderMutation,
  useOrderDetailQuery,
} from '@/hooks/useOrders';
import { useCartStore } from '@/store/cartStore';
import {
  formatCurrency,
  formatDateTime,
  getOrderStatusMeta,
  getPaymentMethodLabel,
} from '@/utils/format';

export default function OrderDetailScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const { data: order, isLoading, isError, refetch } = useOrderDetailQuery(id ?? '');
  const cancelMutation = useCancelOrderMutation();
  const addItem = useCartStore((s) => s.addItem);
  const [paymentSession, setPaymentSession] = useState<PaymentSession | null>(null);
  const [startingPayment, setStartingPayment] = useState(false);

  if (isLoading) {
    return (
      <SafeAreaView style={styles.safe}>
        <AppHeader title="Chi tiết đơn hàng" />
        <LoadingState message="Đang tải thông tin đơn hàng..." />
      </SafeAreaView>
    );
  }

  if (isError || !order) {
    return (
      <SafeAreaView style={styles.safe}>
        <AppHeader title="Chi tiết đơn hàng" />
        <ErrorState onRetry={refetch} />
      </SafeAreaView>
    );
  }

  const statusMeta = getOrderStatusMeta(order.status);
  const canCancel = order.status === 'PENDING' || order.status === 'CONFIRMED';
  const pay = async () => {
    setStartingPayment(true);
    try {
      const session = await paymentService.start(order.id);
      setPaymentSession(session);
      if (session.payment_url) { await WebBrowser.openBrowserAsync(session.payment_url); await refetch(); }
    } catch (error) { showToast(error instanceof Error ? error.message : 'Không thể tạo thanh toán', 'error'); }
    finally { setStartingPayment(false); }
  };

  const handleCancelOrder = () => {
    Alert.alert(
      'Xác nhận hủy đơn hàng',
      `Bạn có chắc chắn muốn hủy đơn hàng #${order.orderCode}?`,
      [
        { text: 'Không', style: 'cancel' },
        {
          text: 'Hủy đơn',
          style: 'destructive',
          onPress: async () => {
            try {
              await cancelMutation.mutateAsync(order.id);
              showToast('Đã hủy đơn hàng thành công');
            } catch (err) {
              showToast(
                err instanceof Error ? err.message : 'Không thể hủy đơn hàng',
                'error'
              );
            }
          },
        },
      ]
    );
  };

  const handleReorder = async () => {
    const results = await Promise.allSettled(order.items.map((item) => bookService.getBookById(item.bookId)));
    let added = 0;
    results.forEach((result, index) => {
      if (result.status === 'fulfilled' && result.value.stock > 0) {
        addItem(result.value, order.items[index].quantity);
        added++;
      }
    });
    if (added > 0) {
      showToast('Đã thêm ' + added + '/' + order.items.length + ' đầu sách còn hàng vào giỏ');
      router.push('/(tabs)/cart');
    } else showToast('Không có sách khả dụng để mua lại', 'error');
  };

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      <AppHeader
        title={`Đơn #${order.orderCode}`}
        subtitle={formatDateTime(order.createdAt)}
      />

      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.scrollContent}
      >
        {/* Status Banner */}
        <View style={[styles.statusCard, { backgroundColor: statusMeta.bgColor }]}>
          <Package size={22} color={statusMeta.color} />
          <View style={{ flex: 1 }}>
            <Text style={[styles.statusTitle, { color: statusMeta.color }]}>
              {statusMeta.label}
            </Text>
            <Text style={styles.statusSub}>
              Mã đơn hàng: #{order.orderCode}
            </Text>
          </View>
        </View>

        {/* Timeline */}
        {order.paymentStatus === 'unpaid' && order.paymentMethod !== 'COD' && order.status !== 'CANCELLED' ? <View style={styles.card}>
          <PrimaryButton title="Thanh toán đơn hàng" onPress={pay} loading={startingPayment} />
          {paymentSession?.account_number ? <Text>{paymentSession.bank_name}{'\n'}{paymentSession.account_name}{'\n'}Số tài khoản: {paymentSession.account_number}{'\n'}Nội dung: {paymentSession.transfer_content}</Text> : null}
        </View> : null}
        {order.refundStatus ? <View style={styles.card}><Text>{order.refundStatus === 'completed' ? 'Đã xác nhận hoàn tiền' : 'Đang xử lý hoàn tiền'}</Text></View> : null}
        <View style={styles.card}>
          <Text style={styles.cardTitle}>Hành trình đơn hàng</Text>
          <View style={styles.timeline}>
            {order.timeline.map((step, index) => {
              const isLast = index === order.timeline.length - 1;
              return (
                <View key={`${step.title}-${index}`} style={styles.timelineRow}>
                  <View style={styles.timelineRail}>
                    <CheckCircle2
                      size={18}
                      color={step.completed ? Palette.primary : Palette.border}
                      fill={step.completed ? Palette.primaryLight : 'transparent'}
                    />
                    {!isLast ? <View style={styles.timelineLine} /> : null}
                  </View>
                  <View style={styles.timelineContent}>
                    <Text style={styles.timelineTitle}>{step.title}</Text>
                    <Text style={styles.timelineTime}>
                      {formatDateTime(step.time)}
                    </Text>
                  </View>
                </View>
              );
            })}
          </View>
        </View>

        {/* Shipping Info */}
        <View style={styles.card}>
          <View style={styles.cardTitleRow}>
            <MapPin size={17} color={Palette.primary} />
            <Text style={styles.cardTitle}>Thông tin nhận hàng</Text>
          </View>
          <View style={styles.infoBlock}>
            {order.trackingNumber ? <Text>{order.shippingCarrier} • Mã vận đơn: {order.trackingNumber}</Text> : null}
            <Text style={styles.recipientName}>
              {order.shippingInfo.fullName} • {order.shippingInfo.phone}
            </Text>
            <Text style={styles.addressText}>{order.shippingInfo.address}</Text>
            {order.shippingInfo.note ? (
              <Text style={styles.noteText}>
                Ghi chú: {order.shippingInfo.note}
              </Text>
            ) : null}
          </View>
        </View>

        {/* Books */}
        <View style={styles.card}>
          <Text style={styles.cardTitle}>
            Sản phẩm ({order.items.length})
          </Text>
          <View style={styles.itemsList}>
            {order.items.map((item) => (
              <Pressable
                key={item.bookId}
                onPress={() =>
                  router.push({
                    pathname: '/books/[id]',
                    params: { id: item.bookId },
                  })
                }
                style={styles.itemRow}
              >
                <BookImage
                  source={item.coverImage}
                  title={item.title}
                  style={styles.itemCover}
                  contentFit="cover"
                />
                <View style={{ flex: 1, gap: 3 }}>
                  <Text numberOfLines={2} style={styles.itemTitle}>
                    {item.title}
                  </Text>
                  <Text style={styles.itemAuthor}>{item.author}</Text>
                  <Text style={styles.itemQty}>
                    SL: {item.quantity} × {formatCurrency(item.price)}
                  </Text>
                </View>
                <Text style={styles.itemTotal}>
                  {formatCurrency(item.price * item.quantity)}
                </Text>
              </Pressable>
            ))}
          </View>
        </View>

        {/* Payment Summary */}
        <View style={styles.card}>
          <View style={styles.cardTitleRow}>
            <CreditCard size={17} color={Palette.primary} />
            <Text style={styles.cardTitle}>Chi tiết thanh toán</Text>
          </View>

          <View style={styles.costRows}>
            <CostRow
              label="Phương thức"
              value={getPaymentMethodLabel(order.paymentMethod)}
            />
            <CostRow
              label="Tổng tiền hàng"
              value={formatCurrency(order.subtotal)}
            />
            {order.discountAmount > 0 ? (
              <CostRow
                label="Giảm giá"
                value={`-${formatCurrency(order.discountAmount)}`}
                color={Palette.success}
              />
            ) : null}
            <CostRow
              label="Phí vận chuyển"
              value={
                order.shippingFee === 0
                  ? 'Miễn phí'
                  : formatCurrency(order.shippingFee)
              }
            />
            <View style={styles.divider} />
            <View style={styles.totalRow}>
              <Text style={styles.totalLabel}>Tổng thanh toán</Text>
              <Text style={styles.totalValue}>
                {formatCurrency(order.totalAmount)}
              </Text>
            </View>
          </View>
        </View>

        {/* Actions */}
        <View style={styles.actionsWrap}>
          {canCancel ? (
            <SecondaryButton
              title="Hủy đơn hàng"
              onPress={handleCancelOrder}
              loading={cancelMutation.isPending}
              style={{ borderColor: Palette.error }}
              textStyle={{ color: Palette.error }}
            />
          ) : null}

          <PrimaryButton
            title="Mua lại đơn hàng"
            onPress={handleReorder}
            icon={<RotateCcw size={17} color={Palette.white} />}
          />
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

function CostRow({
  label,
  value,
  color,
}: {
  label: string;
  value: string;
  color?: string;
}) {
  return (
    <View style={styles.costRow}>
      <Text style={styles.costLabel}>{label}</Text>
      <Text style={[styles.costValue, color ? { color } : undefined]}>
        {value}
      </Text>
    </View>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
    backgroundColor: Palette.background,
  },
  scrollContent: {
    paddingHorizontal: 16,
    paddingBottom: 32,
    gap: 14,
  },
  statusCard: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    borderRadius: Radii.xl,
    padding: 16,
  },
  statusTitle: {
    ...Typography.h3,
  },
  statusSub: {
    ...Typography.caption,
    color: Palette.textSecondary,
    marginTop: 2,
  },
  card: {
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    padding: 16,
    gap: 12,
    ...Shadows.card,
  },
  cardTitleRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  cardTitle: {
    ...Typography.h3,
    fontSize: 16,
    color: Palette.textPrimary,
  },
  timeline: {
    gap: 0,
  },
  timelineRow: {
    flexDirection: 'row',
    gap: 12,
  },
  timelineRail: {
    alignItems: 'center',
    width: 22,
  },
  timelineLine: {
    width: 2,
    flex: 1,
    minHeight: 22,
    backgroundColor: Palette.primaryLight,
    marginVertical: 2,
  },
  timelineContent: {
    flex: 1,
    paddingBottom: 14,
    gap: 2,
  },
  timelineTitle: {
    ...Typography.bodyMedium,
    color: Palette.textPrimary,
  },
  timelineTime: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  infoBlock: {
    gap: 4,
  },
  recipientName: {
    ...Typography.title,
    color: Palette.textPrimary,
  },
  addressText: {
    ...Typography.body,
    color: Palette.textSecondary,
    lineHeight: 20,
  },
  noteText: {
    ...Typography.caption,
    color: Palette.primary,
    marginTop: 4,
  },
  itemsList: {
    gap: 12,
  },
  itemRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  itemCover: {
    width: 54,
    aspectRatio: 0.68,
    borderRadius: Radii.sm,
    backgroundColor: Palette.surfaceMuted,
  },
  itemTitle: {
    ...Typography.title,
    fontSize: 14,
    color: Palette.textPrimary,
  },
  itemAuthor: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  itemQty: {
    ...Typography.caption,
    color: Palette.textPrimary,
  },
  itemTotal: {
    ...Typography.title,
    color: Palette.primary,
  },
  costRows: {
    gap: 8,
  },
  costRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    gap: 10,
  },
  costLabel: {
    ...Typography.body,
    color: Palette.textSecondary,
  },
  costValue: {
    ...Typography.bodyMedium,
    color: Palette.textPrimary,
    textAlign: 'right',
    flexShrink: 1,
  },
  divider: {
    height: 1,
    backgroundColor: Palette.borderSubtle,
    marginVertical: 2,
  },
  totalRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  totalLabel: {
    ...Typography.h3,
    color: Palette.textPrimary,
  },
  totalValue: {
    ...Typography.h2,
    color: Palette.primary,
  },
  actionsWrap: {
    gap: 10,
    marginTop: 4,
  },
});
