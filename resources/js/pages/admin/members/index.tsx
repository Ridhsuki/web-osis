import { router, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    Filter,
    ImageOff,
    Pencil,
    Plus,
    RotateCcw,
    Search,
    Trash2,
    Users,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useCallback, useEffect, useRef, useState } from 'react';
import {
    destroy,
    index,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/MemberController';
import {
    ConfirmDialog,
    DataTable,
    EmptyState,
    FormErrorSummary,
    ImageUploadField,
    MobileCardList,
    Pagination,
    ProcessingButton,
} from '@/components/admin';
import type { DataTableColumn, PaginationMeta } from '@/components/admin';
import InputError, { getFieldErrorProps } from '@/components/input-error';
import SeoHead from '@/components/seo-head';
import SmartImage from '@/components/smart-image';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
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
import { useDialogReturnFocus } from '@/hooks/use-dialog-return-focus';
import {
    createAdminRequestErrorHandlers,
    notifyAdminNetworkError,
} from '@/lib/admin-toast';
import { cn } from '@/lib/utils';

type MemberGender = 'male' | 'female';

type AdminMember = {
    id: number;
    division_id: number;
    division_name: string;
    name: string;
    gender: MemberGender;
    gender_label: string;
    photo_url: string;
    has_photo: boolean;
    vision_mission: string;
};

type DivisionOption = {
    id: number;
    name: string;
};

type GenderOption = {
    value: MemberGender;
    label: string;
};

type MemberFilters = {
    division_id: number | null;
    q: string | null;
};

type AdminMembersProps = {
    members: AdminMember[];
    divisions: DivisionOption[];
    genders: GenderOption[];
    filters: MemberFilters;
    pagination: PaginationMeta;
    total_members: number;
};

type MemberFormData = {
    name: string;
    division_id: string;
    gender: MemberGender;
    vision_mission: string;
    photo_path: File | null;
    remove_photo: boolean;
};

const SEARCH_MAX_LENGTH = 100;
const SEARCH_DEBOUNCE_MS = 350;

const MEMBER_FIELD_LABELS: Record<string, string> = {
    photo_path: 'Foto Profil',
    name: 'Nama Lengkap',
    division_id: 'Divisi',
    gender: 'Jenis Kelamin',
    vision_mission: 'Visi & Misi',
};

function buildQuery(filters: MemberFilters): Record<string, string> {
    const query: Record<string, string> = {};

    if (filters.division_id !== null) {
        query.division_id = String(filters.division_id);
    }

    if (filters.q !== null && filters.q !== '') {
        query.q = filters.q;
    }

    return query;
}

export default function AdminMembersIndex({
    members,
    divisions,
    genders,
    filters,
    pagination,
    total_members,
}: AdminMembersProps) {
    const [formModalOpen, setFormModalOpen] = useState(false);
    const [editingMember, setEditingMember] = useState<AdminMember | null>(
        null,
    );
    const [deletingMember, setDeletingMember] = useState<AdminMember | null>(
        null,
    );
    const [searchTerm, setSearchTerm] = useState(filters.q ?? '');
    const [isFiltering, setIsFiltering] = useState(false);

    const submittedQueryRef = useRef<string | null>(filters.q ?? null);
    const pendingVisitsRef = useRef(0);
    const pendingQueryRef = useRef<string | null>(null);
    const createButtonRef = useRef<HTMLButtonElement | null>(null);
    const formDialogFocus = useDialogReturnFocus({
        fallbackRef: createButtonRef,
    });
    const deleteDialogFocus = useDialogReturnFocus({
        fallbackRef: createButtonRef,
    });

    const defaultDivisionId =
        divisions.length > 0 ? String(divisions[0].id) : '';
    const defaultGender: MemberGender = genders[0]?.value ?? 'male';

    const form = useForm<MemberFormData>({
        name: '',
        division_id: defaultDivisionId,
        gender: defaultGender,
        vision_mission: '',
        photo_path: null,
        remove_photo: false,
    });

    const deleteForm = useForm<Record<string, never>>({});

    const { division_id, q } = filters;
    const hasActiveFilters = division_id !== null || q !== null;
    const hasDivisions = divisions.length > 0;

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

    const handleFilterFailure = useCallback((): void => {
        notifyAdminNetworkError(
            'Gagal memuat daftar anggota. Silakan coba lagi.',
        );
    }, []);

    const applyFilters = useCallback(
        (overrides: Partial<MemberFilters>): void => {
            const next: MemberFilters = {
                division_id,
                q,
                ...overrides,
            };
            const query = buildQuery(next);
            const serializedQuery = JSON.stringify(query);

            if (
                serializedQuery ===
                JSON.stringify(
                    buildQuery({
                        division_id,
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
                onHttpException: handleFilterFailure,
                onNetworkError: handleFilterFailure,
            });
        },
        [division_id, q, beginFiltering, finishFiltering, handleFilterFailure],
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
                onHttpException: handleFilterFailure,
                onNetworkError: handleFilterFailure,
            },
        );
    };

    const openCreateModal = (trigger?: HTMLElement | null): void => {
        formDialogFocus.captureTrigger(trigger);
        setEditingMember(null);
        form.setData({
            name: '',
            division_id: defaultDivisionId,
            gender: defaultGender,
            vision_mission: '',
            photo_path: null,
            remove_photo: false,
        });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const openEditModal = (
        member: AdminMember,
        trigger?: HTMLElement | null,
    ): void => {
        formDialogFocus.captureTrigger(trigger);
        setEditingMember(member);
        form.setData({
            name: member.name,
            division_id: String(member.division_id),
            gender: member.gender,
            vision_mission: member.vision_mission,
            photo_path: null,
            remove_photo: false,
        });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const closeFormModal = (): void => {
        if (form.processing) {
            return;
        }

        setFormModalOpen(false);
        setEditingMember(null);
        form.setData('photo_path', null);
        form.clearErrors();
    };

    const handleFileChange = (selectedFile: File | null): void => {
        form.clearErrors('photo_path');

        if (selectedFile === null) {
            form.setData('photo_path', null);

            return;
        }

        form.setData((previous) => ({
            ...previous,
            photo_path: selectedFile,
            remove_photo: false,
        }));
    };

    const handleStageRemovePhoto = (): void => {
        form.clearErrors('photo_path');
        form.setData((previous) => ({
            ...previous,
            photo_path: null,
            remove_photo: true,
        }));
    };

    const handleCancelRemovePhoto = (): void => {
        form.setData('remove_photo', false);
    };

    const handleFormSubmit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        const targetUrl =
            editingMember !== null
                ? update.form(editingMember.id).action
                : store.url();

        form.post(targetUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setFormModalOpen(false);
                setEditingMember(null);
                form.setData({
                    name: '',
                    division_id: defaultDivisionId,
                    gender: defaultGender,
                    vision_mission: '',
                    photo_path: null,
                    remove_photo: false,
                });
            },
            ...createAdminRequestErrorHandlers({
                validationMessage:
                    'Gagal menyimpan data anggota. Periksa kembali isian formulir.',
                serverErrorMessage:
                    'Terjadi kesalahan server saat menyimpan anggota.',
            }),
        });
    };

    const openDeleteDialog = (
        member: AdminMember,
        trigger?: HTMLElement | null,
    ): void => {
        deleteDialogFocus.captureTrigger(trigger);
        deleteForm.clearErrors();
        setDeletingMember(member);
    };

    const closeDeleteDialog = (): void => {
        if (deleteForm.processing) {
            return;
        }

        setDeletingMember(null);
        deleteForm.clearErrors();
    };

    const handleDeleteConfirm = (): void => {
        if (deletingMember === null) {
            return;
        }

        deleteForm.delete(destroy.url(deletingMember.id), {
            preserveScroll: true,
            onSuccess: () => {
                setDeletingMember(null);
                deleteForm.clearErrors();
            },
            ...createAdminRequestErrorHandlers({
                serverErrorMessage:
                    'Terjadi kesalahan server saat menghapus anggota.',
            }),
        });
    };

    let photoStatusText = 'Menggunakan placeholder bawaan (foto opsional).';
    if (form.data.photo_path !== null) {
        photoStatusText = `Preview foto baru: ${form.data.photo_path.name} (belum disimpan).`;
    } else if (editingMember !== null && form.data.remove_photo) {
        photoStatusText =
            'Foto akan dihapus saat perubahan disimpan dan kembali ke placeholder bawaan.';
    } else if (editingMember !== null && editingMember.has_photo) {
        photoStatusText = 'Menggunakan foto profil tersimpan saat ini.';
    }

    const columns: DataTableColumn<AdminMember>[] = [
        {
            id: 'member',
            header: 'Anggota',
            cell: (member) => (
                <div className="flex items-center gap-3">
                    <SmartImage
                        src={member.photo_url}
                        alt={`Foto ${member.name}`}
                        className="size-10 shrink-0 rounded-xl object-cover object-top"
                    />
                    <span className="font-semibold text-slate-900">
                        {member.name}
                    </span>
                </div>
            ),
        },
        {
            id: 'division',
            header: 'Divisi',
            cell: (member) => (
                <Badge
                    variant="outline"
                    className="rounded-full border-blue-200 bg-brand-soft px-3 py-1 text-xs font-semibold text-brand"
                >
                    {member.division_name}
                </Badge>
            ),
        },
        {
            id: 'gender',
            header: 'Kategori',
            cellClassName: 'text-xs font-semibold text-slate-700',
            cell: (member) => member.gender_label,
        },
        {
            id: 'vision_mission',
            header: 'Visi & Misi',
            cellClassName: 'max-w-xs truncate text-xs text-slate-500',
            cell: (member) => member.vision_mission,
        },
        {
            id: 'actions',
            header: 'Aksi',
            align: 'right',
            cell: (member) => (
                <div className="inline-flex items-center gap-1.5">
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={(event) =>
                            openEditModal(member, event.currentTarget)
                        }
                        aria-label={`Ubah ${member.name}`}
                        className="rounded-full text-xs font-semibold text-slate-600 hover:bg-brand-soft hover:text-brand focus-visible:ring-brand/40"
                    >
                        <Pencil className="size-3.5" aria-hidden="true" />
                        Ubah
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={(event) =>
                            openDeleteDialog(member, event.currentTarget)
                        }
                        aria-label={`Hapus ${member.name}`}
                        className="rounded-full text-xs font-semibold text-red-600 hover:bg-red-50 hover:text-red-700 focus-visible:ring-red-200"
                    >
                        <Trash2 className="size-3.5" aria-hidden="true" />
                        Hapus
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <>
            <SeoHead title="Anggota" />

            <div className="flex flex-col gap-6">
                <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-semibold text-brand">
                            Direktori Pengurus
                        </p>
                        <h1 className="mt-1 font-display text-xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                            Kelola Anggota
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                            Kelola profil anggota OSIS, unggah foto resmi,
                            penempatan divisi, kategori Ikhwan/Akhwat, serta
                            visi dan misi.
                        </p>
                    </div>

                    <Button
                        ref={createButtonRef}
                        type="button"
                        onClick={(event) =>
                            openCreateModal(event.currentTarget)
                        }
                        data-test="add-member-button"
                        className="h-auto w-full rounded-full bg-brand px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-hover focus-visible:ring-brand/40 sm:w-auto"
                    >
                        <Plus className="size-4" aria-hidden="true" />
                        Tambah Anggota
                    </Button>
                </header>

                <section
                    aria-labelledby="admin-members-list-heading"
                    className="overflow-hidden rounded-3xl border border-slate-200/70 bg-white"
                >
                    <div className="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:px-6 sm:py-5">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2
                                    id="admin-members-list-heading"
                                    className="font-display text-base font-bold text-slate-900 sm:text-lg"
                                >
                                    Daftar Anggota Organisasi
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-500">
                                    Cari berdasarkan nama atau visi &amp; misi,
                                    lalu saring menurut divisi.
                                </p>
                            </div>

                            <div className="flex items-center gap-2">
                                {isFiltering && (
                                    <span
                                        role="status"
                                        aria-live="polite"
                                        className="inline-flex items-center gap-1.5 text-xs font-semibold text-brand"
                                    >
                                        <Spinner
                                            className="size-3.5 motion-reduce:animate-none"
                                            aria-hidden="true"
                                        />
                                        Memuat...
                                    </span>
                                )}
                                <Badge
                                    variant="outline"
                                    className="rounded-full border-blue-200 bg-brand-soft px-3 py-1 text-xs font-semibold text-brand"
                                >
                                    {pagination.total} Anggota
                                </Badge>
                            </div>
                        </div>

                        <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                            <form
                                role="search"
                                onSubmit={handleSearchSubmit}
                                className="relative flex-1"
                            >
                                <label
                                    htmlFor="admin-member-search"
                                    className="sr-only"
                                >
                                    Cari anggota berdasarkan nama atau visi misi
                                </label>
                                <Search
                                    aria-hidden="true"
                                    className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-500"
                                />
                                <Input
                                    id="admin-member-search"
                                    type="search"
                                    maxLength={SEARCH_MAX_LENGTH}
                                    value={searchTerm}
                                    onChange={(event) =>
                                        setSearchTerm(event.target.value)
                                    }
                                    placeholder="Cari nama atau visi & misi anggota..."
                                    autoComplete="off"
                                    data-test="member-search-input"
                                    className="h-11 rounded-full border-slate-200 bg-slate-50/70 pr-4 pl-10 text-xs placeholder:text-slate-600 focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30 sm:text-sm"
                                />
                            </form>

                            <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <div className="flex items-center gap-2">
                                    <Filter
                                        aria-hidden="true"
                                        className="hidden size-4 shrink-0 text-slate-400 sm:block"
                                    />
                                    <Select
                                        value={
                                            division_id !== null
                                                ? String(division_id)
                                                : 'all'
                                        }
                                        onValueChange={(value) =>
                                            applyFilters({
                                                division_id:
                                                    value === 'all'
                                                        ? null
                                                        : Number(value),
                                            })
                                        }
                                    >
                                        <SelectTrigger
                                            aria-label="Filter berdasarkan divisi"
                                            data-test="member-division-filter"
                                            className="h-11 w-full rounded-full border-slate-200 bg-slate-50/70 px-4 text-xs font-medium text-slate-700 focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30 sm:w-64"
                                        >
                                            <SelectValue placeholder="Semua Divisi" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">
                                                Semua Divisi ({total_members})
                                            </SelectItem>
                                            {divisions.map((division) => (
                                                <SelectItem
                                                    key={division.id}
                                                    value={String(division.id)}
                                                >
                                                    {division.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                {hasActiveFilters && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={handleResetFilters}
                                        data-test="reset-member-filters-button"
                                        className="h-11 rounded-full border-slate-200 px-4 text-xs font-semibold text-slate-700 hover:border-brand hover:text-brand"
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

                    {total_members === 0 ? (
                        <EmptyState
                            icon={Users}
                            data-test="members-empty-state"
                            title="Belum ada data anggota"
                            description="Tambahkan anggota pertama untuk menampilkan daftar pengurus OSIS pada website publik."
                            action={
                                <Button
                                    type="button"
                                    onClick={(event) =>
                                        openCreateModal(event.currentTarget)
                                    }
                                    className="h-auto rounded-full bg-brand px-5 py-2.5 text-xs font-semibold text-white hover:bg-brand-hover focus-visible:ring-brand/40"
                                >
                                    <Plus
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                    Tambah Anggota Pertama
                                </Button>
                            }
                        />
                    ) : members.length === 0 ? (
                        <EmptyState
                            icon={Search}
                            tone="muted"
                            data-test="members-filtered-empty-state"
                            title="Tidak ada anggota yang sesuai"
                            description="Coba ubah kata kunci pencarian atau pilih divisi lain untuk melihat data anggota."
                            action={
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
                            }
                        />
                    ) : (
                        <div
                            aria-busy={isFiltering}
                            className={cn(
                                'transition-opacity motion-reduce:transition-none',
                                isFiltering && 'opacity-60',
                            )}
                        >
                            <MobileCardList
                                items={members}
                                getItemKey={(member) => member.id}
                                itemTestId="member-mobile-card"
                                renderHeader={(member) => (
                                    <div className="flex min-w-0 items-center gap-3">
                                        <SmartImage
                                            src={member.photo_url}
                                            alt={`Foto ${member.name}`}
                                            className="size-11 shrink-0 rounded-2xl object-cover object-top"
                                        />
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-semibold text-slate-900">
                                                {member.name}
                                            </p>
                                            <div className="mt-1 flex flex-wrap items-center gap-1.5">
                                                <span className="max-w-44 truncate rounded-full bg-brand-soft px-2.5 py-0.5 text-[10px] font-semibold text-brand">
                                                    {member.division_name}
                                                </span>
                                                <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">
                                                    {member.gender_label}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                )}
                                renderContent={(member) => (
                                    <p className="line-clamp-2 text-xs leading-relaxed text-slate-500">
                                        {member.vision_mission}
                                    </p>
                                )}
                                renderActions={(member) => (
                                    <>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            onClick={(event) =>
                                                openEditModal(
                                                    member,
                                                    event.currentTarget,
                                                )
                                            }
                                            aria-label={`Ubah ${member.name}`}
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
                                            onClick={(event) =>
                                                openDeleteDialog(
                                                    member,
                                                    event.currentTarget,
                                                )
                                            }
                                            aria-label={`Hapus ${member.name}`}
                                            className="rounded-full text-slate-600 hover:bg-red-50 hover:text-red-600 focus-visible:ring-red-200"
                                        >
                                            <Trash2
                                                className="size-4"
                                                aria-hidden="true"
                                            />
                                        </Button>
                                    </>
                                )}
                            />

                            <DataTable
                                columns={columns}
                                data={members}
                                getRowKey={(member) => member.id}
                                rowTestId="member-table-row"
                                caption="Daftar Anggota Organisasi"
                            />

                            <Pagination
                                pagination={pagination}
                                itemLabel="anggota"
                                ariaLabel="Navigasi halaman daftar anggota"
                            />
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
                    onCloseAutoFocus={formDialogFocus.onCloseAutoFocus}
                    onEscapeKeyDown={(event) => {
                        if (form.processing) {
                            event.preventDefault();
                        }
                    }}
                    className="max-h-[90vh] overflow-y-auto rounded-3xl border-slate-200 bg-white p-6 sm:max-w-lg"
                >
                    <DialogHeader>
                        <DialogTitle className="font-display text-lg font-bold text-slate-900">
                            {editingMember !== null
                                ? 'Ubah Profil Anggota'
                                : 'Tambah Anggota Baru'}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-500">
                            {editingMember !== null
                                ? 'Perbarui profil, foto, divisi, atau visi dan misi anggota.'
                                : 'Lengkapi data profil pengurus OSIS beserta foto opsional.'}
                        </DialogDescription>
                    </DialogHeader>

                    {!hasDivisions && (
                        <Alert className="border-amber-200 bg-amber-50 text-amber-900 [&>svg]:text-amber-600">
                            <AlertCircle aria-hidden="true" />
                            <AlertTitle>Divisi belum tersedia</AlertTitle>
                            <AlertDescription className="text-amber-800">
                                Tambahkan minimal satu divisi terlebih dahulu
                                pada menu Divisi sebelum menambahkan anggota.
                            </AlertDescription>
                        </Alert>
                    )}

                    <form onSubmit={handleFormSubmit} className="space-y-4">
                        <FormErrorSummary
                            errors={form.errors}
                            fieldLabels={MEMBER_FIELD_LABELS}
                        />

                        <ImageUploadField
                            id="member-photo-input"
                            name="photo_path"
                            label="Foto Profil"
                            requiredLabel="(Opsional)"
                            value={form.data.photo_path}
                            onChange={handleFileChange}
                            currentImageUrl={
                                editingMember !== null &&
                                !form.data.remove_photo
                                    ? editingMember.photo_url
                                    : null
                            }
                            hasExistingImage={
                                editingMember !== null &&
                                editingMember.has_photo &&
                                !form.data.remove_photo
                            }
                            processing={form.processing}
                            error={form.errors.photo_path}
                            statusText={photoStatusText}
                            previewAlt="Preview foto anggota"
                            previewClassName="size-16 shrink-0 rounded-2xl border border-slate-200 object-cover object-top"
                            uploadButtonLabel="Unggah Foto"
                            replaceButtonLabel="Ganti Foto"
                            previewTestId="member-photo-preview"
                            inputTestId="member-photo-input"
                            uploadButtonTestId="upload-member-photo-button"
                            clearButtonTestId="clear-selected-photo-button"
                            statusTestId="member-photo-status"
                            errorId="member-photo-error"
                            extraActions={
                                <>
                                    {editingMember !== null &&
                                        editingMember.has_photo &&
                                        form.data.photo_path === null &&
                                        !form.data.remove_photo && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                disabled={form.processing}
                                                onClick={handleStageRemovePhoto}
                                                data-test="remove-member-photo-button"
                                                className="h-auto rounded-full px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50 hover:text-red-700"
                                            >
                                                <ImageOff
                                                    className="size-3.5"
                                                    aria-hidden="true"
                                                />
                                                Hapus Foto
                                            </Button>
                                        )}

                                    {editingMember !== null &&
                                        form.data.remove_photo &&
                                        form.data.photo_path === null && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                disabled={form.processing}
                                                onClick={
                                                    handleCancelRemovePhoto
                                                }
                                                data-test="undo-remove-member-photo-button"
                                                className="h-auto rounded-full px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-200/70"
                                            >
                                                Urungkan Hapus Foto
                                            </Button>
                                        )}
                                </>
                            }
                        />

                        <div className="grid gap-1.5">
                            <Label
                                htmlFor="member-name"
                                className="text-xs font-semibold text-slate-700"
                            >
                                Nama Lengkap
                            </Label>
                            <Input
                                id="member-name"
                                name="name"
                                type="text"
                                required
                                maxLength={150}
                                disabled={form.processing}
                                value={form.data.name}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                                placeholder="Nama lengkap anggota"
                                {...getFieldErrorProps(
                                    'member-name-error',
                                    form.errors.name,
                                )}
                                className="h-11 rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                            />
                            <InputError
                                id="member-name-error"
                                message={form.errors.name}
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid grid-cols-1 gap-1.5">
                                <Label
                                    htmlFor="member-division"
                                    className="text-xs font-semibold text-slate-700"
                                >
                                    Divisi
                                </Label>
                                <Select
                                    value={form.data.division_id}
                                    disabled={form.processing || !hasDivisions}
                                    onValueChange={(value) =>
                                        form.setData('division_id', value)
                                    }
                                >
                                    <SelectTrigger
                                        id="member-division"
                                        data-test="member-division-select"
                                        {...getFieldErrorProps(
                                            'member-division-error',
                                            form.errors.division_id,
                                        )}
                                        className="h-11 w-full rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                                    >
                                        <SelectValue placeholder="Pilih divisi" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {divisions.map((division) => (
                                            <SelectItem
                                                key={division.id}
                                                value={String(division.id)}
                                            >
                                                {division.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError
                                    id="member-division-error"
                                    message={form.errors.division_id}
                                />
                            </div>

                            <div className="grid grid-cols-1 gap-1.5">
                                <Label
                                    htmlFor="member-gender"
                                    className="text-xs font-semibold text-slate-700"
                                >
                                    Jenis Kelamin
                                </Label>
                                <Select
                                    value={form.data.gender}
                                    disabled={form.processing}
                                    onValueChange={(value) =>
                                        form.setData(
                                            'gender',
                                            value as MemberGender,
                                        )
                                    }
                                >
                                    <SelectTrigger
                                        id="member-gender"
                                        data-test="member-gender-select"
                                        {...getFieldErrorProps(
                                            'member-gender-error',
                                            form.errors.gender,
                                        )}
                                        className="h-11 w-full rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                                    >
                                        <SelectValue placeholder="Pilih kategori" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {genders.map((option) => (
                                            <SelectItem
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError
                                    id="member-gender-error"
                                    message={form.errors.gender}
                                />
                            </div>
                        </div>

                        <div className="grid gap-1.5">
                            <Label
                                htmlFor="member-vision-mission"
                                className="text-xs font-semibold text-slate-700"
                            >
                                Visi &amp; Misi
                            </Label>
                            <textarea
                                id="member-vision-mission"
                                name="vision_mission"
                                rows={4}
                                required
                                maxLength={5000}
                                disabled={form.processing}
                                value={form.data.vision_mission}
                                onChange={(event) =>
                                    form.setData(
                                        'vision_mission',
                                        event.target.value,
                                    )
                                }
                                placeholder="Tuliskan visi dan misi anggota..."
                                {...getFieldErrorProps(
                                    'member-vision-mission-error',
                                    form.errors.vision_mission,
                                )}
                                className="w-full rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm text-slate-900 transition outline-none placeholder:text-slate-600 focus:border-brand focus:bg-white focus-visible:ring-3 focus-visible:ring-brand/30 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20"
                            />
                            <InputError
                                id="member-vision-mission-error"
                                message={form.errors.vision_mission}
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
                            <ProcessingButton
                                type="submit"
                                processing={form.processing}
                                disabled={!hasDivisions}
                                processingLabel="Menyimpan..."
                                data-test="save-member-button"
                                className="h-auto rounded-full bg-brand px-6 py-2.5 text-xs font-semibold text-white hover:bg-brand-hover focus-visible:ring-brand/40"
                            >
                                {editingMember !== null
                                    ? 'Simpan Perubahan'
                                    : 'Simpan Anggota'}
                            </ProcessingButton>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={deletingMember !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        closeDeleteDialog();
                    }
                }}
                title={
                    deletingMember !== null
                        ? `Hapus Anggota "${deletingMember.name}"?`
                        : 'Hapus Anggota'
                }
                description="Data profil anggota dan foto terkait akan dihapus secara permanen dan tidak dapat dikembalikan."
                confirmLabel="Hapus Anggota"
                processingLabel="Menghapus..."
                processing={deleteForm.processing}
                onConfirm={handleDeleteConfirm}
                onCloseAutoFocus={deleteDialogFocus.onCloseAutoFocus}
                confirmTestId="confirm-delete-member-button"
            />
        </>
    );
}
