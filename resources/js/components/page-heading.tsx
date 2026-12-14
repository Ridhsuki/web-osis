import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type PageHeadingProps = {
    title: string;
    description?: string;
    eyebrow?: string;
    actions?: ReactNode;
    className?: string;
};

export default function PageHeading({
    title,
    description,
    eyebrow,
    actions,
    className,
}: PageHeadingProps) {
    return (
        <div
            className={cn(
                'flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between',
                className,
            )}
        >
            <div className="max-w-3xl">
                {eyebrow && (
                    <p className="mb-2 text-xs font-semibold tracking-widest text-brand uppercase">
                        {eyebrow}
                    </p>
                )}
                <h1 className="font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                    {title}
                </h1>
                {description && (
                    <p className="mt-3 text-sm leading-relaxed text-ink-muted sm:text-base">
                        {description}
                    </p>
                )}
            </div>
            {actions && (
                <div className="flex shrink-0 flex-wrap items-center gap-2">
                    {actions}
                </div>
            )}
        </div>
    );
}
