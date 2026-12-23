import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { profileService } from '@/services/auth/profileService';
import { useAuthStore } from '@/store/authStore';
import type { AddressItem } from '@/types';

export function useProfileQuery() {
  const token = useAuthStore((state) => state.token);
  return useQuery({
    queryKey: ['profile', token], queryFn: () => useAuthStore.getState().refreshProfile(), enabled: Boolean(token),
  });
}

export function useAddressMutation() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: async (action: { type: 'add'; address: Omit<AddressItem, 'id'> } | { type: 'edit'; id: string; address: Omit<AddressItem,'id'> } | { type: 'default' | 'delete'; id: string }) => {
      if (action.type === 'add') await profileService.addAddress(action.address);
      else if (action.type === 'edit') await profileService.updateAddress(action.id,action.address);
      else if (action.type === 'default') await profileService.setDefaultAddress(action.id);
      else await profileService.removeAddress(action.id);
      await useAuthStore.getState().refreshProfile();
    },
    onSuccess: () => client.invalidateQueries({ queryKey: ['profile'] }),
  });
}
