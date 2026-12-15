import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Loader2,
    Pencil,
    Plus,
    RotateCcw,
    Search,
    Trash2,
    TrendingDown,
    TrendingUp,
    Wallet,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import {
    destroy,
    index,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/FinanceTransactionController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { formatIndonesianDate } from '@/lib/format-date';
import { formatRupiah, isPositiveWholeRupiah } from '@/lib/format-rupiah';
import { cn } from '@/lib/utils';

type TransactionTypeValue = 'income' | 'expense';

type AdminFinanceTransaction = {
    id: number;
    transaction_date: string;
    transaction_type: TransactionTypeValue;
    transaction_type_label: string;
    category: string;
    description: string;
    amount: string;
};

type FinanceSummaryData = {
    income: string;
    expense: string;
    balance: string;
    is_negative: boolean;
};

type TransactionTypeOption = {
    value: TransactionTypeValue;
    label: string;
};

type FinanceFilters = {
    transaction_type: TransactionTypeValue | null;
    q: string | null;
};

type PaginationLink = {
    label: string;
    url: string | null;
    active: boolean;
};

type FinancePagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
};

type AdminFinanceProps = {
    transactions: AdminFinanceTransaction[];
    summary: FinanceSummaryData;
    categories: Record<TransactionTypeValue, string[]>;
    transaction_types: TransactionTypeOption[];
    filters: FinanceFilters;
    pagination: FinancePagination;
    total_transactions: number;
    default_transaction_date: string;
};

type FinanceFormData = {
    transaction_date: string;
    transaction_type: TransactionTypeValue;
    category: string;
    description: string;
    amount: string;
};

const SEARCH_MAX_LENGTH = 100;
const SEARCH_DEBOUNCE_MS = 350;
const MAX_DESCRIPTION_LENGTH = 5000;

function buildQuery(filters: FinanceFilters): Record<string, string> {
    const query: Record<string, string> = {};

    if (filters.transaction_type !== null) {
        query.transaction_type = filters.transaction_type;
    }

    if (filters.q !== null && filters.q !== '') {
        query.q = filters.q;
    }

    return query;
}

function buildPreservedMutationQuery(
    filters: FinanceFilters,
    currentPage: number,
): Record<string, string | number> {
    const query: Record<string, string | number> = buildQuery(filters);

    if (currentPage > 1) {
        query.page = currentPage;
    }

    return query;
}

function AdminFinancePagination({
    pagination,
}: {
    pagination: FinancePagination;
}) {
    if (pagination.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label="Navigasi halaman daftar transaksi"
            className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 sm:px-6"
        >
            <p className="text-xs text-slate-500">
                Menampilkan{' '}
                <span className="font-semibold text-slate-800">
                    {pagination.from ?? 0}&ndash;{pagination.to ?? 0}
                </span>{' '}
                dari{' '}
                <span className="font-semibold text-slate-800">
                    {pagination.total}
                </span>{' '}
                transaksi
            </p>

            <div className="flex flex-wrap items-center gap-1.5">
                {pagination.links.map((link, itemIndex) => {
                    if (link.url === null) {
                        return (
                            <span
                                key={`${link.label}-${itemIndex}`}
                                aria-hidden="true"
                                className="rounded-full border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-300"
                            >
                                {link.label}
                            </span>
                        );
                    }

                    if (link.active) {
                        return (
                            <span
                                key={`${link.label}-${itemIndex}`}
                                aria-current="page"
                                className="rounded-full bg-brand px-3 py-1.5 text-xs font-semibold text-white shadow-2xs"
                            >
                                {link.label}
                            </span>
                        );
                    }

                    return (
                        <Link
                            key={`${link.label}-${itemIndex}`}
                            href={link.url}
                            preserveScroll
                            className="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition outline-none hover:border-brand hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40"
                        >
                            {link.label}
                        </Link>
                    );
                })}
            </div>
        </nav>
    );
}

export default function AdminFinanceIndex({
    transactions,
    summary,
    categories,
    transaction_types,
    filters,
    pagination,
    total_transactions,
    default_transaction_date,
}: AdminFinanceProps) {
    const [formModalOpen, setFormModalOpen] = useState(false);
    const [editingTransaction, setEditingTransaction] =
        useState<AdminFinanceTransaction | null>(null);
    const [deletingTransaction, setDeletingTransaction] =
        useState<AdminFinanceTransaction | null>(null);
    const [searchTerm, setSearchTerm] = useState(filters.q ?? '');
    const [isFiltering, setIsFiltering] = useState(false);

    const submittedQueryRef = useRef<string | null>(filters.q ?? null);
    const pendingVisitsRef = useRef(0);
    const pendingQueryRef = useRef<string | null>(null);

    const defaultTransactionType: TransactionTypeValue =
        transaction_types[0]?.value ?? 'income';

    const form = useForm<FinanceFormData>({
        transaction_date: default_transaction_date,
        transaction_type: defaultTransactionType,
        category: categories[defaultTransactionType]?.[0] ?? '',
        description: '',
        amount: '',
    });

    const deleteForm = useForm<Record<string, never>>({});

    const { transaction_type, q } = filters;
    const hasActiveFilters = transaction_type !== null || q !== null;
    const availableCategories = categories[form.data.transaction_type] ?? [];

    const beginFiltering = useCallback((serializedQuery: string): void => {
        pendingQueryRef.current = serializedQuery;
        pendingVisitsRef.current += 1;
        setIsFiltering(true);
    }, []);

    const finishFiltering = useCallback((serializedQuery: string): void => {
        pendingVisitsRef.current = Math.max(0, pendingVisitsRef.current - 1);

        if (pendingQueryRef.current === serializedQuery) {
            pendingQueryRef.current = null;
        }

        if (pendingVisitsRef.current === 0) {
            setIsFiltering(false);
        }
    }, []);

    const notifyNetworkError = useCallback((): void => {
        toast.error('Gagal memuat catatan transaksi. Silakan coba lagi.');
    }, []);

    const applyFilters = useCallback(
        (overrides: Partial<FinanceFilters>): void => {
            const next: FinanceFilters = {
                transaction_type,
                q,
                ...overrides,
            };
            const query = buildQuery(next);
            const serializedQuery = JSON.stringify(query);

            if (
                serializedQuery ===
                JSON.stringify(
                    buildQuery({
                        transaction_type,
                        q,
                    }),
                )
            ) {
                return;
            }

            if (serializedQuery === pendingQueryRef.current) {
                return;
            }

            submittedQueryRef.current = next.q;
            beginFiltering(serializedQuery);

            router.get(index.url(), query, {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => finishFiltering(serializedQuery),
                onHttpException: notifyNetworkError,
                onNetworkError: notifyNetworkError,
            });
        },
        [
            transaction_type,
            q,
            beginFiltering,
            finishFiltering,
            notifyNetworkError,
        ],
    );

    useEffect(() => {
        const normalizedQuery = filters.q ?? null;

        if (normalizedQuery === submittedQueryRef.current) {
            return;
        }

        submittedQueryRef.current = normalizedQuery;
        setSearchTerm(normalizedQuery ?? '');
    }, [filters.q]);

    useEffect(() => {
        const normalized = searchTerm.trim().slice(0, SEARCH_MAX_LENGTH);

        if (normalized === (q ?? '')) {
            return;
        }

        const timeout = window.setTimeout(() => {
            applyFilters({ q: normalized === '' ? null : normalized });
        }, SEARCH_DEBOUNCE_MS);

        return () => window.clearTimeout(timeout);
    }, [searchTerm, q, applyFilters]);

    const handleSearchSubmit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();
        const normalized = searchTerm.trim().slice(0, SEARCH_MAX_LENGTH);

        applyFilters({ q: normalized === '' ? null : normalized });
    };

    const handleResetFilters = (): void => {
        if (!hasActiveFilters) {
            return;
        }

        submittedQueryRef.current = null;
        setSearchTerm('');
        beginFiltering('{}');

        router.get(
            index.url(),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => finishFiltering('{}'),
                onHttpException: notifyNetworkError,
                onNetworkError: notifyNetworkError,
            },
        );
    };

    const openCreateModal = (): void => {
        setEditingTransaction(null);
        form.setData({
            transaction_date: default_transaction_date,
            transaction_type: defaultTransactionType,
            category: categories[defaultTransactionType]?.[0] ?? '',
            description: '',
            amount: '',
        });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const openEditModal = (transaction: AdminFinanceTransaction): void => {
        setEditingTransaction(transaction);
        form.setData({
            transaction_date: transaction.transaction_date,
            transaction_type: transaction.transaction_type,
            category: transaction.category,
            description: transaction.description,
            amount: transaction.amount,
        });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const closeFormModal = (): void => {
        if (form.processing) {
            return;
        }

        setFormModalOpen(false);
        setEditingTransaction(null);
        form.clearErrors();
    };

    const handleTransactionTypeChange = (
        nextType: TransactionTypeValue,
    ): void => {
        const nextCategories = categories[nextType] ?? [];

        form.clearErrors('transaction_type', 'category');
        form.setData((previous) => ({
            ...previous,
            transaction_type: nextType,
            category: nextCategories.includes(previous.category)
                ? previous.category
                : '',
        }));
    };

    const handleFormSubmit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        const mutationQuery = buildPreservedMutationQuery(
            filters,
            pagination.current_page,
        );

        if (editingTransaction !== null) {
            form.put(
                update.url(editingTransaction.id, { query: mutationQuery }),
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setFormModalOpen(false);
                        setEditingTransaction(null);
                        form.clearErrors();
                    },
                    onError: () => {
                        toast.error(
                            'Gagal menyimpan perubahan transaksi. Periksa kembali isian formulir.',
                        );
                    },
                    onHttpException: () => {
                        toast.error(
                            'Terjadi kesalahan server saat menyimpan transaksi.',
                        );
                    },
                    onNetworkError: () => {
                        toast.error('Koneksi terganggu. Silakan coba lagi.');
                    },
                },
            );

            return;
        }

        form.post(store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                setFormModalOpen(false);
                setEditingTransaction(null);
                form.setData({
                    transaction_date: default_transaction_date,
                    transaction_type: defaultTransactionType,
                    category: categories[defaultTransactionType]?.[0] ?? '',
                    description: '',
                    amount: '',
                });
            },
            onError: () => {
                toast.error(
                    'Gagal mencatat transaksi. Periksa kembali isian formulir.',
                );
            },
            onHttpException: () => {
                toast.error(
                    'Terjadi kesalahan server saat menyimpan transaksi.',
                );
            },
            onNetworkError: () => {
                toast.error('Koneksi terganggu. Silakan coba lagi.');
            },
        });
    };

    const openDeleteDialog = (transaction: AdminFinanceTransaction): void => {
        deleteForm.clearErrors();
        setDeletingTransaction(transaction);
    };

    const closeDeleteDialog = (): void => {
        if (deleteForm.processing) {
            return;
        }

        setDeletingTransaction(null);
        deleteForm.clearErrors();
    };

    const handleDeleteConfirm = (): void => {
        if (deletingTransaction === null) {
            return;
        }

        const mutationQuery = buildPreservedMutationQuery(
            filters,
            pagination.current_page,
        );

        deleteForm.delete(
            destroy.url(deletingTransaction.id, { query: mutationQuery }),
            {
                preserveScroll: true,
                onSuccess: () => {
                    setDeletingTransaction(null);
                    deleteForm.clearErrors();
                },
                onHttpException: () => {
                    toast.error(
                        'Terjadi kesalahan server saat menghapus transaksi.',
                    );
                },
                onNetworkError: () => {
                    toast.error('Koneksi terganggu. Silakan coba lagi.');
                },
            },
        );
    };

    const summaryScopeText = hasActiveFilters
        ? 'Berdasarkan hasil filter aktif'
        : 'Seluruh catatan kas OSIS';

    return (
        <>
            <Head title="Dana OSIS" />

            <div className="flex flex-col gap-6">
                <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-semibold text-brand">
                            Arsip Internal Bendahara
                        </p>
                        <h1 className="mt-1 font-display text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                            Dana OSIS
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                            Catat pemasukan dan pengeluaran kas OSIS, pantau
                            saldo, serta saring riwayat transaksi berdasarkan
                            jenis atau keterangan. Data ini bersifat internal
                            dan hanya tampil di panel admin.
                        </p>
                    </div>

                    <Button
                        type="button"
                        onClick={openCreateModal}
                        data-test="add-transaction-button"
                        className="h-auto w-full rounded-full bg-brand px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-hover focus-visible:ring-brand/40 sm:w-auto"
                    >
                        <Plus className="size-4" aria-hidden="true" />
                        Catat Transaksi
                    </Button>
                </header>

                <section aria-labelledby="finance-summary-heading">
                    <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h2
                            id="finance-summary-heading"
                            className="text-xs font-bold tracking-wider text-slate-500 uppercase"
                        >
                            Ringkasan Kas
                        </h2>
                        <Badge
                            variant="outline"
                            data-test="summary-scope-badge"
                            className={cn(
                                'rounded-full px-3 py-0.5 text-[11px] font-semibold',
                                hasActiveFilters
                                    ? 'border-blue-200 bg-brand-soft text-brand'
                                    : 'border-slate-200 bg-white text-slate-600',
                            )}
                        >
                            {hasActiveFilters
                                ? 'Ringkasan sesuai filter aktif'
                                : 'Ringkasan keseluruhan kas'}
                        </Badge>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-3 sm:gap-5">
                        <div
                            data-test="summary-income-card"
                            className="rounded-3xl border border-slate-200/70 bg-white p-5 sm:p-6"
                        >
                            <div className="mb-3 flex items-center justify-between gap-3">
                                <span className="text-xs font-semibold text-slate-500">
                                    Total Pemasukan
                                </span>
                                <span className="flex size-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                    <TrendingUp
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                </span>
                            </div>
                            <p
                                data-test="summary-income-value"
                                className="font-display text-xl font-extrabold break-words text-emerald-600 sm:text-2xl"
                            >
                                {formatRupiah(summary.income)}
                            </p>
                            <p className="mt-1 text-[11px] text-slate-400">
                                {summaryScopeText}
                            </p>
                        </div>

                        <div
                            data-test="summary-expense-card"
                            className="rounded-3xl border border-slate-200/70 bg-white p-5 sm:p-6"
                        >
                            <div className="mb-3 flex items-center justify-between gap-3">
                                <span className="text-xs font-semibold text-slate-500">
                                    Total Pengeluaran
                                </span>
                                <span className="flex size-9 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                                    <TrendingDown
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                </span>
                            </div>
                            <p
                                data-test="summary-expense-value"
                                className="font-display text-xl font-extrabold break-words text-rose-600 sm:text-2xl"
                            >
                                {formatRupiah(summary.expense)}
                            </p>
                            <p className="mt-1 text-[11px] text-slate-400">
                                {summaryScopeText}
                            </p>
                        </div>

                        <div
                            data-test="summary-balance-card"
                            className="rounded-3xl bg-slate-900 p-5 text-white sm:p-6"
                        >
                            <div className="mb-3 flex items-center justify-between gap-3">
                                <span className="text-xs font-semibold text-slate-300">
                                    Saldo Kas OSIS
                                </span>
                                <span
                                    className={cn(
                                        'flex size-9 shrink-0 items-center justify-center rounded-xl text-white',
                                        summary.is_negative
                                            ? 'bg-rose-600'
                                            : 'bg-brand',
                                    )}
                                >
                                    <Wallet
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                </span>
                            </div>
                            <p
                                data-test="summary-balance-value"
                                className={cn(
                                    'font-display text-xl font-extrabold break-words sm:text-2xl',
                                    summary.is_negative
                                        ? 'text-rose-400'
                                        : 'text-white',
                                )}
                            >
                                {formatRupiah(summary.balance)}
                            </p>
                            <p
                                className={cn(
                                    'mt-1 text-[11px]',
                                    summary.is_negative
                                        ? 'text-rose-300'
                                        : 'text-slate-400',
                                )}
                            >
                                {summary.is_negative
                                    ? `Saldo negatif (defisit) · ${summaryScopeText}`
                                    : summaryScopeText}
                            </p>
                        </div>
                    </div>
                </section>

                <section
                    aria-labelledby="admin-finance-list-heading"
                    className="overflow-hidden rounded-3xl border border-slate-200/70 bg-white"
                >
                    <div className="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:px-6 sm:py-5">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2
                                    id="admin-finance-list-heading"
                                    className="font-display text-base font-bold text-slate-900 sm:text-lg"
                                >
                                    Catatan Pemasukan &amp; Pengeluaran
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-500">
                                    Diurutkan dari tanggal transaksi terbaru;
                                    cari berdasarkan keterangan atau kategori.
                                </p>
                            </div>

                            <div className="flex items-center gap-2">
                                {isFiltering && (
                                    <span className="inline-flex items-center gap-1.5 text-xs font-semibold text-brand">
                                        <Loader2
                                            className="size-3.5 animate-spin motion-reduce:animate-none"
                                            aria-hidden="true"
                                        />
                                        Memuat...
                                    </span>
                                )}
                                <Badge
                                    variant="outline"
                                    className="rounded-full border-blue-200 bg-brand-soft px-3 py-1 text-xs font-semibold text-brand"
                                >
                                    {pagination.total} Transaksi
                                </Badge>
                            </div>
                        </div>

                        <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                            <div
                                role="group"
                                aria-label="Filter jenis transaksi"
                                className="flex flex-wrap items-center gap-1.5"
                            >
                                <button
                                    type="button"
                                    aria-pressed={transaction_type === null}
                                    data-test="filter-type-all"
                                    onClick={() =>
                                        applyFilters({ transaction_type: null })
                                    }
                                    className={cn(
                                        'rounded-full px-3.5 py-2 text-xs font-semibold transition outline-none focus-visible:ring-3 focus-visible:ring-brand/40',
                                        transaction_type === null
                                            ? 'bg-slate-900 text-white'
                                            : 'border border-slate-200 bg-slate-50/70 text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                                    )}
                                >
                                    Semua
                                </button>
                                {transaction_types.map((option) => {
                                    const isActive =
                                        transaction_type === option.value;

                                    return (
                                        <button
                                            key={option.value}
                                            type="button"
                                            aria-pressed={isActive}
                                            data-test={`filter-type-${option.value}`}
                                            onClick={() =>
                                                applyFilters({
                                                    transaction_type:
                                                        option.value,
                                                })
                                            }
                                            className={cn(
                                                'rounded-full px-3.5 py-2 text-xs font-semibold transition outline-none focus-visible:ring-3 focus-visible:ring-brand/40',
                                                isActive
                                                    ? 'bg-slate-900 text-white'
                                                    : 'border border-slate-200 bg-slate-50/70 text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                                            )}
                                        >
                                            {option.label}
                                        </button>
                                    );
                                })}
                            </div>

                            <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <form
                                    role="search"
                                    onSubmit={handleSearchSubmit}
                                    className="relative flex-1 sm:w-72"
                                >
                                    <label
                                        htmlFor="admin-finance-search"
                                        className="sr-only"
                                    >
                                        Cari transaksi berdasarkan keterangan
                                        atau kategori
                                    </label>
                                    <Search
                                        aria-hidden="true"
                                        className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400"
                                    />
                                    <Input
                                        id="admin-finance-search"
                                        type="search"
                                        maxLength={SEARCH_MAX_LENGTH}
                                        value={searchTerm}
                                        onChange={(event) =>
                                            setSearchTerm(event.target.value)
                                        }
                                        placeholder="Cari keterangan atau kategori..."
                                        autoComplete="off"
                                        data-test="finance-search-input"
                                        className="h-10 rounded-full border-slate-200 bg-slate-50/70 pr-4 pl-10 text-xs focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30 sm:text-sm"
                                    />
                                </form>

                                {hasActiveFilters && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={handleResetFilters}
                                        data-test="reset-finance-filters-button"
                                        className="h-10 rounded-full border-slate-200 px-4 text-xs font-semibold text-slate-700 hover:border-brand hover:text-brand"
                                    >
                                        <RotateCcw
                                            className="size-3.5"
                                            aria-hidden="true"
                                        />
                                        Reset Filter
                                    </Button>
                                )}
                            </div>
                        </div>
                    </div>

                    {total_transactions === 0 ? (
                        <div
                            className="px-6 py-12 text-center sm:py-16"
                            data-test="finance-empty-state"
                        >
                            <span className="mx-auto mb-4 flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                                <Wallet className="size-6" aria-hidden="true" />
                            </span>
                            <h3 className="font-display text-base font-bold text-slate-900">
                                Belum ada catatan transaksi
                            </h3>
                            <p className="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-slate-500 sm:text-sm">
                                Catat transaksi pemasukan atau pengeluaran
                                pertama untuk mulai memantau saldo Dana OSIS.
                            </p>
                            <div className="mt-5">
                                <Button
                                    type="button"
                                    onClick={openCreateModal}
                                    className="h-auto rounded-full bg-brand px-5 py-2.5 text-xs font-semibold text-white hover:bg-brand-hover focus-visible:ring-brand/40"
                                >
                                    <Plus
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                    Catat Transaksi Pertama
                                </Button>
                            </div>
                        </div>
                    ) : transactions.length === 0 ? (
                        <div
                            className="px-6 py-12 text-center sm:py-16"
                            data-test="finance-filtered-empty-state"
                        >
                            <span className="mx-auto mb-4 flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                                <Search className="size-6" aria-hidden="true" />
                            </span>
                            <h3 className="font-display text-base font-bold text-slate-900">
                                Tidak ada transaksi yang sesuai
                            </h3>
                            <p className="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-slate-500 sm:text-sm">
                                Coba ubah kata kunci pencarian atau pilih jenis
                                transaksi lain untuk melihat catatan kas.
                            </p>
                            <div className="mt-5">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={handleResetFilters}
                                    className="h-auto rounded-full border-slate-200 px-5 py-2.5 text-xs font-semibold text-slate-700 hover:border-brand hover:text-brand"
                                >
                                    <RotateCcw
                                        className="size-3.5"
                                        aria-hidden="true"
                                    />
                                    Reset Filter
                                </Button>
                            </div>
                        </div>
                    ) : (
                        <div
                            aria-busy={isFiltering}
                            className={cn(
                                'transition-opacity motion-reduce:transition-none',
                                isFiltering && 'opacity-60',
                            )}
                        >
                            <div className="divide-y divide-slate-100 md:hidden">
                                {transactions.map((transaction) => {
                                    const isIncome =
                                        transaction.transaction_type ===
                                        'income';

                                    return (
                                        <article
                                            key={transaction.id}
                                            data-test="finance-mobile-card"
                                            className="space-y-2.5 p-4"
                                        >
                                            <div className="flex items-start justify-between gap-3">
                                                <div className="min-w-0 space-y-1">
                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                        <span
                                                            className={cn(
                                                                'rounded-full px-2.5 py-0.5 text-[10px] font-bold tracking-wide uppercase',
                                                                isIncome
                                                                    ? 'bg-emerald-50 text-emerald-700'
                                                                    : 'bg-rose-50 text-rose-700',
                                                            )}
                                                        >
                                                            {
                                                                transaction.transaction_type_label
                                                            }
                                                        </span>
                                                        <time
                                                            dateTime={
                                                                transaction.transaction_date
                                                            }
                                                            className="text-[11px] text-slate-500"
                                                        >
                                                            {formatIndonesianDate(
                                                                transaction.transaction_date,
                                                            )}
                                                        </time>
                                                    </div>
                                                    <p className="text-xs font-bold text-slate-900">
                                                        {transaction.category}
                                                    </p>
                                                </div>

                                                <div className="flex shrink-0 items-center gap-1">
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        onClick={() =>
                                                            openEditModal(
                                                                transaction,
                                                            )
                                                        }
                                                        aria-label={`Ubah transaksi ${transaction.category}`}
                                                        className="rounded-full text-slate-600 hover:bg-brand-soft hover:text-brand focus-visible:ring-brand/40"
                                                    >
                                                        <Pencil
                                                            className="size-4"
                                                            aria-hidden="true"
                                                        />
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        onClick={() =>
                                                            openDeleteDialog(
                                                                transaction,
                                                            )
                                                        }
                                                        aria-label={`Hapus transaksi ${transaction.category}`}
                                                        className="rounded-full text-slate-600 hover:bg-red-50 hover:text-red-600 focus-visible:ring-red-200"
                                                    >
                                                        <Trash2
                                                            className="size-4"
                                                            aria-hidden="true"
                                                        />
                                                    </Button>
                                                </div>
                                            </div>

                                            <p className="text-xs leading-relaxed text-slate-600">
                                                {transaction.description}
                                            </p>

                                            <p
                                                className={cn(
                                                    'font-display text-sm font-extrabold',
                                                    isIncome
                                                        ? 'text-emerald-600'
                                                        : 'text-rose-600',
                                                )}
                                            >
                                                {isIncome ? '+ ' : '- '}
                                                {formatRupiah(
                                                    transaction.amount,
                                                )}
                                            </p>
                                        </article>
                                    );
                                })}
                            </div>

                            <div className="hidden overflow-x-auto md:block">
                                <table className="w-full border-collapse text-left">
                                    <thead>
                                        <tr className="border-b border-slate-100 bg-slate-50/80 text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                            <th
                                                scope="col"
                                                className="px-6 py-3.5"
                                            >
                                                Tanggal
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-6 py-3.5"
                                            >
                                                Jenis
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-6 py-3.5"
                                            >
                                                Kategori
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-6 py-3.5"
                                            >
                                                Keterangan
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-6 py-3.5 text-right"
                                            >
                                                Nominal
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-6 py-3.5 text-right"
                                            >
                                                Aksi
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 text-xs">
                                        {transactions.map((transaction) => {
                                            const isIncome =
                                                transaction.transaction_type ===
                                                'income';

                                            return (
                                                <tr
                                                    key={transaction.id}
                                                    data-test="finance-table-row"
                                                    className="transition-colors hover:bg-slate-50/70"
                                                >
                                                    <td className="px-6 py-4 font-medium whitespace-nowrap text-slate-500">
                                                        <time
                                                            dateTime={
                                                                transaction.transaction_date
                                                            }
                                                        >
                                                            {formatIndonesianDate(
                                                                transaction.transaction_date,
                                                            )}
                                                        </time>
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap">
                                                        <span
                                                            className={cn(
                                                                'inline-flex items-center rounded-full px-3 py-1 text-[11px] font-semibold',
                                                                isIncome
                                                                    ? 'bg-emerald-50 text-emerald-700'
                                                                    : 'bg-rose-50 text-rose-700',
                                                            )}
                                                        >
                                                            {
                                                                transaction.transaction_type_label
                                                            }
                                                        </span>
                                                    </td>
                                                    <td className="px-6 py-4 font-semibold whitespace-nowrap text-slate-800">
                                                        {transaction.category}
                                                    </td>
                                                    <td className="max-w-sm px-6 py-4 text-slate-600">
                                                        {
                                                            transaction.description
                                                        }
                                                    </td>
                                                    <td
                                                        className={cn(
                                                            'px-6 py-4 text-right font-display font-bold whitespace-nowrap',
                                                            isIncome
                                                                ? 'text-emerald-600'
                                                                : 'text-rose-600',
                                                        )}
                                                    >
                                                        {isIncome ? '+ ' : '- '}
                                                        {formatRupiah(
                                                            transaction.amount,
                                                        )}
                                                    </td>
                                                    <td className="px-6 py-4 text-right whitespace-nowrap">
                                                        <div className="inline-flex items-center gap-1.5">
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="sm"
                                                                onClick={() =>
                                                                    openEditModal(
                                                                        transaction,
                                                                    )
                                                                }
                                                                aria-label={`Ubah transaksi ${transaction.category}`}
                                                                className="rounded-full text-xs font-semibold text-slate-600 hover:bg-brand-soft hover:text-brand focus-visible:ring-brand/40"
                                                            >
                                                                <Pencil
                                                                    className="size-3.5"
                                                                    aria-hidden="true"
                                                                />
                                                                Ubah
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="sm"
                                                                onClick={() =>
                                                                    openDeleteDialog(
                                                                        transaction,
                                                                    )
                                                                }
                                                                aria-label={`Hapus transaksi ${transaction.category}`}
                                                                className="rounded-full text-xs font-semibold text-red-600 hover:bg-red-50 hover:text-red-700 focus-visible:ring-red-200"
                                                            >
                                                                <Trash2
                                                                    className="size-3.5"
                                                                    aria-hidden="true"
                                                                />
                                                                Hapus
                                                            </Button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>

                            <AdminFinancePagination pagination={pagination} />
                        </div>
                    )}
                </section>
            </div>

            <Dialog
                open={formModalOpen}
                onOpenChange={(open) => {
                    if (!open) {
                        closeFormModal();
                    }
                }}
            >
                <DialogContent
                    showCloseButton={!form.processing}
                    className="max-h-[90vh] overflow-y-auto rounded-3xl border-slate-200 bg-white p-6 sm:max-w-lg"
                >
                    <DialogHeader>
                        <DialogTitle className="font-display text-lg font-bold text-slate-900">
                            {editingTransaction !== null
                                ? 'Ubah Transaksi Dana OSIS'
                                : 'Catat Transaksi Dana OSIS'}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-500">
                            {editingTransaction !== null
                                ? 'Perbarui jenis, tanggal, kategori, nominal Rupiah bulat, atau keterangan transaksi.'
                                : 'Pilih jenis transaksi, tanggal, kategori, nominal Rupiah bulat, dan keterangan.'}
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleFormSubmit} className="space-y-4">
                        <div className="grid gap-1.5">
                            <span className="text-xs font-semibold text-slate-700">
                                Jenis Transaksi
                            </span>
                            <div
                                role="group"
                                aria-label="Pilih jenis transaksi"
                                className="grid grid-cols-2 gap-2.5"
                            >
                                {transaction_types.map((option) => {
                                    const isSelected =
                                        form.data.transaction_type ===
                                        option.value;
                                    const isIncomeOption =
                                        option.value === 'income';

                                    return (
                                        <button
                                            key={option.value}
                                            type="button"
                                            disabled={form.processing}
                                            aria-pressed={isSelected}
                                            data-test={`transaction-type-option-${option.value}`}
                                            onClick={() =>
                                                handleTransactionTypeChange(
                                                    option.value,
                                                )
                                            }
                                            className={cn(
                                                'flex items-center justify-center gap-2 rounded-2xl border py-2.5 text-xs font-semibold transition outline-none focus-visible:ring-3 focus-visible:ring-brand/40',
                                                isSelected
                                                    ? isIncomeOption
                                                        ? 'border-emerald-600 bg-emerald-600 text-white shadow-2xs'
                                                        : 'border-rose-600 bg-rose-600 text-white shadow-2xs'
                                                    : 'border-slate-200 bg-slate-50/70 text-slate-600 hover:bg-slate-100',
                                            )}
                                        >
                                            {isIncomeOption ? (
                                                <TrendingUp
                                                    className="size-4"
                                                    aria-hidden="true"
                                                />
                                            ) : (
                                                <TrendingDown
                                                    className="size-4"
                                                    aria-hidden="true"
                                                />
                                            )}
                                            <span>{option.label}</span>
                                        </button>
                                    );
                                })}
                            </div>
                            <InputError
                                id="finance-transaction-type-error"
                                message={form.errors.transaction_type}
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid gap-1.5">
                                <Label
                                    htmlFor="finance-transaction-date"
                                    className="text-xs font-semibold text-slate-700"
                                >
                                    Tanggal Transaksi
                                </Label>
                                <Input
                                    id="finance-transaction-date"
                                    name="transaction_date"
                                    type="date"
                                    required
                                    disabled={form.processing}
                                    value={form.data.transaction_date}
                                    onChange={(event) =>
                                        form.setData(
                                            'transaction_date',
                                            event.target.value,
                                        )
                                    }
                                    aria-invalid={
                                        form.errors.transaction_date
                                            ? true
                                            : undefined
                                    }
                                    aria-describedby={
                                        form.errors.transaction_date
                                            ? 'finance-transaction-date-error'
                                            : undefined
                                    }
                                    className="h-11 rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                                />
                                <InputError
                                    id="finance-transaction-date-error"
                                    message={form.errors.transaction_date}
                                />
                            </div>

                            <div className="grid gap-1.5">
                                <Label
                                    htmlFor="finance-category"
                                    className="text-xs font-semibold text-slate-700"
                                >
                                    Kategori
                                </Label>
                                <Select
                                    value={form.data.category}
                                    disabled={form.processing}
                                    onValueChange={(value) => {
                                        form.clearErrors('category');
                                        form.setData('category', value);
                                    }}
                                >
                                    <SelectTrigger
                                        id="finance-category"
                                        data-test="finance-category-select"
                                        aria-invalid={
                                            form.errors.category
                                                ? true
                                                : undefined
                                        }
                                        aria-describedby={
                                            form.errors.category
                                                ? 'finance-category-error'
                                                : undefined
                                        }
                                        className="h-11 rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                                    >
                                        <SelectValue placeholder="Pilih kategori..." />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {availableCategories.map((category) => (
                                            <SelectItem
                                                key={category}
                                                value={category}
                                            >
                                                {category}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError
                                    id="finance-category-error"
                                    message={form.errors.category}
                                />
                            </div>
                        </div>

                        <div className="grid gap-1.5">
                            <Label
                                htmlFor="finance-amount"
                                className="text-xs font-semibold text-slate-700"
                            >
                                Nominal (Rupiah Bulat)
                            </Label>
                            <Input
                                id="finance-amount"
                                name="amount"
                                type="text"
                                inputMode="numeric"
                                required
                                disabled={form.processing}
                                value={form.data.amount}
                                onChange={(event) => {
                                    form.clearErrors('amount');
                                    form.setData('amount', event.target.value);
                                }}
                                placeholder="Contoh: 500000"
                                autoComplete="off"
                                aria-invalid={
                                    form.errors.amount ? true : undefined
                                }
                                aria-describedby={
                                    form.errors.amount
                                        ? 'finance-amount-error'
                                        : 'finance-amount-help'
                                }
                                className="h-11 rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm font-semibold text-slate-900 focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                            />
                            <p
                                id="finance-amount-help"
                                className="text-[11px] text-slate-500"
                            >
                                Masukkan angka bulat positif tanpa tanda titik,
                                koma, atau awalan Rp.
                            </p>
                            {isPositiveWholeRupiah(form.data.amount) && (
                                <p
                                    data-test="finance-amount-preview"
                                    className="text-[11px] font-semibold text-brand"
                                >
                                    Terbaca: {formatRupiah(form.data.amount)}
                                </p>
                            )}
                            <InputError
                                id="finance-amount-error"
                                message={form.errors.amount}
                            />
                        </div>

                        <div className="grid gap-1.5">
                            <Label
                                htmlFor="finance-description"
                                className="text-xs font-semibold text-slate-700"
                            >
                                Keterangan / Rincian Transaksi
                            </Label>
                            <textarea
                                id="finance-description"
                                name="description"
                                rows={3}
                                required
                                maxLength={MAX_DESCRIPTION_LENGTH}
                                disabled={form.processing}
                                value={form.data.description}
                                onChange={(event) =>
                                    form.setData(
                                        'description',
                                        event.target.value,
                                    )
                                }
                                placeholder="Tuliskan rincian sumber pemasukan atau penggunaan dana..."
                                aria-invalid={
                                    form.errors.description ? true : undefined
                                }
                                aria-describedby={
                                    form.errors.description
                                        ? 'finance-description-error'
                                        : undefined
                                }
                                className="w-full rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm text-slate-900 outline-none focus:border-brand focus:bg-white focus:ring-3 focus:ring-brand/30 disabled:cursor-not-allowed disabled:opacity-50"
                            />
                            <InputError
                                id="finance-description-error"
                                message={form.errors.description}
                            />
                        </div>

                        <DialogFooter className="pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                disabled={form.processing}
                                onClick={closeFormModal}
                                className="h-auto rounded-full border-slate-200 px-5 py-2.5 text-xs font-semibold text-slate-700"
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={form.processing}
                                data-test="save-transaction-button"
                                className="h-auto rounded-full bg-brand px-6 py-2.5 text-xs font-semibold text-white hover:bg-brand-hover focus-visible:ring-brand/40"
                            >
                                {form.processing && (
                                    <Spinner
                                        className="size-3.5"
                                        aria-hidden="true"
                                    />
                                )}
                                {form.processing
                                    ? 'Menyimpan...'
                                    : editingTransaction !== null
                                      ? 'Simpan Perubahan'
                                      : 'Simpan Transaksi'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={deletingTransaction !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        closeDeleteDialog();
                    }
                }}
            >
                <DialogContent
                    showCloseButton={!deleteForm.processing}
                    className="rounded-3xl border-slate-200 bg-white p-6 sm:max-w-md"
                >
                    <DialogHeader>
                        <DialogTitle className="font-display text-lg font-bold text-slate-900">
                            Hapus Catatan Transaksi?
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            {deletingTransaction !== null
                                ? `Catatan ${deletingTransaction.transaction_type_label.toLowerCase()} "${deletingTransaction.category}" (${deletingTransaction.description}) sebesar ${formatRupiah(deletingTransaction.amount)} akan dihapus permanen dan ringkasan saldo akan diperbarui.`
                                : 'Catatan transaksi yang dihapus tidak dapat dikembalikan.'}
                        </DialogDescription>
                    </DialogHeader>

                    {deletingTransaction !== null && (
                        <div className="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 text-xs">
                            <div className="flex items-center justify-between gap-2">
                                <span
                                    className={cn(
                                        'rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase',
                                        deletingTransaction.transaction_type ===
                                            'income'
                                            ? 'bg-emerald-50 text-emerald-700'
                                            : 'bg-rose-50 text-rose-700',
                                    )}
                                >
                                    {deletingTransaction.transaction_type_label}
                                </span>
                                <span
                                    className={cn(
                                        'font-display font-bold',
                                        deletingTransaction.transaction_type ===
                                            'income'
                                            ? 'text-emerald-600'
                                            : 'text-rose-600',
                                    )}
                                >
                                    {formatRupiah(deletingTransaction.amount)}
                                </span>
                            </div>
                            <p className="mt-2 font-semibold text-slate-900">
                                {deletingTransaction.category}
                            </p>
                            <p className="mt-1 line-clamp-2 text-slate-600">
                                {deletingTransaction.description}
                            </p>
                        </div>
                    )}

                    <DialogFooter className="pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={deleteForm.processing}
                            onClick={closeDeleteDialog}
                            className="h-auto rounded-full border-slate-200 px-5 py-2.5 text-xs font-semibold text-slate-700"
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={deleteForm.processing}
                            onClick={handleDeleteConfirm}
                            data-test="confirm-delete-transaction-button"
                            className="h-auto rounded-full px-5 py-2.5 text-xs font-semibold"
                        >
                            {deleteForm.processing && (
                                <Spinner
                                    className="size-3.5"
                                    aria-hidden="true"
                                />
                            )}
                            {deleteForm.processing
                                ? 'Menghapus...'
                                : 'Hapus Transaksi'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
