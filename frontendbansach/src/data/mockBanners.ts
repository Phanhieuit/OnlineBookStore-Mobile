import type { BannerItem } from '@/types';

export const MOCK_BANNERS: BannerItem[] = [
  {
    id: 'banner-1',
    badge: 'TUẦN LỄ ĐỌC SÁCH',
    title: 'Tủ Sách Tinh Hoa\nGiảm Đến 25%',
    subtitle: 'Tuyển chọn những tác phẩm kinh điển & bán chạy nhất 2026',
    ctaLabel: 'Khám phá ngay',
    targetCategory: 'ky-nang-song',
    image: require('@/assets/images/books/atomic-habits.jpg'),
    bgColor: '#2B211B',
    accentColor: '#C96B45',
  },
  {
    id: 'banner-2',
    badge: 'SÁCH MỚI PHÁT HÀNH',
    title: 'Góc Văn Học &\nTiểu Thuyết Mới',
    subtitle: 'Miễn phí vận chuyển cho đơn hàng từ 300.000đ trên toàn quốc',
    ctaLabel: 'Xem bộ sưu tập',
    targetCategory: 'tieu-thuyet',
    image: require('@/assets/images/books/cay-cam-ngot-cua-toi.jpg'),
    bgColor: '#C96B45',
    accentColor: '#F8F6F2',
  },
  {
    id: 'banner-3',
    badge: 'ƯU ĐÃI ĐỘC QUYỀN',
    title: 'Tư Duy Tài Chính\n& Công Nghệ',
    subtitle: 'Nhập mã BOOK10 giảm thêm 10% cho mọi đơn hàng từ 200.000đ',
    ctaLabel: 'Mua sắm ngay',
    targetCategory: 'kinh-te',
    image: require('@/assets/images/books/psychology-of-money.jpg'),
    bgColor: '#244A3C',
    accentColor: '#E8BFA6',
  },
];
