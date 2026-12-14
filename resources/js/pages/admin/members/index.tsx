import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    Filter,
    ImageOff,
    Loader2,
    Pencil,
    Plus,
    RotateCcw,
    Search,
    Trash2,
    Upload,
    Users,
} from 'lucide-react';
import type { ChangeEvent, FormEvent } from 'react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import {
    destroy,
    index,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/MemberController';
import InputError from '@/components/input-error';
import SmartImage, { SMART_IMAGE_FALLBACK } from '@/components/smart-image';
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

type PaginationLink = {
    label: string;
    url: string | null;
    active: boolean;
};

type MemberPagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
};

type AdminMembersProps = {
    members: AdminMember[];
    divisions: DivisionOption[];
    genders: GenderOption[];
    filters: MemberFilters;
    pagination: MemberPagination;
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

function AdminMembersPagination({
    pagination,
}: {
    pagination: MemberPagination;
}) {
    if (pagination.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label="Navigasi halaman daftar anggota"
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
                anggota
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
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);
    const [searchTerm, setSearchTerm] = useState(filters.q ?? '');
    const [isFiltering, setIsFiltering] = useState(false);

    const fileInputRef = useRef<HTMLInputElement | null>(null);
    const submittedQueryRef = useRef<string | null>(filters.q ?? null);
    const pendingVisitsRef = useRef(0);
    const pendingQueryRef = useRef<string | null>(null);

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

    useEffect(() => {
        if (form.data.photo_path === null) {
            setPreviewUrl(null);

            return;
        }

        const objectUrl = URL.createObjectURL(form.data.photo_path);
        setPreviewUrl(objectUrl);

        return () => {
            URL.revokeObjectURL(objectUrl);
        };
    }, [form.data.photo_path]);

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
        toast.error('Gagal memuat daftar anggota. Silakan coba lagi.');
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
                onHttpException: notifyNetworkError,
                onNetworkError: notifyNetworkError,
            });
        },
        [division_id, q, beginFiltering, finishFiltering, notifyNetworkError],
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

    const clearFileInput = (): void => {
        if (fileInputRef.current !== null) {
            fileInputRef.current.value = '';
        }
    };

    const openCreateModal = (): void => {
        clearFileInput();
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

    const openEditModal = (member: AdminMember): void => {
        clearFileInput();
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

        clearFileInput();
        setFormModalOpen(false);
        setEditingMember(null);
        form.setData('photo_path', null);
        form.clearErrors();
    };

    const handleFileChange = (event: ChangeEvent<HTMLInputElement>): void => {
        const selectedFile = event.target.files?.[0] ?? null;

        if (selectedFile === null) {
            return;
        }

        form.clearErrors('photo_path');
        form.setData((previous) => ({
            ...previous,
            photo_path: selectedFile,
            remove_photo: false,
        }));
    };

    const handleClearSelectedFile = (): void => {
        clearFileInput();
        form.clearErrors('photo_path');
        form.setData('photo_path', null);
    };

    const handleStageRemovePhoto = (): void => {
        clearFileInput();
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
                clearFileInput();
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
            onError: () => {
                toast.error(
                    'Gagal menyimpan data anggota. Periksa kembali isian formulir.',
                );
            },
            onHttpException: () => {
                toast.error('Terjadi kesalahan server saat menyimpan anggota.');
            },
            onNetworkError: () => {
                toast.error('Koneksi terganggu. Silakan coba lagi.');
            },
        });
    };

    const openDeleteDialog = (member: AdminMember): void => {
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
            onHttpException: () => {
                toast.error('Terjadi kesalahan server saat menghapus anggota.');
            },
            onNetworkError: () => {
                toast.error('Koneksi terganggu. Silakan coba lagi.');
            },
        });
    };

    const modalPreviewSrc =
        previewUrl !== null
            ? previewUrl
            : editingMember !== null && !form.data.remove_photo
              ? editingMember.photo_url
              : SMART_IMAGE_FALLBACK;

    let photoStatusText = 'Menggunakan placeholder bawaan (foto opsional).';
    if (form.data.photo_path !== null) {
        photoStatusText = `Preview foto baru: ${form.data.photo_path.name} (belum disimpan).`;
    } else if (editingMember !== null && form.data.remove_photo) {
        photoStatusText =
            'Foto akan dihapus saat perubahan disimpan dan kembali ke placeholder bawaan.';
    } else if (editingMember !== null && editingMember.has_photo) {
        photoStatusText = 'Menggunakan foto profil tersimpan saat ini.';
    }

    return (
        <>
            <Head title="Anggota" />

            <div className="flex flex-col gap-6">
                <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-semibold text-brand">
                            Direktori Pengurus
                        </p>
                        <h1 className="mt-1 font-display text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                            Kelola Anggota
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                            Kelola profil anggota OSIS, unggah foto resmi,
                            penempatan divisi, kategori Ikhwan/Akhwat, serta
                            visi dan misi.
                        </p>
                    </div>

                    <Button
                        type="button"
                        onClick={openCreateModal}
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
                                    className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400"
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
                                    className="h-10 rounded-full border-slate-200 bg-slate-50/70 pr-4 pl-10 text-xs focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30 sm:text-sm"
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
                                            className="h-10 w-full rounded-full border-slate-200 bg-slate-50/70 px-4 text-xs font-medium text-slate-700 focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30 sm:w-64"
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

                    {total_members === 0 ? (
                        <div
                            className="px-6 py-12 text-center sm:py-16"
                            data-test="members-empty-state"
                        >
                            <span className="mx-auto mb-4 flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                                <Users className="size-6" aria-hidden="true" />
                            </span>
                            <h3 className="font-display text-base font-bold text-slate-900">
                                Belum ada data anggota
                            </h3>
                            <p className="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-slate-500 sm:text-sm">
                                Tambahkan anggota pertama untuk menampilkan
                                daftar pengurus OSIS pada website publik.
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
                                    Tambah Anggota Pertama
                                </Button>
                            </div>
                        </div>
                    ) : members.length === 0 ? (
                        <div
                            className="px-6 py-12 text-center sm:py-16"
                            data-test="members-filtered-empty-state"
                        >
                            <span className="mx-auto mb-4 flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                                <Search className="size-6" aria-hidden="true" />
                            </span>
                            <h3 className="font-display text-base font-bold text-slate-900">
                                Tidak ada anggota yang sesuai
                            </h3>
                            <p className="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-slate-500 sm:text-sm">
                                Coba ubah kata kunci pencarian atau pilih divisi
                                lain untuk melihat data anggota.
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
                                {members.map((member) => (
                                    <article
                                        key={member.id}
                                        data-test="member-mobile-card"
                                        className="space-y-2.5 p-4"
                                    >
                                        <div className="flex items-start justify-between gap-3">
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
                                                            {
                                                                member.division_name
                                                            }
                                                        </span>
                                                        <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">
                                                            {
                                                                member.gender_label
                                                            }
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>

                                            <div className="flex shrink-0 items-center gap-1">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    onClick={() =>
                                                        openEditModal(member)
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
                                                    onClick={() =>
                                                        openDeleteDialog(member)
                                                    }
                                                    aria-label={`Hapus ${member.name}`}
                                                    className="rounded-full text-slate-600 hover:bg-red-50 hover:text-red-600 focus-visible:ring-red-200"
                                                >
                                                    <Trash2
                                                        className="size-4"
                                                        aria-hidden="true"
                                                    />
                                                </Button>
                                            </div>
                                        </div>
                                        <p className="line-clamp-2 text-xs leading-relaxed text-slate-500">
                                            {member.vision_mission}
                                        </p>
                                    </article>
                                ))}
                            </div>

                            <div className="hidden overflow-x-auto md:block">
                                <table className="w-full border-collapse text-left">
                                    <thead>
                                        <tr className="border-b border-slate-100 bg-slate-50/80 text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                            <th
                                                scope="col"
                                                className="px-6 py-3.5"
                                            >
                                                Anggota
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-6 py-3.5"
                                            >
                                                Divisi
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
                                                Visi &amp; Misi
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-6 py-3.5 text-right"
                                            >
                                                Aksi
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 text-sm">
                                        {members.map((member) => (
                                            <tr
                                                key={member.id}
                                                data-test="member-table-row"
                                                className="transition-colors hover:bg-slate-50/70"
                                            >
                                                <td className="px-6 py-4">
                                                    <div className="flex items-center gap-3">
                                                        <SmartImage
                                                            src={
                                                                member.photo_url
                                                            }
                                                            alt={`Foto ${member.name}`}
                                                            className="size-10 shrink-0 rounded-xl object-cover object-top"
                                                        />
                                                        <span className="font-semibold text-slate-900">
                                                            {member.name}
                                                        </span>
                                                    </div>
                                                </td>
                                                <td className="px-6 py-4">
                                                    <Badge
                                                        variant="outline"
                                                        className="rounded-full border-blue-200 bg-brand-soft px-3 py-1 text-xs font-semibold text-brand"
                                                    >
                                                        {member.division_name}
                                                    </Badge>
                                                </td>
                                                <td className="px-6 py-4 text-xs font-semibold text-slate-700">
                                                    {member.gender_label}
                                                </td>
                                                <td className="max-w-xs truncate px-6 py-4 text-xs text-slate-500">
                                                    {member.vision_mission}
                                                </td>
                                                <td className="px-6 py-4 text-right">
                                                    <div className="inline-flex items-center gap-1.5">
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() =>
                                                                openEditModal(
                                                                    member,
                                                                )
                                                            }
                                                            aria-label={`Ubah ${member.name}`}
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
                                                                    member,
                                                                )
                                                            }
                                                            aria-label={`Hapus ${member.name}`}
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
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            <AdminMembersPagination pagination={pagination} />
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
                        <div className="space-y-2">
                            <Label className="text-xs font-semibold text-slate-700">
                                Foto Profil (Opsional)
                            </Label>
                            <div className="flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 sm:flex-row sm:items-center">
                                <SmartImage
                                    src={modalPreviewSrc}
                                    alt="Preview foto anggota"
                                    data-test="member-photo-preview"
                                    className="size-16 shrink-0 rounded-2xl border border-slate-200 object-cover object-top"
                                />
                                <div className="min-w-0 flex-1 space-y-2">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <input
                                            ref={fileInputRef}
                                            id="member-photo-input"
                                            name="photo_path"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            disabled={form.processing}
                                            onChange={handleFileChange}
                                            data-test="member-photo-input"
                                            className="sr-only"
                                        />
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            disabled={form.processing}
                                            onClick={() =>
                                                fileInputRef.current?.click()
                                            }
                                            data-test="upload-member-photo-button"
                                            className="h-auto rounded-full border-blue-200 bg-brand-soft px-3.5 py-2 text-xs font-semibold text-brand hover:bg-blue-100/80 hover:text-brand"
                                        >
                                            <Upload
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                            {editingMember !== null &&
                                            editingMember.has_photo &&
                                            !form.data.remove_photo
                                                ? 'Ganti Foto'
                                                : 'Unggah Foto'}
                                        </Button>

                                        {form.data.photo_path !== null && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                disabled={form.processing}
                                                onClick={
                                                    handleClearSelectedFile
                                                }
                                                data-test="clear-selected-photo-button"
                                                className="h-auto rounded-full px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200/70"
                                            >
                                                Batalkan Pilihan
                                            </Button>
                                        )}

                                        {editingMember !== null &&
                                            editingMember.has_photo &&
                                            form.data.photo_path === null &&
                                            !form.data.remove_photo && (
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    disabled={form.processing}
                                                    onClick={
                                                        handleStageRemovePhoto
                                                    }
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
                                    </div>

                                    <p
                                        data-test="member-photo-status"
                                        className="text-[11px] leading-relaxed text-slate-600"
                                    >
                                        {photoStatusText}
                                    </p>
                                    <p className="text-[11px] text-slate-400">
                                        Format JPG, PNG, atau WebP. Maksimal 5
                                        MB.
                                    </p>
                                </div>
                            </div>
                            <InputError
                                id="member-photo-error"
                                message={form.errors.photo_path}
                            />
                        </div>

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
                                aria-invalid={
                                    form.errors.name ? true : undefined
                                }
                                aria-describedby={
                                    form.errors.name
                                        ? 'member-name-error'
                                        : undefined
                                }
                                className="h-11 rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                            />
                            <InputError
                                id="member-name-error"
                                message={form.errors.name}
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid gap-1.5">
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
                                        aria-invalid={
                                            form.errors.division_id
                                                ? true
                                                : undefined
                                        }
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

                            <div className="grid gap-1.5">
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
                                        aria-invalid={
                                            form.errors.gender
                                                ? true
                                                : undefined
                                        }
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
                                aria-invalid={
                                    form.errors.vision_mission
                                        ? true
                                        : undefined
                                }
                                aria-describedby={
                                    form.errors.vision_mission
                                        ? 'member-vision-mission-error'
                                        : undefined
                                }
                                className="w-full rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm text-slate-900 transition outline-none placeholder:text-slate-400 focus:border-brand focus:bg-white focus-visible:ring-3 focus-visible:ring-brand/30 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20"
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
                            <Button
                                type="submit"
                                disabled={form.processing || !hasDivisions}
                                data-test="save-member-button"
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
                                    : editingMember !== null
                                      ? 'Simpan Perubahan'
                                      : 'Simpan Anggota'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={deletingMember !== null}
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
                            {deletingMember !== null
                                ? `Hapus Anggota "${deletingMember.name}"?`
                                : 'Hapus Anggota'}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            Data profil anggota dan foto terkait akan dihapus
                            secara permanen dan tidak dapat dikembalikan.
                        </DialogDescription>
                    </DialogHeader>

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
                            data-test="confirm-delete-member-button"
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
                                : 'Hapus Anggota'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
