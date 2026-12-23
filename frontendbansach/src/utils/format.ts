import type { OrderStatus, PaymentMethod } from '@/types';
import { Palette } from '@/constants/theme';

export function formatCurrency(amount: number): string {
  return `${Math.round(amount).toLocaleString('vi-VN')} đ`;
}

export function calculateDiscountPercent(price: number, originalPrice: number): number {
  if (!originalPrice || originalPrice <= price) return 0;
  return Math.round(((originalPrice - price) / originalPrice) * 100);
}

export function formatDateTime(isoDate: string): string {
  try {
    const date = new Date(isoDate);
    if (Number.isNaN(date.getTime())) return isoDate;
    const day = String(date.getDate()).padStart(2, '0');
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const year = date.getFullYear();
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${day}/${month}/${year} • ${hours}:${minutes}`;
  } catch {
    return isoDate;
  }
}

export function formatDateShort(isoDate: string): string {
  try {
    const date = new Date(isoDate);
    if (Number.isNaN(date.getTime())) return isoDate;
    const day = String(date.getDate()).padStart(2, '0');
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const year = date.getFullYear();
    return `${day}/${month}/${year}`;
  } catch {
    return isoDate;
  }
}

export function getInitials(name: string): string {
  const parts = name.trim().split(/\s+/).filter(Boolean);
  if (parts.length === 0) return 'BS';
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
}

export function getOrderStatusMeta(status: OrderStatus): {
  label: string;
  color: string;
  bgColor: string;
} {
  switch (status) {
    case 'PENDING':
      return {
        label: 'Chờ xác nhận',
        color: Palette.warning,
        bgColor: Palette.warningLight,
      };
    case 'CONFIRMED':
      return {
        label: 'Đã xác nhận',
        color: Palette.info,
        bgColor: Palette.infoLight,
      };
    case 'PREPARING':
      return {
        label: 'Đang chuẩn bị hàng',
        color: Palette.primary,
        bgColor: Palette.primaryLight,
      };
    case 'SHIPPING':
      return {
        label: 'Đang giao hàng',
        color: '#7C52B5',
        bgColor: '#F3EEFA',
      };
    case 'DELIVERED':
      return {
        label: 'Đã giao hàng',
        color: Palette.success,
        bgColor: Palette.successLight,
      };
    case 'CANCELLED':
      return {
        label: 'Đã hủy',
        color: Palette.error,
        bgColor: Palette.errorLight,
      };
  }
}

export function getPaymentMethodLabel(method: PaymentMethod): string {
  switch (method) {
    case 'COD':
      return 'Thanh toán khi nhận hàng (COD)';
    case 'BANK_TRANSFER':
      return 'Chuyển khoản ngân hàng';
    case 'MOMO':
      return 'Ví điện tử MoMo';
    case 'VNPAY':
      return 'VNPay';
  }
}
