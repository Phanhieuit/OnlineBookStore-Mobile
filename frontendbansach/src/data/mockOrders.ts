import type { Order } from '@/types';

export const MOCK_INITIAL_ORDERS: Order[] = [
  {
    id: 'ord-1',
    orderCode: 'BS2026089',
    createdAt: '2026-12-07T10:15:00Z',
    status: 'SHIPPING',
    items: [
      {
        bookId: 'book-5',
        title: 'Atomic Habits - Thay Đổi Tí Hon Hiệu Quả Bất Ngờ',
        author: 'James Clear',
        coverImage: require('@/assets/images/books/atomic-habits.jpg'),
        price: 149000,
        quantity: 1,
      },
      {
        bookId: 'book-3',
        title: 'Nhà Giả Kim',
        author: 'Paulo Coelho',
        coverImage: require('@/assets/images/books/the-alchemist.jpg'),
        price: 79000,
        quantity: 2,
      },
    ],
    subtotal: 307000,
    discountAmount: 18000,
    shippingFee: 25000,
    totalAmount: 314000,
    voucherCode: 'BOOK10',
    paymentMethod: 'MOMO',
    shippingInfo: {
      fullName: 'Nguyễn Minh Anh',
      phone: '0912345678',
      address: '142 Nguyễn Thị Minh Khai, Phường Võ Thị Sáu, Quận 3, TP. Hồ Chí Minh',
      note: 'Giao giờ hành chính giúp mình nhé.',
    },
    timeline: [
      {
        title: 'Đặt hàng thành công',
        time: '2026-12-07T10:15:00Z',
        completed: true,
      },
      {
        title: 'Đã xác nhận thanh toán MoMo',
        time: '2026-12-07T10:18:00Z',
        completed: true,
      },
      {
        title: 'Kho BookStore đang đóng gói sách',
        time: '2026-12-07T14:30:00Z',
        completed: true,
      },
      {
        title: 'Đơn vị vận chuyển đang giao hàng',
        time: '2026-12-08T08:45:00Z',
        completed: true,
      },
    ],
  },
  {
    id: 'ord-2',
    orderCode: 'BS2026042',
    createdAt: '2026-11-29T18:30:00Z',
    status: 'DELIVERED',
    items: [
      {
        bookId: 'book-2',
        title: 'Đắc Nhân Tâm',
        author: 'Dale Carnegie',
        coverImage: require('@/assets/images/books/how-to-win-friends.jpg'),
        price: 89000,
        quantity: 1,
      },
    ],
    subtotal: 89000,
    discountAmount: 0,
    shippingFee: 25000,
    totalAmount: 114000,
    paymentMethod: 'COD',
    shippingInfo: {
      fullName: 'Nguyễn Minh Anh',
      phone: '0912345678',
      address: '142 Nguyễn Thị Minh Khai, Phường Võ Thị Sáu, Quận 3, TP. Hồ Chí Minh',
    },
    timeline: [
      {
        title: 'Đặt hàng thành công',
        time: '2026-11-29T18:30:00Z',
        completed: true,
      },
      {
        title: 'Đã xác nhận đơn hàng',
        time: '2026-11-29T19:00:00Z',
        completed: true,
      },
      {
        title: 'Đã xuất kho giao vận',
        time: '2026-11-30T09:10:00Z',
        completed: true,
      },
      {
        title: 'Giao hàng thành công',
        time: '2026-12-02T16:45:00Z',
        completed: true,
      },
    ],
  },
  {
    id: 'ord-3',
    orderCode: 'BS2026018',
    createdAt: '2026-11-15T11:00:00Z',
    status: 'CONFIRMED',
    items: [
      {
        bookId: 'book-12',
        title: 'Clean Code - Mã Sạch Và Tư Duy Lập Trình',
        author: 'Robert C. Martin',
        coverImage: require('@/assets/images/books/clean-code.jpg'),
        price: 295000,
        quantity: 1,
      },
    ],
    subtotal: 295000,
    discountAmount: 0,
    shippingFee: 25000,
    totalAmount: 320000,
    paymentMethod: 'BANK_TRANSFER',
    shippingInfo: {
      fullName: 'Nguyễn Minh Anh',
      phone: '0912345678',
      address: 'Tầng 8, Tòa nhà Saigon Centre, 65 Lê Lợi, Quận 1, TP. Hồ Chí Minh',
    },
    timeline: [
      {
        title: 'Đặt hàng thành công',
        time: '2026-11-15T11:00:00Z',
        completed: true,
      },
      {
        title: 'Đã xác nhận đơn hàng',
        time: '2026-11-15T11:30:00Z',
        completed: true,
      },
    ],
  },
];
