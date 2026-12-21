import { useForm } from '@inertiajs/react';
import {
    Pencil,
    Plus,
    Sparkles,
    Trash2,
    Upload,
    UserRound,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useRef, useState } from 'react';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/PillarController';
import {
    ConfirmDialog,
    EmptyState,
    FormErrorSummary,
    ImageUploadField,
    MobileCardList,
    ProcessingButton,
} from '@/components/admin';
import InputError, { getFieldErrorProps } from '@/components/input-error';
import SeoHead from '@/components/seo-head';
import SmartImage from '@/components/smart-image';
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
import { useDialogReturnFocus } from '@/hooks/use-dialog-return-focus';
import { createAdminRequestErrorHandlers } from '@/lib/admin-toast';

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

const PILLAR_FIELD_LABELS: Record<string, string> = {
    title: 'Judul Pilar',
    sort_order: 'Urutan',
    description: 'Deskripsi Pilar',
    avatar_path: 'File Ikon',
    source_member_id: 'Foto Anggota Sumber',
};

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
    const [iconSource, setIconSource] = useState<IconSource>('keep');
    const [iconSourceError, setIconSourceError] = useState<string | null>(null);
    const [memberSearch, setMemberSearch] = useState('');
    const createButtonRef = useRef<HTMLButtonElement | null>(null);
    const formDialogFocus = useDialogReturnFocus({
        fallbackRef: createButtonRef,
    });
    const deleteDialogFocus = useDialogReturnFocus({
        fallbackRef: createButtonRef,
    });

    const form = useForm<PillarFormData>({
        title: '',
        description: '',
        sort_order: '1',
        avatar_path: null,
        source_member_id: null,
    });

    const deleteForm = useForm<Record<string, never>>({});

    const resetFormState = (): void => {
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

    const openCreateModal = (trigger?: HTMLElement | null): void => {
        formDialogFocus.captureTrigger(trigger);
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

    const openEditModal = (
        pillar: AdminPillar,
        trigger?: HTMLElement | null,
    ): void => {
        formDialogFocus.captureTrigger(trigger);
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
            form.setData('avatar_path', null);
        }

        if (nextSource !== 'member') {
            form.setData('source_member_id', null);
        }
    };

    const handleFileChange = (selectedFile: File | null): void => {
        setIconSourceError(null);
        form.clearErrors('avatar_path');
        form.setData('avatar_path', selectedFile);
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
            ...createAdminRequestErrorHandlers({
                validationMessage:
                    'Gagal menyimpan pilar. Periksa kembali isian formulir.',
                serverErrorMessage:
                    'Terjadi kesalahan server saat menyimpan pilar.',
            }),
        });
    };

    const openDeleteDialog = (
        pillar: AdminPillar,
        trigger?: HTMLElement | null,
    ): void => {
        deleteDialogFocus.captureTrigger(trigger);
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
            ...createAdminRequestErrorHandlers({
                serverErrorMessage:
                    'Terjadi kesalahan server saat menghapus pilar.',
            }),
        });
    };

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

    const combinedIconErrors: Record<string, string | undefined> = {
        ...form.errors,
        ...(iconSourceError !== null ? { icon_source: iconSourceError } : {}),
    };

    return (
        <>
            <SeoHead title="Pilar" />

            <div className="flex flex-col gap-6">
                <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-semibold text-brand">
                            Nilai Organisasi
                        </p>
                        <h1 className="mt-1 font-display text-xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                            Kelola Pilar
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                            Kelola ikon, judul, deskripsi, dan urutan pilar
                            organisasi yang tampil pada halaman Beranda publik.
                        </p>
                    </div>

                    <Button
                        ref={createButtonRef}
                        type="button"
                        onClick={(event) =>
                            openCreateModal(event.currentTarget)
                        }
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
                        <EmptyState
                            icon={Sparkles}
                            data-test="pillars-empty-state"
                            title="Belum ada pilar organisasi"
                            description="Tambahkan pilar nilai pertama agar tampil pada bagian Visi & Pilar di halaman Beranda."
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
                                    Tambah Pilar Pertama
                                </Button>
                            }
                        />
                    ) : (
                        <MobileCardList
                            variant="grid"
                            items={pillars}
                            getItemKey={(pillar) => pillar.id}
                            listTestId="pillars-grid"
                            itemTestId="pillar-card"
                            className="md:grid-cols-3 lg:grid-cols-3"
                            itemClassName="p-5"
                            actionsClassName="mt-5 border-t border-slate-100 bg-transparent px-0 pt-3.5 pb-0"
                            renderContent={(pillar) => (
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
                            )}
                            renderActions={(pillar) => (
                                <>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={(event) =>
                                            openEditModal(
                                                pillar,
                                                event.currentTarget,
                                            )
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
                                        onClick={(event) =>
                                            openDeleteDialog(
                                                pillar,
                                                event.currentTarget,
                                            )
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
                                </>
                            )}
                        />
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
                        <FormErrorSummary
                            errors={combinedIconErrors}
                            fieldLabels={{
                                ...PILLAR_FIELD_LABELS,
                                icon_source: 'Sumber Ikon',
                            }}
                        />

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
                                    {...getFieldErrorProps(
                                        'pillar-title-error',
                                        form.errors.title,
                                    )}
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
                                    {...getFieldErrorProps(
                                        'pillar-sort-order-error',
                                        form.errors.sort_order,
                                    )}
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
                                {...getFieldErrorProps(
                                    'pillar-description-error',
                                    form.errors.description,
                                )}
                                className="w-full rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm text-slate-900 transition outline-none placeholder:text-slate-600 focus:border-brand focus:bg-white focus-visible:ring-3 focus-visible:ring-brand/30 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20"
                            />
                            <InputError
                                id="pillar-description-error"
                                message={form.errors.description}
                            />
                        </div>

                        <fieldset className="space-y-2">
                            <legend className="sr-only">
                                Sumber Ikon Pilar
                            </legend>

                            <ImageUploadField
                                id="pillar-icon-input"
                                name="avatar_path"
                                label="Sumber Ikon"
                                requiredLabel="(Opsional)"
                                value={form.data.avatar_path}
                                onChange={handleFileChange}
                                currentImageUrl={
                                    editingPillar?.avatar_url ?? null
                                }
                                previewUrlOverride={
                                    iconSource === 'member' &&
                                    selectedMember !== undefined
                                        ? selectedMember.photo_url
                                        : null
                                }
                                hasExistingImage={
                                    form.data.avatar_path !== null
                                }
                                processing={form.processing}
                                error={
                                    iconSourceError ??
                                    form.errors.source_member_id ??
                                    form.errors.avatar_path
                                }
                                statusText={iconStatusText}
                                previewAlt="Preview ikon pilar"
                                previewClassName="size-16 shrink-0 rounded-full ring-2 ring-brand-soft"
                                showUploadControls={iconSource === 'upload'}
                                uploadButtonLabel="Pilih File Ikon"
                                replaceButtonLabel="Ganti File"
                                previewTestId="pillar-icon-preview"
                                inputTestId="pillar-icon-input"
                                uploadButtonTestId="upload-pillar-icon-button"
                                statusTestId="pillar-icon-status"
                                errorId="pillar-icon-error"
                                sourceSelector={
                                    <div className="flex flex-wrap gap-2">
                                        <label
                                            className={`inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border px-3.5 py-2 text-xs font-semibold transition has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-brand/40 ${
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
                                            className={`inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border px-3.5 py-2 text-xs font-semibold transition has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-brand/40 ${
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
                                            className={`inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border px-3.5 py-2 text-xs font-semibold transition has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-brand/40 ${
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
                                }
                            >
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
                                                setMemberSearch(
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Ketik nama anggota..."
                                            className="h-11 rounded-xl border-slate-200 bg-slate-50/70 px-3 text-xs placeholder:text-slate-600 focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                                        />

                                        {memberPhotos.length === 0 ? (
                                            <p className="rounded-xl bg-slate-50 px-3 py-2.5 text-[11px] leading-relaxed text-slate-500">
                                                Belum ada anggota dengan foto
                                                yang dapat dipakai. Unggah ikon
                                                baru atau tambahkan foto pada
                                                data anggota terlebih dahulu.
                                            </p>
                                        ) : filteredMembers.length === 0 ? (
                                            <p className="rounded-xl bg-slate-50 px-3 py-2.5 text-[11px] text-slate-500">
                                                Tidak ada anggota yang cocok
                                                dengan pencarian.
                                            </p>
                                        ) : (
                                            <div
                                                role="group"
                                                aria-label="Pilihan foto anggota"
                                                data-test="pillar-member-picker"
                                                className="grid max-h-56 grid-cols-2 gap-2 overflow-y-auto pr-1 sm:grid-cols-3"
                                            >
                                                {filteredMembers.map(
                                                    (member) => {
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
                                                                className={`flex min-h-11 items-center gap-2 rounded-xl border px-2.5 py-2 text-left transition outline-none focus-visible:ring-3 focus-visible:ring-brand/40 ${
                                                                    isSelected
                                                                        ? 'border-brand bg-brand-soft'
                                                                        : 'border-slate-200 bg-white hover:border-brand/60'
                                                                }`}
                                                            >
                                                                <SmartImage
                                                                    src={
                                                                        member.photo_url
                                                                    }
                                                                    alt={
                                                                        member.name
                                                                    }
                                                                    className="size-8 shrink-0 rounded-full"
                                                                />
                                                                <span className="min-w-0 flex-1 truncate text-[11px] font-semibold text-slate-700">
                                                                    {
                                                                        member.name
                                                                    }
                                                                </span>
                                                            </button>
                                                        );
                                                    },
                                                )}
                                            </div>
                                        )}
                                    </div>
                                )}
                            </ImageUploadField>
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
                            <ProcessingButton
                                type="submit"
                                processing={form.processing}
                                processingLabel="Menyimpan..."
                                data-test="save-pillar-button"
                                className="h-auto rounded-full bg-brand px-6 py-2.5 text-xs font-semibold text-white hover:bg-brand-hover focus-visible:ring-brand/40"
                            >
                                {editingPillar !== null
                                    ? 'Simpan Perubahan'
                                    : 'Simpan Pilar'}
                            </ProcessingButton>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={deletingPillar !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        closeDeleteDialog();
                    }
                }}
                title={
                    deletingPillar !== null
                        ? `Hapus Pilar "${deletingPillar.title}"?`
                        : 'Hapus Pilar'
                }
                description={
                    deletingPillar !== null
                        ? `Pilar "${deletingPillar.title}" akan dihapus dari halaman Beranda publik. Ikon pilar ikut dihapus, sedangkan foto anggota sumber tetap tersimpan.`
                        : 'Pilar akan dihapus dari halaman Beranda publik secara permanen.'
                }
                confirmLabel="Hapus Pilar"
                processingLabel="Menghapus..."
                processing={deleteForm.processing}
                onConfirm={handleDeleteConfirm}
                onCloseAutoFocus={deleteDialogFocus.onCloseAutoFocus}
                confirmTestId="confirm-delete-pillar-button"
            />
        </>
    );
}
