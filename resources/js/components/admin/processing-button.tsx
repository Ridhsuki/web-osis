import type { ComponentProps } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

export type ProcessingButtonProps = ComponentProps<typeof Button> & {
    processing?: boolean;
    processingLabel?: string;
};

/**
 * Action button with consistent disabled, aria-busy, and spinner feedback
 * while an Inertia form submission or mutation is in flight.
 */
export function ProcessingButton({
    processing = false,
    processingLabel,
    disabled = false,
    children,
    className,
    ...props
}: ProcessingButtonProps) {
    return (
        <Button
            {...props}
            disabled={disabled || processing}
            aria-busy={processing ? true : undefined}
            className={cn(className)}
        >
            {processing && <Spinner className="size-3.5" aria-hidden="true" />}
            {processing && processingLabel ? processingLabel : children}
        </Button>
    );
}
