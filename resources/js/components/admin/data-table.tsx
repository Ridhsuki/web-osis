import type { Key, ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type DataTableAlign = 'left' | 'center' | 'right';

export type DataTableColumn<T> = {
    id: string;
    header: ReactNode;
    align?: DataTableAlign;
    headerClassName?: string;
    cellClassName?: string;
    cell: (row: T) => ReactNode;
};

export type DataTableProps<T> = {
    columns: DataTableColumn<T>[];
    data: T[];
    getRowKey: (row: T) => Key;
    emptyState?: ReactNode;
    caption?: string;
    rowTestId?: string;
    wrapperClassName?: string;
    tableClassName?: string;
    bodyClassName?: string;
    'data-test'?: string;
};

const ALIGN_CLASS_MAP: Record<DataTableAlign, string> = {
    left: 'text-left',
    center: 'text-center',
    right: 'text-right',
};

/**
 * Composable semantic data table for desktop Admin views (`md:block` by default).
 * Modules supply column definitions and custom cell renderers while sharing
 * consistent header styling, row dividers, and responsive overflow behavior.
 */
export function DataTable<T>({
    columns,
    data,
    getRowKey,
    emptyState,
    caption,
    rowTestId,
    wrapperClassName,
    tableClassName,
    bodyClassName,
    'data-test': dataTest,
}: DataTableProps<T>) {
    if (data.length === 0 && emptyState !== undefined) {
        return <>{emptyState}</>;
    }

    return (
        <div
            data-test={dataTest}
            className={cn('hidden overflow-x-auto md:block', wrapperClassName)}
        >
            <table
                className={cn(
                    'w-full border-collapse text-left',
                    tableClassName,
                )}
            >
                {caption !== undefined && caption !== '' && (
                    <caption className="sr-only">{caption}</caption>
                )}
                <thead>
                    <tr className="border-b border-slate-100 bg-slate-50/80 text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                        {columns.map((column) => (
                            <th
                                key={column.id}
                                scope="col"
                                className={cn(
                                    'px-6 py-3.5',
                                    column.align
                                        ? ALIGN_CLASS_MAP[column.align]
                                        : undefined,
                                    column.headerClassName,
                                )}
                            >
                                {column.header}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody
                    className={cn(
                        'divide-y divide-slate-100 text-sm',
                        bodyClassName,
                    )}
                >
                    {data.map((row) => (
                        <tr
                            key={getRowKey(row)}
                            data-test={rowTestId}
                            className="transition-colors hover:bg-slate-50/70"
                        >
                            {columns.map((column) => (
                                <td
                                    key={column.id}
                                    className={cn(
                                        'px-6 py-4',
                                        column.align
                                            ? ALIGN_CLASS_MAP[column.align]
                                            : undefined,
                                        column.cellClassName,
                                    )}
                                >
                                    {column.cell(row)}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
