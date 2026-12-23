import { Platform } from 'react-native';

export const Palette = {
  primary: '#C96B45',
  primaryDark: '#AE5532',
  primaryLight: '#F7EAE4',
  secondary: '#E8BFA6',
  secondaryLight: '#F6E8DE',
  background: '#F8F6F2',
  surface: '#FFFFFF',
  surfaceMuted: '#F2EFE9',
  textPrimary: '#252525',
  textSecondary: '#858585',
  textMuted: '#A8A49E',
  success: '#2E9D70',
  successLight: '#E8F6F0',
  error: '#E05252',
  errorLight: '#FDECEC',
  warning: '#E59A38',
  warningLight: '#FDF4E6',
  info: '#3E7BFA',
  infoLight: '#ECF2FF',
  border: '#ECE8E1',
  borderSubtle: '#F0ECE4',
  star: '#F2A93B',
  white: '#FFFFFF',
  black: '#1A1A1A',
} as const;

export const Colors = {
  light: {
    text: Palette.textPrimary,
    textSecondary: Palette.textSecondary,
    background: Palette.background,
    surface: Palette.surface,
    primary: Palette.primary,
    secondary: Palette.secondary,
    border: Palette.border,
  },
  dark: {
    text: Palette.textPrimary,
    textSecondary: Palette.textSecondary,
    background: Palette.background,
    surface: Palette.surface,
    primary: Palette.primary,
    secondary: Palette.secondary,
    border: Palette.border,
  },
} as const;

export const Fonts = Platform.select({
  ios: {
    sans: 'System',
    serif: 'Georgia',
    rounded: 'System',
    mono: 'Menlo',
  },
  android: {
    sans: 'sans-serif',
    serif: 'serif',
    rounded: 'sans-serif',
    mono: 'monospace',
  },
  default: {
    sans: 'System',
    serif: 'serif',
    rounded: 'System',
    mono: 'monospace',
  },
});

export const Typography = {
  display: {
    fontSize: 28,
    lineHeight: 36,
    fontWeight: '700' as const,
    letterSpacing: -0.5,
  },
  h1: {
    fontSize: 24,
    lineHeight: 32,
    fontWeight: '700' as const,
    letterSpacing: -0.3,
  },
  h2: {
    fontSize: 20,
    lineHeight: 28,
    fontWeight: '700' as const,
    letterSpacing: -0.2,
  },
  h3: {
    fontSize: 17,
    lineHeight: 24,
    fontWeight: '600' as const,
  },
  title: {
    fontSize: 15,
    lineHeight: 21,
    fontWeight: '600' as const,
  },
  body: {
    fontSize: 14,
    lineHeight: 21,
    fontWeight: '400' as const,
  },
  bodyMedium: {
    fontSize: 14,
    lineHeight: 21,
    fontWeight: '500' as const,
  },
  caption: {
    fontSize: 12,
    lineHeight: 17,
    fontWeight: '400' as const,
  },
  captionMedium: {
    fontSize: 12,
    lineHeight: 17,
    fontWeight: '600' as const,
  },
  small: {
    fontSize: 11,
    lineHeight: 15,
    fontWeight: '500' as const,
  },
} as const;

export const Spacing = {
  xs: 4,
  sm: 8,
  md: 12,
  base: 16,
  lg: 20,
  xl: 24,
  xxl: 32,
  xxxl: 44,
} as const;

export const Radii = {
  sm: 8,
  md: 12,
  lg: 14,
  xl: 18,
  pill: 999,
} as const;

export const Shadows = {
  soft: Platform.select({
    ios: {
      shadowColor: '#252525',
      shadowOffset: { width: 0, height: 4 },
      shadowOpacity: 0.06,
      shadowRadius: 12,
    },
    android: {
      elevation: 2,
    },
    default: {
      shadowColor: '#252525',
      shadowOffset: { width: 0, height: 4 },
      shadowOpacity: 0.06,
      shadowRadius: 12,
    },
  }),
  card: Platform.select({
    ios: {
      shadowColor: '#252525',
      shadowOffset: { width: 0, height: 6 },
      shadowOpacity: 0.07,
      shadowRadius: 16,
    },
    android: {
      elevation: 3,
    },
    default: {
      shadowColor: '#252525',
      shadowOffset: { width: 0, height: 6 },
      shadowOpacity: 0.07,
      shadowRadius: 16,
    },
  }),
  floating: Platform.select({
    ios: {
      shadowColor: '#1E1A16',
      shadowOffset: { width: 0, height: 10 },
      shadowOpacity: 0.1,
      shadowRadius: 20,
    },
    android: {
      elevation: 6,
    },
    default: {
      shadowColor: '#1E1A16',
      shadowOffset: { width: 0, height: 10 },
      shadowOpacity: 0.1,
      shadowRadius: 20,
    },
  }),
};

export const BottomTabBarHeight = Platform.select({ ios: 82, android: 70, default: 72 });
