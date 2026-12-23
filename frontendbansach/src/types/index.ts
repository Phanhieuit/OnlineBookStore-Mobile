import type { ImageSource } from 'expo-image';

export type BookCoverSource = number | ImageSource | string;

export type CategorySlug = string;

export interface Category {
  id: string;
  slug: CategorySlug;
  name: string;
  description: string;
  iconName: string;
  accentColor: string;
  tintColor: string;
  bookCount?: number;
  coverImage?: BookCoverSource;
}

export interface BookReview {
  userId?: string;
  id: string;
  userName: string;
  userInitials: string;
  rating: number;
  comment: string;
  createdAt: string;
  verifiedPurchase: boolean;
}

export interface Book {
  id: string;
  title: string;
  author: string;
  publisher: string;
  publishYear: number;
  pages: number;
  language: string;
  isbn: string;
  dimensions: string;
  coverType: 'Bìa mềm' | 'Bìa cứng' | '';
  categorySlug: CategorySlug;
  categoryName: string;
  coverImage: BookCoverSource;
  price: number;
  originalPrice: number;
  rating: number;
  reviewCount: number;
  soldCount: number;
  stock: number;
  description: string;
  isFeatured?: boolean;
  isBestseller?: boolean;
  isNew?: boolean;
  isRecommended?: boolean;
  reviews: BookReview[];
}

export interface BannerItem {
  id: string;
  badge: string;
  title: string;
  subtitle: string;
  ctaLabel: string;
  targetCategory?: CategorySlug;
  targetBookId?: string;
  image: BookCoverSource;
  bgColor: string;
  accentColor: string;
}

export interface UserProfile {
  avatarUrl?: string;
  id: string;
  fullName: string;
  email: string;
  phone: string;
  avatarInitials: string;
  memberTier: 'Thành viên' | 'Thành viên Vàng' | 'Thành viên Bạc' | 'Thành viên Mới';
  addresses?: AddressItem[];
  joinedAt: string;
}

export interface AddressItem {
  id: string;
  recipientName: string;
  phone: string;
  street: string;
  ward: string;
  district: string;
  city: string;
  isDefault: boolean;
  label: 'Nhà riêng' | 'Văn phòng' | 'Khác';
}

export interface CartItem {
  book: Book;
  quantity: number;
  selected: boolean;
}

export type PaymentMethod = 'COD' | 'BANK_TRANSFER' | 'MOMO' | 'VNPAY';

export type OrderStatus =
  | 'PENDING'
  | 'CONFIRMED'
  | 'PREPARING'
  | 'SHIPPING'
  | 'DELIVERED'
  | 'CANCELLED';

export interface OrderItem {
  bookId: string;
  title: string;
  author: string;
  coverImage: BookCoverSource;
  price: number;
  quantity: number;
}

export interface Order {
  shippingCarrier?: string; trackingNumber?: string; refundStatus?: string;
  id: string;
  orderCode: string;
  createdAt: string;
  status: OrderStatus;
  items: OrderItem[];
  subtotal: number;
  discountAmount: number;
  shippingFee: number;
  totalAmount: number;
  voucherCode?: string;
  paymentMethod: PaymentMethod;
  paymentStatus?: 'unpaid' | 'paid' | 'refunded';
  shippingInfo: {
    fullName: string;
    phone: string;
    address: string;
    note?: string;
  };
  timeline: {
    title: string;
    time: string;
    completed: boolean;
  }[];
}

export type NotificationType = 'ORDER' | 'PROMOTION' | 'SYSTEM';

export interface NotificationItem {
  id: string;
  type: NotificationType;
  title: string;
  message: string;
  createdAt: string;
  read: boolean;
  orderId?: string;
}

export interface TransactionRecord {
  id: string;
  orderCode: string;
  amount: number;
  method: PaymentMethod;
  status: 'SUCCESS' | 'PENDING' | 'REFUNDED';
  createdAt: string;
}

export type BookSortOption =
  | 'popular'
  | 'newest'
  | 'bestseller'
  | 'price_asc'
  | 'price_desc'
  | 'rating_desc';

export interface BookFilterParams {
  query?: string;
  category?: CategorySlug | 'all';
  author?: string;
  minPrice?: number;
  maxPrice?: number;
  minRating?: number;
  sortBy?: BookSortOption;
}
