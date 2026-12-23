export interface Resource<T> { data: T }
export interface Collection<T> extends Resource<T[]> { meta?: { current_page: number; last_page: number } }
export interface ApiCategory {
  id: number; name: string; slug: string; description: string | null; books_count?: number;
}
export interface ApiReview {
  user_id?: number; verified_purchase?: boolean;
  id: number; rating: number; comment: string | null; user?: { name: string }; created_at: string;
}
export interface ApiBook {
  id: number; title: string; cover_url: string | null; isbn: string | null;
  sale_price: number; stock_quantity: number; sold_count: number; description: string | null;
  published_year: number | null; pages: number | null; language: string | null; status: string;
  category?: ApiCategory; author?: { name: string }; publisher?: { name: string };
  average_rating?: number; reviews_count?: number; reviews?: ApiReview[]; created_at: string;
}
export interface ApiAddress {
  id: number; recipient_name: string; phone: string; province: string; district: string;
  ward: string; street_address: string; is_default: boolean;
}
export interface ApiUser {
  avatar_url?: string | null;
  order_notifications?: boolean; promotion_notifications?: boolean;
  id: number; name: string; email: string; phone: string | null; created_at: string; addresses?: ApiAddress[];
}
export interface ApiAuthResponse { user: ApiUser; token: string }
export interface ApiOrder {
  timeline?: { title: string; time: string; completed: boolean }[];
  shipping_carrier?: string | null; tracking_number?: string | null; refund_status?: string | null;
  id: number; order_code: string; ordered_at: string; order_status: string; order_status_label: string;
  shipping_name: string; shipping_phone: string; shipping_address: string; note: string | null;
  subtotal: number; shipping_fee: number; discount_amount: number; total_amount: number;
  payment_method: string; payment_status: 'unpaid' | 'paid' | 'refunded';
  items: { book_id: number; book_title: string; cover_url?: string | null; quantity: number; unit_price: number }[];
}
export interface ApiPromotion {
  code: string; name: string; description: string | null; discount_type: 'percent' | 'fixed';
  discount_value: number; min_order_amount: number; max_discount_amount: number | null; end_date: string;
}
export interface ApiVoucherValidation extends Omit<ApiPromotion, 'description' | 'end_date'> {
  valid: boolean; discount_amount: number; message: string;
}
