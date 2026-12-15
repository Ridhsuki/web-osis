import type { HTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

export type FieldErrorAriaProps = {
    'aria-invalid'?: true;
    'aria-describedby'?: string;
};

/**
 * Build accessible aria-invalid and aria-describedby attributes for form controls,
 * preserving optional helper-text IDs alongside the field error ID.
 */
export function getFieldErrorProps(
    errorId: string,
    errorMessage?: string,
    helperId?: string,
): FieldErrorAriaProps {
    const describedByIds = [
        helperId,
        errorMessage ? errorId : undefined,
    ].filter((value): value is string => Boolean(value));

    return {
        'aria-invalid': errorMessage ? true : undefined,
        'aria-describedby':
            describedByIds.length > 0 ? describedByIds.join(' ') : undefined,
    };
}

export default function InputError({
    message,
    className = '',
    ...props
}: HTMLAttributes<HTMLParagraphElement> & { message?: string }) {
    return message ? (
        <p
            aria-live="polite"
            {...props}
            className={cn('text-sm text-red-600', className)}
        >
            {message}
        </p>
    ) : null;
}
