import { useForm } from '@inertiajs/react';
import { ImageIcon, Pencil, Plus, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { useRef, useState } from 'react';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/GalleryItemController';
import {
    ConfirmDialog,
    EmptyState,
    FormErrorSummary,
    ImageUploadField,
    MobileCardList,
    Pagination,
    ProcessingButton,
} from '@/components/admin';
import type { PaginationMeta } from '@/components/admin';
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

type AdminGalleryItem = {
    id: number;
    title: string;
    description: string;
    image_url: string;
};

type AdminGalleryProps = {
    items: AdminGalleryItem[];
    pagination: PaginationMeta;
};

type GalleryFormData = {
    title: string;
    description: string;
    image_path: File | null;
};

const MAX_TITLE_LENGTH = 255;
const MAX_DESCRIPTION_LENGTH = 5000;

const GALLERY_FIELD_LABELS: Record<string, string> = {
    title: 'Judul Foto',
    description: 'Keterangan Foto',
    image_path: 'Foto Galeri',
};

export default function AdminGalleryIndex({
    items,
    pagination,
}: AdminGalleryProps) {
    const [formModalOpen, setFormModalOpen] = useState(false);
    const [editingItem, setEditingItem] = useState<AdminGalleryItem | null>(
        null,
    );
    const [deletingItem, setDeletingItem] = useState<AdminGalleryItem | null>(
        null,
    );
    const createButtonRef = useRef<HTMLButtonElement | null>(null);
    const formDialogFocus = useDialogReturnFocus({
        fallbackRef: createButtonRef,
    });
    const deleteDialogFocus = useDialogReturnFocus({
        fallbackRef: createButtonRef,
    });

    const form = useForm<GalleryFormData>({
        title: '',
        description: '',
        image_path: null,
    });

    const deleteForm = useForm<Record<string, never>>({});

    const openCreateModal = (trigger?: HTMLElement | null): void => {
        formDialogFocus.captureTrigger(trigger);
        setEditingItem(null);
        form.setData({ title: '', description: '', image_path: null });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const openEditModal = (
        item: AdminGalleryItem,
        trigger?: HTMLElement | null,
    ): void => {
        formDialogFocus.captureTrigger(trigger);
        setEditingItem(item);
        form.setData({
            title: item.title,
            description: item.description,
            image_path: null,
        });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const closeFormModal = (): void => {
        if (form.processing) {
            return;
        }

        setFormModalOpen(false);
        setEditingItem(null);
        form.setData('image_path', null);
        form.clearErrors();
    };

    const handleFileChange = (selectedFile: File | null): void => {
        form.clearErrors('image_path');
        form.setData('image_path', selectedFile);
    };

    const handleFormSubmit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        const isEditing = editingItem !== null;
        const targetUrl = isEditing ? update.url(editingItem.id) : store.url();

        form.transform((data) =>
            isEditing ? { ...data, _method: 'PUT' } : data,
        );

        form.post(targetUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setFormModalOpen(false);
                setEditingItem(null);
                form.setData({
                    title: '',
                    description: '',
                    image_path: null,
                });
            },
            ...createAdminRequestErrorHandlers({
                validationMessage:
                    'Gagal menyimpan foto galeri. Periksa kembali isian formulir.',
                serverErrorMessage:
                    'Terjadi kesalahan server saat menyimpan foto galeri.',
            }),
        });
    };

    const openDeleteDialog = (
        item: AdminGalleryItem,
        trigger?: HTMLElement | null,
    ): void => {
        deleteDialogFocus.captureTrigger(trigger);
        deleteForm.clearErrors();
        setDeletingItem(item);
    };

    const closeDeleteDialog = (): void => {
        if (deleteForm.processing) {
            return;
        }

        setDeletingItem(null);
        deleteForm.clearErrors();
    };

    const handleDeleteConfirm = (): void => {
        if (deletingItem === null) {
            return;
        }

        deleteForm.delete(destroy.url(deletingItem.id), {
            preserveScroll: true,
            onSuccess: () => {
                setDeletingItem(null);
                deleteForm.clearErrors();
            },
            ...createAdminRequestErrorHandlers({
                serverErrorMessage:
                    'Terjadi kesalahan server saat menghapus foto galeri.',
            }),
        });
    };

    let imageStatusText =
        'Foto galeri wajib diunggah sebelum data dapat disimpan.';

    if (form.data.image_path !== null) {
        imageStatusText = `Preview foto baru: ${form.data.image_path.name} (belum disimpan).`;
    } else if (editingItem !== null) {
        imageStatusText =
            'Menggunakan foto galeri tersimpan saat ini. Pilih file baru hanya jika ingin menggantinya.';
    }

    return (
        <>
            <SeoHead title="Galeri" />

            <div className="flex flex-col gap-6">
                <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-semibold text-brand">
                            Dokumentasi Visual
                        </p>
                        <h1 className="mt-1 font-display text-xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                            Kelola Galeri
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                            Unggah foto dokumentasi kegiatan OSIS beserta judul
                            dan keterangan. Setiap foto galeri wajib memiliki
                            gambar yang dapat dilihat publik.
                        </p>
                    </div>

                    <Button
                        ref={createButtonRef}
                        type="button"
                        onClick={(event) =>
                            openCreateModal(event.currentTarget)
                        }
                        data-test="add-gallery-button"
                        className="h-auto w-full rounded-full bg-brand px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-hover focus-visible:ring-brand/40 sm:w-auto"
                    >
                        <Plus className="size-4" aria-hidden="true" />
                        Unggah Foto Galeri
                    </Button>
                </header>

                <section
                    aria-labelledby="admin-gallery-list-heading"
                    className="overflow-hidden rounded-3xl border border-slate-200/70 bg-white"
                >
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6 sm:py-5">
                        <div>
                            <h2
                                id="admin-gallery-list-heading"
                                className="font-display text-base font-bold text-slate-900 sm:text-lg"
                            >
                                Daftar Foto Galeri
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-500">
                                Diurutkan dari foto terbaru untuk halaman galeri
                                publik.
                            </p>
                        </div>

                        <Badge
                            variant="outline"
                            className="rounded-full border-blue-200 bg-brand-soft px-3 py-1 text-xs font-semibold text-brand"
                        >
                            {pagination.total} Foto
                        </Badge>
                    </div>

                    {items.length === 0 ? (
                        <EmptyState
                            icon={ImageIcon}
                            data-test="gallery-empty-state"
                            title="Belum ada foto galeri"
                            description="Unggah foto dokumentasi kegiatan pertama untuk menampilkannya pada halaman galeri publik."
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
                                    Unggah Foto Pertama
                                </Button>
                            }
                        />
                    ) : (
                        <>
                            <MobileCardList
                                variant="grid"
                                items={items}
                                getItemKey={(item) => item.id}
                                listTestId="gallery-grid"
                                itemTestId="gallery-card"
                                renderHeader={(item) => (
                                    <div className="aspect-[4/3] overflow-hidden bg-slate-100">
                                        <SmartImage
                                            src={item.image_url}
                                            alt={item.title}
                                            className="h-full w-full object-cover"
                                        />
                                    </div>
                                )}
                                renderContent={(item) => (
                                    <div className="p-5">
                                        <h3 className="font-display text-sm font-bold text-slate-900">
                                            {item.title}
                                        </h3>
                                        <p className="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-500">
                                            {item.description}
                                        </p>
                                    </div>
                                )}
                                renderActions={(item) => (
                                    <>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={(event) =>
                                                openEditModal(
                                                    item,
                                                    event.currentTarget,
                                                )
                                            }
                                            aria-label={`Ubah ${item.title}`}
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
                                                    item,
                                                    event.currentTarget,
                                                )
                                            }
                                            aria-label={`Hapus ${item.title}`}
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

                            <Pagination
                                pagination={pagination}
                                itemLabel="foto"
                                ariaLabel="Navigasi halaman galeri"
                            />
                        </>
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
                            {editingItem !== null
                                ? 'Ubah Foto Galeri'
                                : 'Unggah Foto Galeri Baru'}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-500">
                            {editingItem !== null
                                ? 'Perbarui judul dan keterangan foto. Gambar saat ini tetap dipakai kecuali Anda memilih gambar pengganti.'
                                : 'Lengkapi judul, keterangan, dan unggah foto galeri. Gambar wajib diisi.'}
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleFormSubmit} className="space-y-4">
                        <FormErrorSummary
                            errors={form.errors}
                            fieldLabels={GALLERY_FIELD_LABELS}
                        />

                        <div className="grid gap-1.5">
                            <Label
                                htmlFor="gallery-title"
                                className="text-xs font-semibold text-slate-700"
                            >
                                Judul Foto
                            </Label>
                            <Input
                                id="gallery-title"
                                name="title"
                                type="text"
                                required
                                maxLength={MAX_TITLE_LENGTH}
                                disabled={form.processing}
                                value={form.data.title}
                                onChange={(event) =>
                                    form.setData('title', event.target.value)
                                }
                                placeholder="Masukkan judul foto galeri..."
                                {...getFieldErrorProps(
                                    'gallery-title-error',
                                    form.errors.title,
                                )}
                                className="h-11 rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                            />
                            <InputError
                                id="gallery-title-error"
                                message={form.errors.title}
                            />
                        </div>

                        <div className="grid gap-1.5">
                            <Label
                                htmlFor="gallery-description"
                                className="text-xs font-semibold text-slate-700"
                            >
                                Keterangan Foto
                            </Label>
                            <textarea
                                id="gallery-description"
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
                                placeholder="Tuliskan keterangan kegiatan pada foto..."
                                {...getFieldErrorProps(
                                    'gallery-description-error',
                                    form.errors.description,
                                )}
                                className="w-full rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm text-slate-900 transition outline-none placeholder:text-slate-600 focus:border-brand focus:bg-white focus-visible:ring-3 focus-visible:ring-brand/30 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20"
                            />
                            <InputError
                                id="gallery-description-error"
                                message={form.errors.description}
                            />
                        </div>

                        <ImageUploadField
                            id="gallery-image-input"
                            name="image_path"
                            label="Foto Galeri"
                            required={editingItem === null}
                            requiredLabel={
                                editingItem !== null
                                    ? '(Opsional saat edit)'
                                    : '(Wajib)'
                            }
                            value={form.data.image_path}
                            onChange={handleFileChange}
                            currentImageUrl={editingItem?.image_url ?? null}
                            hasExistingImage={editingItem !== null}
                            processing={form.processing}
                            error={form.errors.image_path}
                            statusText={imageStatusText}
                            previewAlt="Preview foto galeri"
                            uploadButtonLabel="Pilih Foto"
                            replaceButtonLabel="Ganti Foto"
                            previewTestId="gallery-image-preview"
                            inputTestId="gallery-image-input"
                            uploadButtonTestId="upload-gallery-image-button"
                            clearButtonTestId="clear-selected-gallery-image-button"
                            statusTestId="gallery-image-status"
                            errorId="gallery-image-error"
                        />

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
                                data-test="save-gallery-button"
                                className="h-auto rounded-full bg-brand px-6 py-2.5 text-xs font-semibold text-white hover:bg-brand-hover focus-visible:ring-brand/40"
                            >
                                {editingItem !== null
                                    ? 'Simpan Perubahan'
                                    : 'Simpan Foto'}
                            </ProcessingButton>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={deletingItem !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        closeDeleteDialog();
                    }
                }}
                title={
                    deletingItem !== null
                        ? `Hapus Foto Galeri "${deletingItem.title}"?`
                        : 'Hapus Foto Galeri'
                }
                description={
                    deletingItem !== null
                        ? `Foto "${deletingItem.title}" beserta berkas gambarnya akan dihapus dari galeri publik secara permanen.`
                        : 'Foto galeri beserta berkas gambarnya akan dihapus secara permanen.'
                }
                confirmLabel="Hapus Foto"
                processingLabel="Menghapus..."
                processing={deleteForm.processing}
                onConfirm={handleDeleteConfirm}
                onCloseAutoFocus={deleteDialogFocus.onCloseAutoFocus}
                confirmTestId="confirm-delete-gallery-button"
            />
        </>
    );
}
