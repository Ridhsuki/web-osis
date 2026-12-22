import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type PageHeadingProps = {
    title: string;
    description?: string;
    eyebrow?: string;
    eyebrowIcon?: ReactNode;
    actions?: ReactNode;
    className?: string;
};

export default function PageHeading({
    title,
    description,
    eyebrow,
    eyebrowIcon,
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
            <div className="max-w-2xl">
                {eyebrow && (
                    <div className="mb-3 inline-flex items-center gap-2 rounded-full bg-brand-soft px-3.5 py-1 text-xs font-semibold text-brand-hover">
                        {eyebrowIcon}
                        <span>{eyebrow}</span>
                    </div>
                )}
                <h1 className="mb-2.5 font-display text-2xl font-extrabold tracking-tight text-ink sm:mb-3 sm:text-4xl">
                    {title}
                </h1>
                {description && (
                    <p className="text-xs leading-relaxed text-ink-muted sm:text-base">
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
