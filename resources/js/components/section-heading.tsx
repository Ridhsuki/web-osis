import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type SectionHeadingProps = {
    id?: string;
    title: string;
    description?: string;
    eyebrow?: string;
    as?: 'h2' | 'h3';
    className?: string;
    children?: ReactNode;
};

export default function SectionHeading({
    id,
    title,
    description,
    eyebrow,
    as: Heading = 'h2',
    className,
    children,
}: SectionHeadingProps) {
    return (
        <div className={cn('max-w-2xl', className)}>
            {eyebrow && (
                <p className="mb-2 text-xs font-semibold tracking-widest text-brand-hover uppercase">
                    {eyebrow}
                </p>
            )}
            <Heading
                id={id}
                className={cn(
                    'font-display font-bold tracking-tight text-ink',
                    Heading === 'h2'
                        ? 'text-2xl sm:text-3xl'
                        : 'text-lg sm:text-xl',
                )}
            >
                {title}
            </Heading>
            {description && (
                <p className="mt-3 text-sm leading-relaxed text-slate-600 sm:text-base">
                    {description}
                </p>
            )}
            {children}
        </div>
    );
}
