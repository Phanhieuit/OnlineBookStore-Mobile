import Constants, { ExecutionEnvironment } from 'expo-constants';
import { Platform } from 'react-native';
import { apiClient } from '@/services/api/client';
import AsyncStorage from '@react-native-async-storage/async-storage';

export const pushAvailable = Platform.OS !== 'web' && Constants.executionEnvironment !== ExecutionEnvironment.StoreClient
  && Boolean(Constants.easConfig?.projectId ?? Constants.expoConfig?.extra?.eas?.projectId);

export async function enablePush(): Promise<void> {
  if (!pushAvailable) throw new Error('Thông báo trên thiết bị cần bản ứng dụng được cấu hình nhận thông báo.');
  const Notifications = await import('expo-notifications');
  if (Platform.OS === 'android') await Notifications.setNotificationChannelAsync('default', {
    name: 'Đơn hàng BookStore', importance: Notifications.AndroidImportance.DEFAULT,
  });
  const permission = await Notifications.requestPermissionsAsync();
  if (permission.status !== 'granted') throw new Error('Chưa được cấp quyền thông báo.');
  const projectId = Constants.easConfig?.projectId ?? Constants.expoConfig?.extra?.eas?.projectId;
  const result = await Notifications.getExpoPushTokenAsync({ projectId });
  await apiClient.post('/user/push-devices', { token: result.data });
  await AsyncStorage.setItem('bookstore_push_token', result.data);
}

export async function disablePush(): Promise<void> {
  const token = await AsyncStorage.getItem('bookstore_push_token');
  if (token) await apiClient.delete('/user/push-devices', { data: { token } });
  await AsyncStorage.removeItem('bookstore_push_token');
}
