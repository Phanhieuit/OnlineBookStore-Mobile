import React, { useState } from 'react';
import { Pressable, Text, TextInput, View } from 'react-native';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { apiClient } from '@/services/api/client';
import { useAuthStore } from '@/store/authStore';
import { showToast } from '@/components/common/ToastBanner';
import { PrimaryButton } from '@/components/common/PrimaryButton';
import { Palette } from '@/constants/theme';

export function ReviewEditor({ bookId }: { bookId: string }) {
  const authenticated = useAuthStore((state) => state.isAuthenticated);
  const [rating, setRating] = useState(5);
  const [comment, setComment] = useState('');
  const client = useQueryClient();
  const mutation = useMutation({
    mutationFn: () => apiClient.post('/books/' + bookId + '/reviews', { rating, comment }),
    onSuccess: () => { showToast('Đã lưu đánh giá'); setComment(''); void client.invalidateQueries({ queryKey: ['books'] }); },
    onError: (error) => showToast(error.message, 'error'),
  });
  if (!authenticated) return null;
  return (
    <View style={{ gap: 10, marginBottom: 18 }}>
      <Text>Chia sẻ cảm nhận sau khi nhận sách</Text>
      <View style={{ flexDirection: 'row', gap: 12 }}>
        {[1,2,3,4,5].map((value) => <Pressable key={value} onPress={() => setRating(value)} accessibilityLabel={value + ' sao'}>
          <Text style={{ color: value <= rating ? Palette.primary : Palette.textMuted, fontSize: 28 }}>★</Text>
        </Pressable>)}
      </View>
      <TextInput value={comment} onChangeText={setComment} multiline maxLength={2000}
        placeholder="Nhận xét của bạn" style={{ minHeight: 72, borderWidth: 1, borderColor: Palette.border, borderRadius: 10, padding: 12 }} />
      <PrimaryButton title="Gửi đánh giá" onPress={() => mutation.mutate()} loading={mutation.isPending} size="md" />
    </View>
  );
}
