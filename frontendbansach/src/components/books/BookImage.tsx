import React, { useState } from 'react';
import { Image, type ImageProps } from 'expo-image';

import { getBookCoverFallback } from '@/constants/bookCovers';

interface BookImageProps extends ImageProps {
  title?: string;
}

export function BookImage({ source, title, onError, ...props }: BookImageProps) {
  const fallback = getBookCoverFallback(title);
  const sourceKey = JSON.stringify(source ?? null);
  const [failedSource, setFailedSource] = useState<string | null>(null);

  return (
    <Image
      contentFit="cover"
      placeholder={fallback}
      placeholderContentFit="cover"
      accessibilityLabel={title ? `Bìa sách ${title}` : 'Ảnh sách'}
      {...props}
      source={source && failedSource !== sourceKey ? source : fallback}
      recyclingKey={sourceKey}
      onError={(event) => {
        setFailedSource(sourceKey);
        onError?.(event);
      }}
    />
  );
}
