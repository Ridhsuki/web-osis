import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { isValidElement } from 'react';
import { cn } from '@/lib/utils';

export type EmptyStateProps = {
    icon?: LucideIcon | ReactNode;
    tone?: 'brand' | 'muted';
    title: string;
    description?: string;
    action?: ReactNode;
    compact?: boolean;
    className?: string;
    'data-test'?: string;
};

/**
 * Consistent empty-state block for empty modules, search results,
 * and filtered views across Admin CMS sections.
 */
export function EmptyState({
    icon,
    tone = 'brand',
    title,
    description,
    action,
    compact = false,
    className,
    'data-test': dataTest,
}: EmptyStateProps) {
    let renderedIcon: ReactNode = null;

    if (icon !== undefined && icon !== null) {
        if (isValidElement(icon)) {
            renderedIcon = icon;
        } else {
            const IconComponent = icon as LucideIcon;
            renderedIcon = (
                <IconComponent
                    className={compact ? 'size-5' : 'size-6'}
                    aria-hidden="true"
                />
            );
        }
    }

    return (
        <div
            data-test={dataTest}
            className={cn(
                'text-center',
                compact ? 'px-4 py-8 sm:py-10' : 'px-6 py-12 sm:py-16',
                className,
            )}
        >
            {renderedIcon !== null && (
                <span
                    className={cn(
                        'mx-auto flex items-center justify-center',
                        compact
                            ? 'mb-3 size-10 rounded-xl'
                            : 'mb-4 size-12 rounded-2xl',
                        tone === 'brand'
                            ? 'bg-brand-soft text-brand'
                            : 'bg-slate-100 text-slate-500',
                    )}
                >
                    {renderedIcon}
                </span>
            )}
            <h3
                className={cn(
                    'font-display font-bold text-slate-900',
                    compact ? 'text-sm' : 'text-base',
                )}
            >
                {title}
            </h3>
            {description !== undefined && description !== '' && (
                <p
                    className={cn(
                        'mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-slate-500',
                        !compact && 'sm:text-sm',
                    )}
                >
                    {description}
                </p>
            )}
            {action !== undefined && action !== null && (
                <div className={compact ? 'mt-4' : 'mt-5'}>{action}</div>
            )}
        </div>
    );
}
