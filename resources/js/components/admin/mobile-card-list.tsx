import type { Key, ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type MobileCardListProps<T> = {
    items: T[];
    getItemKey: (item: T) => Key;
    renderHeader?: (item: T) => ReactNode;
    renderContent?: (item: T) => ReactNode;
    renderActions?: (item: T) => ReactNode;
    variant?: 'list' | 'grid';
    emptyState?: ReactNode;
    listTestId?: string;
    itemTestId?: string;
    className?: string;
    itemClassName?: string;
    actionsClassName?: string;
};

/**
 * Reusable mobile stacked list (`md:hidden`) and responsive card grid wrapper.
 * Ensures consistent spacing, safe wrapping for long text or currency values,
 * and zero horizontal overflow on small screens.
 */
export function MobileCardList<T>({
    items,
    getItemKey,
    renderHeader,
    renderContent,
    renderActions,
    variant = 'list',
    emptyState,
    listTestId,
    itemTestId,
    className,
    itemClassName,
    actionsClassName,
}: MobileCardListProps<T>) {
    if (items.length === 0 && emptyState !== undefined) {
        return <>{emptyState}</>;
    }

    if (variant === 'grid') {
        return (
            <div
                data-test={listTestId}
                className={cn(
                    'grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3',
                    className,
                )}
            >
                {items.map((item) => (
                    <article
                        key={getItemKey(item)}
                        data-test={itemTestId}
                        className={cn(
                            'flex min-w-0 flex-col justify-between overflow-hidden rounded-3xl border border-slate-200/80 bg-white',
                            itemClassName,
                        )}
                    >
                        <div className="min-w-0 flex-1 break-words">
                            {renderHeader?.(item)}
                            {renderContent?.(item)}
                        </div>

                        {renderActions !== undefined && (
                            <div
                                className={cn(
                                    'flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-3.5',
                                    actionsClassName,
                                )}
                            >
                                {renderActions(item)}
                            </div>
                        )}
                    </article>
                ))}
            </div>
        );
    }

    return (
        <div
            data-test={listTestId}
            className={cn('divide-y divide-slate-100 md:hidden', className)}
        >
            {items.map((item) => {
                const header = renderHeader?.(item);
                const content = renderContent?.(item);
                const actions = renderActions?.(item);

                return (
                    <article
                        key={getItemKey(item)}
                        data-test={itemTestId}
                        className={cn(
                            'min-w-0 space-y-2.5 p-4 break-words',
                            itemClassName,
                        )}
                    >
                        {header !== undefined ? (
                            <div className="flex items-start justify-between gap-3">
                                <div className="min-w-0 flex-1 break-words">
                                    {header}
                                </div>
                                {actions !== undefined && (
                                    <div
                                        className={cn(
                                            'flex shrink-0 items-center gap-1',
                                            actionsClassName,
                                        )}
                                    >
                                        {actions}
                                    </div>
                                )}
                            </div>
                        ) : (
                            actions !== undefined && (
                                <div
                                    className={cn(
                                        'flex flex-wrap items-center justify-end gap-1',
                                        actionsClassName,
                                    )}
                                >
                                    {actions}
                                </div>
                            )
                        )}

                        {content !== undefined && (
                            <div className="min-w-0 break-words">{content}</div>
                        )}
                    </article>
                );
            })}
        </div>
    );
}
