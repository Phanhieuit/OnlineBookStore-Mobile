import { apiClient } from '@/services/api/client';
import { API_ENDPOINTS } from '@/services/api/endpoints';
import { mapUser } from '@/services/api/mappers';
import type { ApiUser, Resource } from '@/services/api/types';
import type { AddressItem } from '@/types';

export const profileService = {
  async getProfile() {
    const { data } = await apiClient.get<Resource<ApiUser>>(API_ENDPOINTS.AUTH.ME);
    return mapUser(data.data);
  },
  async updateProfile(patch: { fullName: string; email: string; phone: string }) {
    const { data } = await apiClient.put<Resource<ApiUser>>(API_ENDPOINTS.AUTH.ME, {
      name: patch.fullName, email: patch.email, phone: patch.phone,
    });
    return mapUser(data.data);
  },
  async addAddress(address: Omit<AddressItem, 'id'>) {
    await apiClient.post(API_ENDPOINTS.ADDRESSES.CREATE, {
      recipient_name: address.recipientName, phone: address.phone, province: address.city,
      district: address.district, ward: address.ward, street_address: address.street, is_default: address.isDefault,
    });
  },
  async setDefaultAddress(id: string) { await apiClient.patch(API_ENDPOINTS.ADDRESSES.DEFAULT(id)); },
  async updateAddress(id: string, address: Omit<AddressItem,'id'>) {
    await apiClient.patch('/user/addresses/' + id, { recipient_name: address.recipientName, phone: address.phone,
      province: address.city, district: address.district, ward: address.ward, street_address: address.street });
  },
  async removeAddress(id: string) { await apiClient.delete(API_ENDPOINTS.ADDRESSES.DELETE(id)); },
};
