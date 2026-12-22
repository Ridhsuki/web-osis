import { useEffect, useState } from 'react';
import type { ImgHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

/**
 * Local placeholder shipped with the media service (issue #19). No remote
 * placeholder service is used.
 */
export const SMART_IMAGE_FALLBACK = '/images/image-placeholder.svg';

type SmartImageProps = Omit<
    ImgHTMLAttributes<HTMLImageElement>,
    'src' | 'alt'
> & {
    src?: string | null;
    alt: string;
};

export default function SmartImage({
    src,
    alt,
    className,
    onError,
    loading = 'lazy',
    width = 1200,
    height = 800,
    ...props
}: SmartImageProps) {
    const [failedSource, setFailedSource] = useState<string | null>(null);
    const resolvedSource =
        src && src !== failedSource ? src : SMART_IMAGE_FALLBACK;

    useEffect(() => {
        setFailedSource(null);
    }, [src]);

    return (
        <img
            {...props}
            src={resolvedSource}
            alt={alt}
            width={width}
            height={height}
            loading={loading}
            onError={(event) => {
                onError?.(event);

                if (resolvedSource !== SMART_IMAGE_FALLBACK) {
                    setFailedSource(src ?? null);
                }
            }}
            className={cn('bg-brand-soft object-cover', className)}
        />
    );
}
