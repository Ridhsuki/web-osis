import { Upload } from 'lucide-react';
import type { ChangeEvent, ReactNode } from 'react';
import { useEffect, useRef } from 'react';
import InputError, { getFieldErrorProps } from '@/components/input-error';
import SmartImage, { SMART_IMAGE_FALLBACK } from '@/components/smart-image';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useObjectUrl } from '@/hooks/use-object-url';
import { cn } from '@/lib/utils';

export type ImageUploadFieldProps = {
    id: string;
    name: string;
    label: string;
    value: File | null;
    onChange: (file: File | null) => void;
    currentImageUrl?: string | null;
    previewUrlOverride?: string | null;
    hasExistingImage?: boolean;
    required?: boolean;
    requiredLabel?: string;
    accept?: string;
    disabled?: boolean;
    processing?: boolean;
    error?: string;
    statusText?: string;
    helperText?: string;
    previewAlt?: string;
    previewClassName?: string;
    previewWrapperClassName?: string;
    previewLayout?: 'side' | 'top';
    hidePreview?: boolean;
    showUploadControls?: boolean;
    uploadButtonLabel?: string;
    replaceButtonLabel?: string;
    clearButtonLabel?: string;
    sourceSelector?: ReactNode;
    extraActions?: ReactNode;
    children?: ReactNode;
    previewTestId?: string;
    inputTestId?: string;
    uploadButtonTestId?: string;
    clearButtonTestId?: string;
    statusTestId?: string;
    errorId?: string;
};

/**
 * Reusable raster image upload field using safe object URL previews
 * with automatic cleanup on file replacement and unmount.
 */
export function ImageUploadField({
    id,
    name,
    label,
    value,
    onChange,
    currentImageUrl = null,
    previewUrlOverride = null,
    hasExistingImage = false,
    required = false,
    requiredLabel,
    accept = 'image/jpeg,image/png,image/webp',
    disabled = false,
    processing = false,
    error,
    statusText,
    helperText = 'Format JPG, PNG, atau WebP. Maksimal 5 MB.',
    previewAlt = 'Preview gambar',
    previewClassName = 'h-20 w-28 shrink-0 rounded-2xl border border-slate-200 object-cover',
    previewWrapperClassName,
    previewLayout = 'side',
    hidePreview = false,
    showUploadControls = true,
    uploadButtonLabel = 'Unggah Gambar',
    replaceButtonLabel = 'Ganti Gambar',
    clearButtonLabel = 'Batalkan Pilihan',
    sourceSelector,
    extraActions,
    children,
    previewTestId,
    inputTestId,
    uploadButtonTestId,
    clearButtonTestId,
    statusTestId,
    errorId,
}: ImageUploadFieldProps) {
    const fileInputRef = useRef<HTMLInputElement | null>(null);
    const objectUrl = useObjectUrl(value);

    useEffect(() => {
        if (value === null && fileInputRef.current !== null) {
            fileInputRef.current.value = '';
        }
    }, [value]);

    const isDisabled = disabled || processing;
    const resolvedErrorId = errorId ?? `${id}-error`;
    const helperId = `${id}-help`;
    const statusId = statusText !== undefined ? `${id}-status` : undefined;
    const describedByIds = [statusId, helperText ? helperId : undefined]
        .filter((item): item is string => Boolean(item))
        .join(' ');
    const fieldErrorProps = getFieldErrorProps(
        resolvedErrorId,
        error,
        describedByIds || undefined,
    );

    const resolvedPreviewSrc =
        objectUrl ??
        previewUrlOverride ??
        currentImageUrl ??
        SMART_IMAGE_FALLBACK;

    const resolvedRequirementText =
        requiredLabel ?? (required ? '(Wajib)' : '(Opsional)');

    const handleFileChange = (event: ChangeEvent<HTMLInputElement>): void => {
        const selectedFile = event.target.files?.[0] ?? null;

        if (selectedFile === null) {
            return;
        }

        onChange(selectedFile);
    };

    const handleClear = (): void => {
        if (fileInputRef.current !== null) {
            fileInputRef.current.value = '';
        }

        onChange(null);
    };

    const uploadActionControls = (
        <div className="flex flex-wrap items-center gap-2">
            <input
                ref={fileInputRef}
                id={id}
                name={name}
                type="file"
                accept={accept}
                disabled={isDisabled}
                onChange={handleFileChange}
                data-test={inputTestId}
                {...fieldErrorProps}
                className="sr-only"
            />
            <Button
                type="button"
                variant="outline"
                size="sm"
                disabled={isDisabled}
                onClick={() => fileInputRef.current?.click()}
                data-test={uploadButtonTestId}
                className="h-auto rounded-full border-blue-200 bg-brand-soft px-3.5 py-2 text-xs font-semibold text-brand hover:bg-blue-100/80 hover:text-brand"
            >
                <Upload className="size-3.5" aria-hidden="true" />
                {hasExistingImage || value !== null
                    ? replaceButtonLabel
                    : uploadButtonLabel}
            </Button>

            {value !== null && (
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    disabled={isDisabled}
                    onClick={handleClear}
                    data-test={clearButtonTestId}
                    className="h-auto rounded-full px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200/70"
                >
                    {clearButtonLabel}
                </Button>
            )}

            {extraActions}
        </div>
    );

    return (
        <div className="space-y-2">
            <Label
                htmlFor={showUploadControls ? id : undefined}
                className="text-xs font-semibold text-slate-700"
            >
                {label}{' '}
                <span className="font-normal text-slate-500">
                    {resolvedRequirementText}
                </span>
            </Label>

            {previewLayout === 'top' ? (
                <div className="space-y-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                    {!hidePreview && (
                        <div
                            className={cn(
                                'aspect-[16/9] overflow-hidden rounded-2xl border border-slate-200 bg-slate-100',
                                previewWrapperClassName,
                            )}
                        >
                            <SmartImage
                                src={resolvedPreviewSrc}
                                alt={previewAlt}
                                data-test={previewTestId}
                                className={cn(
                                    'h-full w-full object-cover',
                                    previewClassName,
                                )}
                            />
                        </div>
                    )}

                    {sourceSelector}

                    {showUploadControls && (
                        <div className="space-y-2 rounded-2xl border border-slate-200/80 bg-white p-3.5">
                            {uploadActionControls}
                            {helperText !== '' && (
                                <p
                                    id={helperId}
                                    className="text-[11px] text-slate-600"
                                >
                                    {helperText}
                                </p>
                            )}
                        </div>
                    )}

                    {statusText !== undefined && (
                        <p
                            id={statusId}
                            data-test={statusTestId}
                            className="text-[11px] leading-relaxed text-slate-600"
                        >
                            {statusText}
                        </p>
                    )}

                    {children}
                </div>
            ) : (
                <div className="space-y-3">
                    <div className="flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 sm:flex-row sm:items-center">
                        {!hidePreview && (
                            <SmartImage
                                src={resolvedPreviewSrc}
                                alt={previewAlt}
                                data-test={previewTestId}
                                className={previewClassName}
                            />
                        )}

                        <div className="min-w-0 flex-1 space-y-2">
                            {sourceSelector}
                            {showUploadControls && uploadActionControls}
                            {statusText !== undefined && (
                                <p
                                    id={statusId}
                                    data-test={statusTestId}
                                    className="text-[11px] leading-relaxed text-slate-600"
                                >
                                    {statusText}
                                </p>
                            )}
                            {showUploadControls && helperText !== '' && (
                                <p
                                    id={helperId}
                                    className="text-[11px] text-slate-600"
                                >
                                    {helperText}
                                </p>
                            )}
                        </div>
                    </div>

                    {children}
                </div>
            )}

            <InputError id={resolvedErrorId} message={error} />
        </div>
    );
}
