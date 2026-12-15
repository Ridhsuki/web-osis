import { AlertCircle } from 'lucide-react';
import { useEffect, useMemo, useRef } from 'react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { cn } from '@/lib/utils';

export type FormErrorSummaryProps = {
    errors: Record<string, string | undefined>;
    fieldLabels?: Record<string, string>;
    title?: string;
    omitFields?: string[];
    autoFocus?: boolean;
    className?: string;
};

type FormErrorEntry = {
    field: string;
    label?: string;
    message: string;
};

/**
 * Accessible form-level validation summary rendered when validation fails.
 * Deduplicates repeated messages, resolves Indonesian field labels, and moves
 * focus to the alert banner after failed submissions when enabled.
 */
export function FormErrorSummary({
    errors,
    fieldLabels,
    title = 'Periksa kembali isian formulir berikut:',
    omitFields,
    autoFocus = true,
    className,
}: FormErrorSummaryProps) {
    const containerRef = useRef<HTMLDivElement | null>(null);
    const previousCountRef = useRef(0);

    const entries = useMemo<FormErrorEntry[]>(() => {
        const omitted = new Set(omitFields ?? []);
        const seen = new Set<string>();
        const collected: FormErrorEntry[] = [];

        Object.entries(errors).forEach(([field, rawMessage]) => {
            if (omitted.has(field)) {
                return;
            }

            const message = rawMessage?.trim();

            if (!message) {
                return;
            }

            const label = fieldLabels?.[field];
            const dedupeKey = `${label ?? ''}::${message}`;

            if (seen.has(dedupeKey)) {
                return;
            }

            seen.add(dedupeKey);
            collected.push({ field, label, message });
        });

        return collected;
    }, [errors, fieldLabels, omitFields]);

    useEffect(() => {
        if (autoFocus && entries.length > 0 && previousCountRef.current === 0) {
            containerRef.current?.focus();
        }

        previousCountRef.current = entries.length;
    }, [entries.length, autoFocus]);

    if (entries.length === 0) {
        return null;
    }

    return (
        <Alert
            ref={containerRef}
            variant="destructive"
            role="alert"
            tabIndex={-1}
            data-test="form-error-summary"
            className={cn(
                'rounded-2xl border-red-200 bg-red-50/90 text-red-900 focus:outline-none focus-visible:ring-3 focus-visible:ring-red-200',
                className,
            )}
        >
            <AlertCircle aria-hidden="true" />
            <AlertTitle className="text-xs font-bold">{title}</AlertTitle>
            <AlertDescription className="text-xs text-red-800">
                <ul className="mt-1 list-disc space-y-0.5 pl-4">
                    {entries.map((entry) => (
                        <li key={`${entry.field}-${entry.message}`}>
                            {entry.label !== undefined ? (
                                <>
                                    <span className="font-semibold">
                                        {entry.label}:
                                    </span>{' '}
                                    {entry.message}
                                </>
                            ) : (
                                entry.message
                            )}
                        </li>
                    ))}
                </ul>
            </AlertDescription>
        </Alert>
    );
}
