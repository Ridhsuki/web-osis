import { Head, useForm } from '@inertiajs/react';
import {
    Pencil,
    Plus,
    Sparkles,
    Trash2,
    Upload,
    UserRound,
} from 'lucide-react';
import type { ChangeEvent, FormEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/PillarController';
import InputError from '@/components/input-error';
import SmartImage, { SMART_IMAGE_FALLBACK } from '@/components/smart-image';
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
import { Spinner } from '@/components/ui/spinner';

type AdminPillar = {
    id: number;
    title: string;
    description: string;
    sort_order: number;
    avatar_url: string;
};

type MemberPhotoOption = {
    id: number;
    name: string;
    photo_url: string;
};

type AdminPillarsProps = {
    pillars: AdminPillar[];
    memberPhotos: MemberPhotoOption[];
};

type IconSource = 'keep' | 'upload' | 'member';

type PillarFormData = {
    title: string;
    description: string;
    sort_order: string;
    avatar_path: File | null;
    source_member_id: number | null;
};

const MAX_TITLE_LENGTH = 191;
const MAX_DESCRIPTION_LENGTH = 5000;

export default function AdminPillarsIndex({
    pillars,
    memberPhotos,
}: AdminPillarsProps) {
    const [formModalOpen, setFormModalOpen] = useState(false);
    const [editingPillar, setEditingPillar] = useState<AdminPillar | null>(
        null,
    );
    const [deletingPillar, setDeletingPillar] = useState<AdminPillar | null>(
        null,
    );
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);
    const [iconSource, setIconSource] = useState<IconSource>('keep');
    const [iconSourceError, setIconSourceError] = useState<string | null>(null);
    const [memberSearch, setMemberSearch] = useState('');

    const fileInputRef = useRef<HTMLInputElement | null>(null);

    const form = useForm<PillarFormData>({
        title: '',
        description: '',
        sort_order: '1',
        avatar_path: null,
        source_member_id: null,
    });

    const deleteForm = useForm<Record<string, never>>({});

    useEffect(() => {
        if (form.data.avatar_path === null) {
            setPreviewUrl(null);

            return;
        }

        const objectUrl = URL.createObjectURL(form.data.avatar_path);
        setPreviewUrl(objectUrl);

        return () => {
            URL.revokeObjectURL(objectUrl);
        };
    }, [form.data.avatar_path]);

    const clearFileInput = (): void => {
        if (fileInputRef.current !== null) {
            fileInputRef.current.value = '';
        }
    };

    const resetFormState = (): void => {
        clearFileInput();
        setIconSource('keep');
        setIconSourceError(null);
        setMemberSearch('');
        form.setData({
            title: '',
            description: '',
            sort_order: '1',
            avatar_path: null,
            source_member_id: null,
        });
    };

    const openCreateModal = (): void => {
        clearFileInput();
        setEditingPillar(null);
        setIconSource('keep');
        setIconSourceError(null);
        setMemberSearch('');
        form.setData({
            title: '',
            description: '',
            sort_order: String(pillars.length + 1),
            avatar_path: null,
            source_member_id: null,
        });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const openEditModal = (pillar: AdminPillar): void => {
        clearFileInput();
        setEditingPillar(pillar);
        setIconSource('keep');
        setIconSourceError(null);
        setMemberSearch('');
        form.setData({
            title: pillar.title,
            description: pillar.description,
            sort_order: String(pillar.sort_order),
            avatar_path: null,
            source_member_id: null,
        });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const closeFormModal = (): void => {
        if (form.processing) {
            return;
        }

        setFormModalOpen(false);
        setEditingPillar(null);
        resetFormState();
        form.clearErrors();
    };

    const selectIconSource = (nextSource: IconSource): void => {
        setIconSource(nextSource);
        setIconSourceError(null);
        form.clearErrors('avatar_path');
        form.clearErrors('source_member_id');

        if (nextSource !== 'upload') {
            clearFileInput();
            form.setData('avatar_path', null);
        }

        if (nextSource !== 'member') {
            form.setData('source_member_id', null);
        }
    };

    const handleFileChange = (event: ChangeEvent<HTMLInputElement>): void => {
        const selectedFile = event.target.files?.[0] ?? null;

        if (selectedFile === null) {
            return;
        }

        setIconSourceError(null);
        form.clearErrors('avatar_path');
        form.setData('avatar_path', selectedFile);
    };

    const handleClearSelectedFile = (): void => {
        clearFileInput();
        form.clearErrors('avatar_path');
        form.setData('avatar_path', null);
    };

    const handleMemberSelect = (member: MemberPhotoOption): void => {
        setIconSourceError(null);
        form.clearErrors('source_member_id');
        form.setData('source_member_id', member.id);
    };

    const selectedMember = memberPhotos.find(
        (member) => member.id === form.data.source_member_id,
    );

    const filteredMembers = memberPhotos.filter((member) =>
        member.name.toLowerCase().includes(memberSearch.trim().toLowerCase()),
    );

    const handleFormSubmit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        if (iconSource === 'upload' && form.data.avatar_path === null) {
            setIconSourceError('Pilih file ikon yang ingin diunggah.');

            return;
        }

        if (iconSource === 'member' && form.data.source_member_id === null) {
            setIconSourceError('Pilih salah satu foto anggota sebagai ikon.');

            return;
        }

        const isEditing = editingPillar !== null;
        const targetUrl = isEditing
            ? update.url(editingPillar.id)
            : store.url();

        form.transform((data) => {
            const payload: Record<string, unknown> = {
                title: data.title,
                description: data.description,
                sort_order: data.sort_order,
            };

            if (isEditing) {
                payload._method = 'PUT';
            }

            if (iconSource === 'upload' && data.avatar_path !== null) {
                payload.avatar_path = data.avatar_path;
            }

            if (iconSource === 'member' && data.source_member_id !== null) {
                payload.source_member_id = data.source_member_id;
            }

            return payload;
        });

        form.post(targetUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setFormModalOpen(false);
                setEditingPillar(null);
                resetFormState();
            },
            onError: () => {
                toast.error(
                    'Gagal menyimpan pilar. Periksa kembali isian formulir.',
                );
            },
            onHttpException: () => {
                toast.error('Terjadi kesalahan server saat menyimpan pilar.');
            },
            onNetworkError: () => {
                toast.error('Koneksi terganggu. Silakan coba lagi.');
            },
        });
    };

    const openDeleteDialog = (pillar: AdminPillar): void => {
        deleteForm.clearErrors();
        setDeletingPillar(pillar);
    };

    const closeDeleteDialog = (): void => {
        if (deleteForm.processing) {
            return;
        }

        setDeletingPillar(null);
        deleteForm.clearErrors();
    };

    const handleDeleteConfirm = (): void => {
        if (deletingPillar === null) {
            return;
        }

        deleteForm.delete(destroy.url(deletingPillar.id), {
            preserveScroll: true,
            onSuccess: () => {
                setDeletingPillar(null);
                deleteForm.clearErrors();
            },
            onHttpException: () => {
                toast.error('Terjadi kesalahan server saat menghapus pilar.');
            },
            onNetworkError: () => {
                toast.error('Koneksi terganggu. Silakan coba lagi.');
            },
        });
    };

    let modalPreviewSrc = SMART_IMAGE_FALLBACK;

    if (iconSource === 'upload' && previewUrl !== null) {
        modalPreviewSrc = previewUrl;
    } else if (iconSource === 'member' && selectedMember !== undefined) {
        modalPreviewSrc = selectedMember.photo_url;
    } else if (editingPillar !== null) {
        modalPreviewSrc = editingPillar.avatar_url;
    }

    let iconStatusText =
        'Pilar dapat disimpan tanpa ikon dan halaman publik akan memakai gambar cadangan.';

    if (iconSource === 'upload' && form.data.avatar_path !== null) {
        iconStatusText = `Ikon baru terpilih: ${form.data.avatar_path.name} (belum disimpan).`;
    } else if (iconSource === 'member' && selectedMember !== undefined) {
        iconStatusText = `Foto anggota "${selectedMember.name}" akan disalin sebagai ikon pilar, sehingga foto aslinya tetap aman.`;
    } else if (editingPillar !== null) {
        iconStatusText =
            'Ikon saat ini tetap dipakai. Pilih sumber baru hanya jika ingin menggantinya.';
    }

    return (
        <>
            <Head title="Pilar" />

            <div className="flex flex-col gap-6">
                <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-semibold text-brand">
                            Nilai Organisasi
                        </p>
                        <h1 className="mt-1 font-display text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                            Kelola Pilar
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                            Kelola ikon, judul, deskripsi, dan urutan pilar
                            organisasi yang tampil pada halaman Beranda publik.
                        </p>
                    </div>

                    <Button
                        type="button"
                        onClick={openCreateModal}
                        data-test="add-pillar-button"
                        className="h-auto w-full rounded-full bg-brand px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-hover focus-visible:ring-brand/40 sm:w-auto"
                    >
                        <Plus className="size-4" aria-hidden="true" />
                        Tambah Pilar
                    </Button>
                </header>

                <section
                    aria-labelledby="admin-pillar-list-heading"
                    className="overflow-hidden rounded-3xl border border-slate-200/70 bg-white"
                >
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6 sm:py-5">
                        <div>
                            <h2
                                id="admin-pillar-list-heading"
                                className="font-display text-base font-bold text-slate-900 sm:text-lg"
                            >
                                Daftar Pilar Utama Organisasi
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-500">
                                Diurutkan dari nomor urutan terkecil untuk
                                halaman Beranda publik.
                            </p>
                        </div>

                        <Badge
                            variant="outline"
                            className="rounded-full border-blue-200 bg-brand-soft px-3 py-1 text-xs font-semibold text-brand"
                        >
                            {pillars.length} Pilar
                        </Badge>
                    </div>

                    {pillars.length === 0 ? (
                        <div
                            className="px-6 py-12 text-center sm:py-16"
                            data-test="pillars-empty-state"
                        >
                            <span className="mx-auto mb-4 flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                                <Sparkles
                                    className="size-6"
                                    aria-hidden="true"
                                />
                            </span>
                            <h3 className="font-display text-base font-bold text-slate-900">
                                Belum ada pilar organisasi
                            </h3>
                            <p className="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-slate-500 sm:text-sm">
                                Tambahkan pilar nilai pertama agar tampil pada
                                bagian Visi &amp; Pilar di halaman Beranda.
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
                                    Tambah Pilar Pertama
                                </Button>
                            </div>
                        </div>
                    ) : (
                        <div
                            data-test="pillars-grid"
                            className="grid grid-cols-1 gap-5 p-5 sm:p-6 md:grid-cols-3"
                        >
                            {pillars.map((pillar) => (
                                <article
                                    key={pillar.id}
                                    data-test="pillar-card"
                                    className="flex flex-col justify-between rounded-3xl border border-slate-200/80 bg-white p-5"
                                >
                                    <div>
                                        <div className="mb-4 flex items-center justify-between gap-2">
                                            <Badge
                                                variant="outline"
                                                className="rounded-full border-blue-200 bg-brand-soft px-3 py-1 text-[11px] font-bold text-brand"
                                            >
                                                Urutan #{pillar.sort_order}
                                            </Badge>
                                        </div>

                                        <div className="mb-3 flex items-center gap-3.5">
                                            <SmartImage
                                                src={pillar.avatar_url}
                                                alt={pillar.title}
                                                className="size-12 shrink-0 rounded-full ring-2 ring-brand-soft"
                                            />
                                            <h3 className="font-display text-base leading-snug font-bold text-slate-900">
                                                {pillar.title}
                                            </h3>
                                        </div>

                                        <p className="text-xs leading-relaxed text-slate-500">
                                            {pillar.description}
                                        </p>
                                    </div>

                                    <div className="mt-5 flex items-center justify-end gap-2 border-t border-slate-100 pt-3.5">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() =>
                                                openEditModal(pillar)
                                            }
                                            aria-label={`Ubah ${pillar.title}`}
                                            className="h-auto rounded-full border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 hover:border-brand hover:text-brand focus-visible:ring-brand/40"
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
                                                openDeleteDialog(pillar)
                                            }
                                            aria-label={`Hapus ${pillar.title}`}
                                            className="h-auto rounded-full bg-red-50 px-3.5 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-100 hover:text-red-700 focus-visible:ring-red-200"
                                        >
                                            <Trash2
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                            Hapus
                                        </Button>
                                    </div>
                                </article>
                            ))}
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
                    className="max-h-[90vh] overflow-y-auto rounded-3xl border-slate-200 bg-white p-6 sm:max-w-xl"
                >
                    <DialogHeader>
                        <DialogTitle className="font-display text-lg font-bold text-slate-900">
                            {editingPillar !== null
                                ? 'Ubah Pilar Organisasi'
                                : 'Tambah Pilar Organisasi'}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-500">
                            {editingPillar !== null
                                ? 'Perbarui judul, deskripsi, dan urutan pilar. Ikon saat ini tetap dipakai kecuali Anda memilih sumber ikon baru.'
                                : 'Lengkapi judul, deskripsi, dan urutan pilar. Ikon bersifat opsional dan dapat diunggah atau diambil dari foto anggota.'}
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleFormSubmit} className="space-y-4">
                        <div className="grid gap-3 sm:grid-cols-3">
                            <div className="grid gap-1.5 sm:col-span-2">
                                <Label
                                    htmlFor="pillar-title"
                                    className="text-xs font-semibold text-slate-700"
                                >
                                    Judul Pilar
                                </Label>
                                <Input
                                    id="pillar-title"
                                    name="title"
                                    type="text"
                                    required
                                    maxLength={MAX_TITLE_LENGTH}
                                    disabled={form.processing}
                                    value={form.data.title}
                                    onChange={(event) =>
                                        form.setData(
                                            'title',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Contoh: Karakter Qur’ani & Adab"
                                    aria-invalid={
                                        form.errors.title ? true : undefined
                                    }
                                    aria-describedby={
                                        form.errors.title
                                            ? 'pillar-title-error'
                                            : undefined
                                    }
                                    className="h-11 rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                                />
                                <InputError
                                    id="pillar-title-error"
                                    message={form.errors.title}
                                />
                            </div>

                            <div className="grid gap-1.5">
                                <Label
                                    htmlFor="pillar-sort-order"
                                    className="text-xs font-semibold text-slate-700"
                                >
                                    Urutan
                                </Label>
                                <Input
                                    id="pillar-sort-order"
                                    name="sort_order"
                                    type="number"
                                    required
                                    min={1}
                                    max={4294967295}
                                    disabled={form.processing}
                                    value={form.data.sort_order}
                                    onChange={(event) =>
                                        form.setData(
                                            'sort_order',
                                            event.target.value,
                                        )
                                    }
                                    aria-invalid={
                                        form.errors.sort_order
                                            ? true
                                            : undefined
                                    }
                                    aria-describedby={
                                        form.errors.sort_order
                                            ? 'pillar-sort-order-error'
                                            : undefined
                                    }
                                    className="h-11 rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                                />
                                <InputError
                                    id="pillar-sort-order-error"
                                    message={form.errors.sort_order}
                                />
                            </div>
                        </div>

                        <div className="grid gap-1.5">
                            <Label
                                htmlFor="pillar-description"
                                className="text-xs font-semibold text-slate-700"
                            >
                                Deskripsi Pilar
                            </Label>
                            <textarea
                                id="pillar-description"
                                name="description"
                                rows={4}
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
                                placeholder="Tuliskan penjelasan singkat nilai pilar..."
                                aria-invalid={
                                    form.errors.description ? true : undefined
                                }
                                aria-describedby={
                                    form.errors.description
                                        ? 'pillar-description-error'
                                        : undefined
                                }
                                className="w-full rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm text-slate-900 transition outline-none placeholder:text-slate-400 focus:border-brand focus:bg-white focus-visible:ring-3 focus-visible:ring-brand/30 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20"
                            />
                            <InputError
                                id="pillar-description-error"
                                message={form.errors.description}
                            />
                        </div>

                        <fieldset className="space-y-2">
                            <legend className="text-xs font-semibold text-slate-700">
                                Sumber Ikon{' '}
                                <span className="font-normal text-slate-500">
                                    (Opsional)
                                </span>
                            </legend>

                            <div className="flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 sm:flex-row sm:items-center">
                                <SmartImage
                                    src={modalPreviewSrc}
                                    alt="Preview ikon pilar"
                                    data-test="pillar-icon-preview"
                                    className="size-16 shrink-0 rounded-full ring-2 ring-brand-soft"
                                />

                                <div className="flex flex-1 flex-col gap-2">
                                    <div className="flex flex-wrap gap-2">
                                        <label
                                            className={`inline-flex cursor-pointer items-center gap-2 rounded-full border px-3.5 py-2 text-xs font-semibold transition ${
                                                iconSource === 'keep'
                                                    ? 'border-brand bg-brand-soft text-brand'
                                                    : 'border-slate-200 bg-white text-slate-600 hover:border-brand hover:text-brand'
                                            }`}
                                        >
                                            <input
                                                type="radio"
                                                name="icon_source"
                                                value="keep"
                                                className="sr-only"
                                                checked={iconSource === 'keep'}
                                                disabled={form.processing}
                                                onChange={() =>
                                                    selectIconSource('keep')
                                                }
                                                data-test="pillar-icon-source-keep"
                                            />
                                            <Sparkles
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                            {editingPillar !== null
                                                ? 'Pertahankan Ikon'
                                                : 'Tanpa Ikon'}
                                        </label>

                                        <label
                                            className={`inline-flex cursor-pointer items-center gap-2 rounded-full border px-3.5 py-2 text-xs font-semibold transition ${
                                                iconSource === 'upload'
                                                    ? 'border-brand bg-brand-soft text-brand'
                                                    : 'border-slate-200 bg-white text-slate-600 hover:border-brand hover:text-brand'
                                            }`}
                                        >
                                            <input
                                                type="radio"
                                                name="icon_source"
                                                value="upload"
                                                className="sr-only"
                                                checked={
                                                    iconSource === 'upload'
                                                }
                                                disabled={form.processing}
                                                onChange={() =>
                                                    selectIconSource('upload')
                                                }
                                                data-test="pillar-icon-source-upload"
                                            />
                                            <Upload
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                            Unggah Ikon
                                        </label>

                                        <label
                                            className={`inline-flex cursor-pointer items-center gap-2 rounded-full border px-3.5 py-2 text-xs font-semibold transition ${
                                                iconSource === 'member'
                                                    ? 'border-brand bg-brand-soft text-brand'
                                                    : 'border-slate-200 bg-white text-slate-600 hover:border-brand hover:text-brand'
                                            }`}
                                        >
                                            <input
                                                type="radio"
                                                name="icon_source"
                                                value="member"
                                                className="sr-only"
                                                checked={
                                                    iconSource === 'member'
                                                }
                                                disabled={form.processing}
                                                onChange={() =>
                                                    selectIconSource('member')
                                                }
                                                data-test="pillar-icon-source-member"
                                            />
                                            <UserRound
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                            Foto Anggota
                                        </label>
                                    </div>

                                    <p
                                        data-test="pillar-icon-status"
                                        className="text-[11px] leading-relaxed text-slate-600"
                                    >
                                        {iconStatusText}
                                    </p>
                                </div>
                            </div>

                            {iconSource === 'upload' && (
                                <div className="space-y-2 rounded-2xl border border-slate-200/80 bg-white p-3.5">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <input
                                            ref={fileInputRef}
                                            id="pillar-icon-input"
                                            name="avatar_path"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            disabled={form.processing}
                                            onChange={handleFileChange}
                                            data-test="pillar-icon-input"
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
                                            data-test="upload-pillar-icon-button"
                                            className="h-auto rounded-full border-blue-200 bg-brand-soft px-3.5 py-2 text-xs font-semibold text-brand hover:bg-blue-100/80 hover:text-brand"
                                        >
                                            <Upload
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                            {form.data.avatar_path !== null
                                                ? 'Ganti File'
                                                : 'Pilih File Ikon'}
                                        </Button>

                                        {form.data.avatar_path !== null && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                disabled={form.processing}
                                                onClick={
                                                    handleClearSelectedFile
                                                }
                                                className="h-auto rounded-full px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200/70"
                                            >
                                                Batalkan Pilihan
                                            </Button>
                                        )}
                                    </div>
                                    <p className="text-[11px] text-slate-400">
                                        Format JPG, PNG, atau WebP. Maksimal 5
                                        MB.
                                    </p>
                                </div>
                            )}

                            {iconSource === 'member' && (
                                <div className="space-y-2 rounded-2xl border border-slate-200/80 bg-white p-3.5">
                                    <Label
                                        htmlFor="pillar-member-search"
                                        className="text-[11px] font-semibold text-slate-600"
                                    >
                                        Cari foto anggota
                                    </Label>
                                    <Input
                                        id="pillar-member-search"
                                        type="search"
                                        disabled={form.processing}
                                        value={memberSearch}
                                        onChange={(event) =>
                                            setMemberSearch(event.target.value)
                                        }
                                        placeholder="Ketik nama anggota..."
                                        className="h-10 rounded-xl border-slate-200 bg-slate-50/70 px-3 text-xs focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                                    />

                                    {memberPhotos.length === 0 ? (
                                        <p className="rounded-xl bg-slate-50 px-3 py-2.5 text-[11px] leading-relaxed text-slate-500">
                                            Belum ada anggota dengan foto yang
                                            dapat dipakai. Unggah ikon baru atau
                                            tambahkan foto pada data anggota
                                            terlebih dahulu.
                                        </p>
                                    ) : filteredMembers.length === 0 ? (
                                        <p className="rounded-xl bg-slate-50 px-3 py-2.5 text-[11px] text-slate-500">
                                            Tidak ada anggota yang cocok dengan
                                            pencarian.
                                        </p>
                                    ) : (
                                        <div
                                            role="group"
                                            aria-label="Pilihan foto anggota"
                                            data-test="pillar-member-picker"
                                            className="grid max-h-56 grid-cols-2 gap-2 overflow-y-auto pr-1 sm:grid-cols-3"
                                        >
                                            {filteredMembers.map((member) => {
                                                const isSelected =
                                                    form.data
                                                        .source_member_id ===
                                                    member.id;

                                                return (
                                                    <button
                                                        key={member.id}
                                                        type="button"
                                                        disabled={
                                                            form.processing
                                                        }
                                                        onClick={() =>
                                                            handleMemberSelect(
                                                                member,
                                                            )
                                                        }
                                                        aria-pressed={
                                                            isSelected
                                                        }
                                                        data-test="pillar-member-option"
                                                        className={`flex items-center gap-2 rounded-xl border px-2.5 py-2 text-left transition ${
                                                            isSelected
                                                                ? 'border-brand bg-brand-soft'
                                                                : 'border-slate-200 bg-white hover:border-brand/60'
                                                        }`}
                                                    >
                                                        <SmartImage
                                                            src={
                                                                member.photo_url
                                                            }
                                                            alt={member.name}
                                                            className="size-8 shrink-0 rounded-full"
                                                        />
                                                        <span className="min-w-0 flex-1 truncate text-[11px] font-semibold text-slate-700">
                                                            {member.name}
                                                        </span>
                                                    </button>
                                                );
                                            })}
                                        </div>
                                    )}
                                </div>
                            )}

                            <InputError
                                message={iconSourceError ?? undefined}
                            />
                            <InputError
                                message={
                                    form.errors.source_member_id ??
                                    form.errors.avatar_path
                                }
                            />
                        </fieldset>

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
                                data-test="save-pillar-button"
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
                                    : editingPillar !== null
                                      ? 'Simpan Perubahan'
                                      : 'Simpan Pilar'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={deletingPillar !== null}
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
                            {deletingPillar !== null
                                ? `Hapus Pilar "${deletingPillar.title}"?`
                                : 'Hapus Pilar'}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            {deletingPillar !== null
                                ? `Pilar "${deletingPillar.title}" akan dihapus dari halaman Beranda publik. Ikon pilar ikut dihapus, sedangkan foto anggota sumber tetap tersimpan.`
                                : 'Pilar akan dihapus dari halaman Beranda publik secara permanen.'}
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
                            data-test="confirm-delete-pillar-button"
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
                                : 'Hapus Pilar'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
