import type { ReactNode } from 'react';
import { ProcessingButton } from '@/components/admin/processing-button';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

export type ConfirmDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: string;
    children?: ReactNode;
    cancelLabel?: string;
    confirmLabel?: string;
    processingLabel?: string;
    variant?: 'destructive' | 'default';
    processing?: boolean;
    disabled?: boolean;
    onConfirm: () => void;
    confirmTestId?: string;
    cancelTestId?: string;
    preventDismissWhileProcessing?: boolean;
    onCloseAutoFocus?: (event: Event) => void;
};

/**
 * Accessible confirmation dialog backed by Radix Dialog primitives.
 * Traps focus, closes on Escape when idle, restores focus on close,
 * and prevents duplicate submissions or dismissal while processing.
 */
export function ConfirmDialog({
    open,
    onOpenChange,
    title,
    description,
    children,
    cancelLabel = 'Batal',
    confirmLabel = 'Konfirmasi',
    processingLabel = 'Memproses...',
    variant = 'destructive',
    processing = false,
    disabled = false,
    onConfirm,
    confirmTestId,
    cancelTestId,
    preventDismissWhileProcessing = true,
    onCloseAutoFocus,
}: ConfirmDialogProps) {
    const isLocked = processing && preventDismissWhileProcessing;

    const handleOpenChange = (nextOpen: boolean): void => {
        if (!nextOpen && isLocked) {
            return;
        }

        onOpenChange(nextOpen);
    };

    const handleConfirm = (): void => {
        if (processing || disabled) {
            return;
        }

        onConfirm();
    };

    return (
        <Dialog open={open} onOpenChange={handleOpenChange}>
            <DialogContent
                showCloseButton={!isLocked}
                onCloseAutoFocus={onCloseAutoFocus}
                onEscapeKeyDown={(event) => {
                    if (isLocked) {
                        event.preventDefault();
                    }
                }}
                onPointerDownOutside={(event) => {
                    if (isLocked) {
                        event.preventDefault();
                    }
                }}
                onInteractOutside={(event) => {
                    if (isLocked) {
                        event.preventDefault();
                    }
                }}
                className="rounded-3xl border-slate-200 bg-white p-6 sm:max-w-md"
            >
                <DialogHeader>
                    <DialogTitle className="font-display text-lg font-bold text-slate-900">
                        {title}
                    </DialogTitle>
                    <DialogDescription className="text-xs leading-relaxed text-slate-600">
                        {description}
                    </DialogDescription>
                </DialogHeader>

                {children}

                <DialogFooter className="pt-2">
                    <Button
                        type="button"
                        variant="outline"
                        disabled={processing}
                        onClick={() => handleOpenChange(false)}
                        data-test={cancelTestId}
                        className="h-auto rounded-full border-slate-200 px-5 py-2.5 text-xs font-semibold text-slate-700"
                    >
                        {cancelLabel}
                    </Button>
                    <ProcessingButton
                        type="button"
                        variant={
                            variant === 'destructive'
                                ? 'destructive'
                                : 'default'
                        }
                        processing={processing}
                        disabled={disabled}
                        processingLabel={processingLabel}
                        onClick={handleConfirm}
                        data-test={confirmTestId}
                        className={
                            variant === 'destructive'
                                ? 'h-auto rounded-full px-5 py-2.5 text-xs font-semibold'
                                : 'h-auto rounded-full bg-brand px-5 py-2.5 text-xs font-semibold text-white hover:bg-brand-hover focus-visible:ring-brand/40'
                        }
                    >
                        {confirmLabel}
                    </ProcessingButton>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
