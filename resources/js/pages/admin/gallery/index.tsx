import { Head, Link, useForm } from '@inertiajs/react';
import { ImageIcon, Pencil, Plus, Trash2, Upload } from 'lucide-react';
import type { ChangeEvent, FormEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/GalleryItemController';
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

type AdminGalleryItem = {
    id: number;
    title: string;
    description: string;
    image_url: string;
};

type PaginationLink = {
    label: string;
    url: string | null;
    active: boolean;
};

type GalleryPagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
};

type AdminGalleryProps = {
    items: AdminGalleryItem[];
    pagination: GalleryPagination;
};

type GalleryFormData = {
    title: string;
    description: string;
    image_path: File | null;
};

const MAX_TITLE_LENGTH = 255;
const MAX_DESCRIPTION_LENGTH = 5000;

function AdminGalleryPagination({
    pagination,
}: {
    pagination: GalleryPagination;
}) {
    if (pagination.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label="Navigasi halaman galeri"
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
                foto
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
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);

    const fileInputRef = useRef<HTMLInputElement | null>(null);

    const form = useForm<GalleryFormData>({
        title: '',
        description: '',
        image_path: null,
    });

    const deleteForm = useForm<Record<string, never>>({});

    useEffect(() => {
        if (form.data.image_path === null) {
            setPreviewUrl(null);

            return;
        }

        const objectUrl = URL.createObjectURL(form.data.image_path);
        setPreviewUrl(objectUrl);

        return () => {
            URL.revokeObjectURL(objectUrl);
        };
    }, [form.data.image_path]);

    const clearFileInput = (): void => {
        if (fileInputRef.current !== null) {
            fileInputRef.current.value = '';
        }
    };

    const openCreateModal = (): void => {
        clearFileInput();
        setEditingItem(null);
        form.setData({ title: '', description: '', image_path: null });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const openEditModal = (item: AdminGalleryItem): void => {
        clearFileInput();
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

        clearFileInput();
        setFormModalOpen(false);
        setEditingItem(null);
        form.setData('image_path', null);
        form.clearErrors();
    };

    const handleFileChange = (event: ChangeEvent<HTMLInputElement>): void => {
        const selectedFile = event.target.files?.[0] ?? null;

        if (selectedFile === null) {
            return;
        }

        form.clearErrors('image_path');
        form.setData('image_path', selectedFile);
    };

    const handleClearSelectedFile = (): void => {
        clearFileInput();
        form.clearErrors('image_path');
        form.setData('image_path', null);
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
                clearFileInput();
                setFormModalOpen(false);
                setEditingItem(null);
                form.setData({
                    title: '',
                    description: '',
                    image_path: null,
                });
            },
            onError: () => {
                toast.error(
                    'Gagal menyimpan foto galeri. Periksa kembali isian formulir.',
                );
            },
            onHttpException: () => {
                toast.error(
                    'Terjadi kesalahan server saat menyimpan foto galeri.',
                );
            },
            onNetworkError: () => {
                toast.error('Koneksi terganggu. Silakan coba lagi.');
            },
        });
    };

    const openDeleteDialog = (item: AdminGalleryItem): void => {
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
            onHttpException: () => {
                toast.error(
                    'Terjadi kesalahan server saat menghapus foto galeri.',
                );
            },
            onNetworkError: () => {
                toast.error('Koneksi terganggu. Silakan coba lagi.');
            },
        });
    };

    const modalPreviewSrc =
        previewUrl !== null
            ? previewUrl
            : editingItem !== null
              ? editingItem.image_url
              : SMART_IMAGE_FALLBACK;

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
            <Head title="Galeri" />

            <div className="flex flex-col gap-6">
                <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-semibold text-brand">
                            Dokumentasi Visual
                        </p>
                        <h1 className="mt-1 font-display text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                            Kelola Galeri
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                            Unggah foto dokumentasi kegiatan OSIS beserta judul
                            dan keterangan. Setiap foto galeri wajib memiliki
                            gambar yang dapat dilihat publik.
                        </p>
                    </div>

                    <Button
                        type="button"
                        onClick={openCreateModal}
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
                        <div
                            className="px-6 py-12 text-center sm:py-16"
                            data-test="gallery-empty-state"
                        >
                            <span className="mx-auto mb-4 flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                                <ImageIcon
                                    className="size-6"
                                    aria-hidden="true"
                                />
                            </span>
                            <h3 className="font-display text-base font-bold text-slate-900">
                                Belum ada foto galeri
                            </h3>
                            <p className="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-slate-500 sm:text-sm">
                                Unggah foto dokumentasi kegiatan pertama untuk
                                menampilkannya pada halaman galeri publik.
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
                                    Unggah Foto Pertama
                                </Button>
                            </div>
                        </div>
                    ) : (
                        <>
                            <div
                                data-test="gallery-grid"
                                className="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3"
                            >
                                {items.map((item) => (
                                    <article
                                        key={item.id}
                                        data-test="gallery-card"
                                        className="flex flex-col overflow-hidden rounded-3xl border border-slate-200/80 bg-white"
                                    >
                                        <div className="aspect-[4/3] overflow-hidden bg-slate-100">
                                            <SmartImage
                                                src={item.image_url}
                                                alt={item.title}
                                                className="h-full w-full object-cover"
                                            />
                                        </div>

                                        <div className="flex flex-1 flex-col justify-between">
                                            <div className="p-5">
                                                <h3 className="font-display text-sm font-bold text-slate-900">
                                                    {item.title}
                                                </h3>
                                                <p className="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-500">
                                                    {item.description}
                                                </p>
                                            </div>

                                            <div className="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-3.5">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        openEditModal(item)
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
                                                    onClick={() =>
                                                        openDeleteDialog(item)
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
                                            </div>
                                        </div>
                                    </article>
                                ))}
                            </div>

                            <AdminGalleryPagination pagination={pagination} />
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
                                aria-invalid={
                                    form.errors.title ? true : undefined
                                }
                                aria-describedby={
                                    form.errors.title
                                        ? 'gallery-title-error'
                                        : undefined
                                }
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
                                aria-invalid={
                                    form.errors.description ? true : undefined
                                }
                                aria-describedby={
                                    form.errors.description
                                        ? 'gallery-description-error'
                                        : undefined
                                }
                                className="w-full rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm text-slate-900 transition outline-none placeholder:text-slate-400 focus:border-brand focus:bg-white focus-visible:ring-3 focus-visible:ring-brand/30 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20"
                            />
                            <InputError
                                id="gallery-description-error"
                                message={form.errors.description}
                            />
                        </div>

                        <div className="space-y-2">
                            <Label className="text-xs font-semibold text-slate-700">
                                Foto Galeri{' '}
                                {editingItem !== null
                                    ? '(Opsional saat edit)'
                                    : '(Wajib)'}
                            </Label>
                            <div className="flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 sm:flex-row sm:items-center">
                                <SmartImage
                                    src={modalPreviewSrc}
                                    alt="Preview foto galeri"
                                    data-test="gallery-image-preview"
                                    className="h-20 w-28 shrink-0 rounded-2xl border border-slate-200 object-cover"
                                />
                                <div className="min-w-0 flex-1 space-y-2">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <input
                                            ref={fileInputRef}
                                            id="gallery-image-input"
                                            name="image_path"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            disabled={form.processing}
                                            onChange={handleFileChange}
                                            data-test="gallery-image-input"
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
                                            data-test="upload-gallery-image-button"
                                            className="h-auto rounded-full border-blue-200 bg-brand-soft px-3.5 py-2 text-xs font-semibold text-brand hover:bg-blue-100/80 hover:text-brand"
                                        >
                                            <Upload
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                            {editingItem !== null
                                                ? 'Ganti Foto'
                                                : 'Pilih Foto'}
                                        </Button>

                                        {form.data.image_path !== null && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                disabled={form.processing}
                                                onClick={
                                                    handleClearSelectedFile
                                                }
                                                data-test="clear-selected-gallery-image-button"
                                                className="h-auto rounded-full px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200/70"
                                            >
                                                Batalkan Pilihan
                                            </Button>
                                        )}
                                    </div>

                                    <p
                                        data-test="gallery-image-status"
                                        className="text-[11px] leading-relaxed text-slate-600"
                                    >
                                        {imageStatusText}
                                    </p>
                                    <p className="text-[11px] text-slate-400">
                                        Format JPG, PNG, atau WebP. Maksimal 5
                                        MB.
                                    </p>
                                </div>
                            </div>
                            <InputError
                                id="gallery-image-error"
                                message={form.errors.image_path}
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
                                data-test="save-gallery-button"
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
                                    : editingItem !== null
                                      ? 'Simpan Perubahan'
                                      : 'Simpan Foto'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={deletingItem !== null}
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
                            {deletingItem !== null
                                ? `Hapus Foto Galeri "${deletingItem.title}"?`
                                : 'Hapus Foto Galeri'}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            {deletingItem !== null
                                ? `Foto "${deletingItem.title}" beserta berkas gambarnya akan dihapus dari galeri publik secara permanen.`
                                : 'Foto galeri beserta berkas gambarnya akan dihapus secara permanen.'}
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
                            data-test="confirm-delete-gallery-button"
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
                                : 'Hapus Foto'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
