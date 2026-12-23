import { z } from 'zod';

const strongPassword = z.string().min(8, 'Mật khẩu cần ít nhất 8 ký tự').regex(/[a-zA-Z]/, 'Mật khẩu cần có chữ').regex(/[0-9]/, 'Mật khẩu cần có số');

const phoneRegex = /^(0|\+84)[0-9]{8,10}$/;

export const loginSchema = z.object({
  identifier: z
    .string()
    .trim()
    .min(1, 'Vui lòng nhập email hoặc số điện thoại')
    .refine(
      (val) => z.string().email().safeParse(val).success || phoneRegex.test(val),
      'Email hoặc số điện thoại chưa đúng định dạng'
    ),
  password: z
    .string()
    .min(6, 'Mật khẩu phải có ít nhất 6 ký tự'),
  rememberMe: z.boolean(),
});

export type LoginFormValues = z.infer<typeof loginSchema>;

export const registerSchema = z
  .object({
    fullName: z
      .string()
      .trim()
      .min(2, 'Họ và tên phải có ít nhất 2 ký tự'),
    email: z
      .string()
      .trim()
      .email('Email không hợp lệ'),
    phone: z
      .string()
      .trim()
      .regex(phoneRegex, 'Số điện thoại Việt Nam không hợp lệ (VD: 0912345678)'),
    password: strongPassword,
    confirmPassword: z
      .string()
      .min(1, 'Vui lòng xác nhận mật khẩu'),
    acceptTerms: z
      .boolean()
      .refine((val) => val === true, 'Bạn cần đồng ý với điều khoản sử dụng'),
  })
  .refine((data) => data.password === data.confirmPassword, {
    message: 'Mật khẩu xác nhận không khớp',
    path: ['confirmPassword'],
  });

export type RegisterFormValues = z.infer<typeof registerSchema>;

export const forgotPasswordSchema = z.object({
  email: z
    .string()
    .trim()
    .email('Vui lòng nhập địa chỉ email hợp lệ'),
});

export type ForgotPasswordFormValues = z.infer<typeof forgotPasswordSchema>;

export const checkoutSchema = z.object({
  fullName: z
    .string()
    .trim()
    .min(2, 'Vui lòng nhập họ và tên người nhận'),
  phone: z
    .string()
    .trim()
    .regex(phoneRegex, 'Số điện thoại nhận hàng không hợp lệ'),
  address: z
    .string()
    .trim()
    .min(10, 'Vui lòng nhập địa chỉ giao hàng chi tiết'),
  note: z.string().trim().optional(),
});

export type CheckoutFormValues = z.infer<typeof checkoutSchema>;

export const profileEditSchema = z.object({
  fullName: z
    .string()
    .trim()
    .min(2, 'Họ và tên phải có ít nhất 2 ký tự'),
  email: z
    .string()
    .trim()
    .email('Email không hợp lệ'),
  phone: z
    .string()
    .trim()
    .regex(phoneRegex, 'Số điện thoại không hợp lệ'),
});

export type ProfileEditFormValues = z.infer<typeof profileEditSchema>;

export const changePasswordSchema = z
  .object({
    currentPassword: z
      .string()
      .min(6, 'Mật khẩu hiện tại phải có ít nhất 6 ký tự'),
    newPassword: strongPassword,
    confirmNewPassword: z
      .string()
      .min(1, 'Vui lòng xác nhận mật khẩu mới'),
  })
  .refine((data) => data.newPassword === data.confirmNewPassword, {
    message: 'Mật khẩu xác nhận không khớp',
    path: ['confirmNewPassword'],
  });

export type ChangePasswordFormValues = z.infer<typeof changePasswordSchema>;

export const addressSchema = z.object({
  recipientName: z.string().trim().min(2, 'Vui lòng nhập tên người nhận'),
  phone: z.string().trim().regex(phoneRegex, 'Số điện thoại không hợp lệ'),
  street: z.string().trim().min(4, 'Vui lòng nhập số nhà, tên đường'),
  ward: z.string().trim().min(2, 'Vui lòng nhập phường/xã'),
  district: z.string().trim().min(2, 'Vui lòng nhập quận/huyện'),
  city: z.string().trim().min(2, 'Vui lòng nhập tỉnh/thành phố'),
  label: z.enum(['Nhà riêng', 'Văn phòng', 'Khác']),
});

export type AddressFormValues = z.infer<typeof addressSchema>;
