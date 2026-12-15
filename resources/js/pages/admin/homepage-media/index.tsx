import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    Check,
    ImageIcon,
    Pencil,
    Plus,
    Sparkles,
    Trash2,
    Upload,
} from 'lucide-react';
import type { ChangeEvent, FormEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import {
    activate,
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/HomepageMediaController';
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

type HomepageSlotKey = 'hero' | 'banner';

type HomepageSlotSummary = {
    slot: HomepageSlotKey;
    label: string;
    media_id: number | null;
    title: string | null;
    image_url: string;
    is_placeholder: boolean;
    has_active_media: boolean;
};

type AdminHomepageMediaItem = {
    id: number;
    title: string;
    position: HomepageSlotKey;
    position_label: string;
    image_url: string;
    is_active_hero: boolean;
    is_active_banner: boolean;
};

type GalleryPickerItem = {
    id: number;
    title: string;
    image_url: string;
};

type PaginationLink = {
    label: string;
    url: string | null;
    active: boolean;
};

type HomepageMediaPagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
};

type AdminHomepageMediaProps = {
    slots: {
        hero: HomepageSlotSummary;
        banner: HomepageSlotSummary;
    };
    items: AdminHomepageMediaItem[];
    pagination: HomepageMediaPagination;
    galleryItems: GalleryPickerItem[];
};

type ImageSource = 'keep' | 'upload' | 'gallery';

type HomepageMediaFormData = {
    title: string;
    position: HomepageSlotKey;
    image_path: File | null;
    source_gallery_item_id: number | null;
};

const MAX_TITLE_LENGTH = 255;

function AdminHomepageMediaPagination({
    pagination,
}: {
    pagination: HomepageMediaPagination;
}) {
    if (pagination.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label="Navigasi halaman media beranda"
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

function SlotPreviewCard({
    slotKey,
    slotData,
    badgeLabel,
    heading,
    description,
    previewClassName,
    hasLibraryItems,
    onAddNew,
    onJumpToLibrary,
}: {
    slotKey: HomepageSlotKey;
    slotData: HomepageSlotSummary;
    badgeLabel: string;
    heading: string;
    description: string;
    previewClassName: string;
    hasLibraryItems: boolean;
    onAddNew: (defaultPosition: HomepageSlotKey) => void;
    onJumpToLibrary: () => void;
}) {
    const isHero = slotKey === 'hero';
    const isFallbackOnly = !slotData.has_active_media;
    const isMissingFileFallback =
        slotData.has_active_media && slotData.is_placeholder;

    return (
        <section
            aria-labelledby={`slot-heading-${slotKey}`}
            data-test={`slot-card-${slotKey}`}
            className="flex flex-col justify-between overflow-hidden rounded-3xl border border-slate-200/80 bg-white"
        >
            <div>
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div className="min-w-0">
                        <span
                            className={`mb-1 inline-block rounded-full px-2.5 py-0.5 text-[10px] font-bold tracking-wider uppercase ${
                                isHero
                                    ? 'bg-brand-soft text-brand'
                                    : 'bg-slate-900 text-white'
                            }`}
                        >
                            {badgeLabel}
                        </span>
                        <h2
                            id={`slot-heading-${slotKey}`}
                            className="font-display text-base font-bold text-slate-900"
                        >
                            {heading}
                        </h2>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        {hasLibraryItems && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={onJumpToLibrary}
                                className="h-auto rounded-full border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:border-brand hover:text-brand focus-visible:ring-brand/40"
                            >
                                Pilih Koleksi
                            </Button>
                        )}
                        <Button
                            type="button"
                            size="sm"
                            onClick={() => onAddNew(slotKey)}
                            data-test={`change-slot-${slotKey}-button`}
                            className="h-auto rounded-full bg-brand px-3.5 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-brand-hover focus-visible:ring-brand/40"
                        >
                            <Upload className="size-3.5" aria-hidden="true" />
                            Ganti Foto
                        </Button>
                    </div>
                </div>

                <div className="p-5">
                    <div
                        className={`aspect-[16/10] overflow-hidden rounded-2xl border border-slate-100 ${previewClassName}`}
                    >
                        <SmartImage
                            src={slotData.image_url}
                            alt={
                                slotData.title ??
                                `Preview ${slotData.label} Beranda`
                            }
                            className={`h-full w-full object-cover ${
                                isHero ? 'object-top' : ''
                            }`}
                        />
                    </div>

                    <div className="mt-3.5 flex flex-wrap items-center justify-between gap-2">
                        <div className="min-w-0">
                            {slotData.title !== null ? (
                                <p
                                    data-test={`slot-title-${slotKey}`}
                                    className="truncate font-display text-sm font-bold text-slate-900"
                                >
                                    {slotData.title}
                                </p>
                            ) : (
                                <p
                                    data-test={`slot-title-${slotKey}`}
                                    className="text-xs font-semibold text-slate-500"
                                >
                                    Belum ada foto aktif dipilih
                                </p>
                            )}
                        </div>

                        {isFallbackOnly ? (
                            <Badge
                                variant="outline"
                                data-test={`slot-status-${slotKey}`}
                                className="rounded-full border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600"
                            >
                                Gambar Cadangan
                            </Badge>
                        ) : isMissingFileFallback ? (
                            <Badge
                                variant="outline"
                                data-test={`slot-status-${slotKey}`}
                                className="rounded-full border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700"
                            >
                                Berkas Hilang • Cadangan
                            </Badge>
                        ) : (
                            <Badge
                                variant="outline"
                                data-test={`slot-status-${slotKey}`}
                                className="rounded-full border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700"
                            >
                                Aktif di Beranda
                            </Badge>
                        )}
                    </div>

                    <p className="mt-2 text-xs leading-relaxed text-slate-500">
                        {description}
                    </p>
                </div>
            </div>
        </section>
    );
}

export default function AdminHomepageMediaIndex({
    slots,
    items,
    pagination,
    galleryItems,
}: AdminHomepageMediaProps) {
    const [formModalOpen, setFormModalOpen] = useState(false);
    const [editingItem, setEditingItem] =
        useState<AdminHomepageMediaItem | null>(null);
    const [deletingItem, setDeletingItem] =
        useState<AdminHomepageMediaItem | null>(null);
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);
    const [imageSource, setImageSource] = useState<ImageSource>('upload');
    const [imageSourceError, setImageSourceError] = useState<string | null>(
        null,
    );
    const [gallerySearch, setGallerySearch] = useState('');
    const [activatingKey, setActivatingKey] = useState<string | null>(null);

    const fileInputRef = useRef<HTMLInputElement | null>(null);
    const librarySectionRef = useRef<HTMLElement | null>(null);

    const form = useForm<HomepageMediaFormData>({
        title: '',
        position: 'hero',
        image_path: null,
        source_gallery_item_id: null,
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

    const resetFormState = (
        defaultPosition: HomepageSlotKey = 'hero',
    ): void => {
        clearFileInput();
        setImageSource('upload');
        setImageSourceError(null);
        setGallerySearch('');
        form.setData({
            title: '',
            position: defaultPosition,
            image_path: null,
            source_gallery_item_id: null,
        });
    };

    const openCreateModal = (
        defaultPosition: HomepageSlotKey = 'hero',
    ): void => {
        clearFileInput();
        setEditingItem(null);
        setImageSource('upload');
        setImageSourceError(null);
        setGallerySearch('');
        form.setData({
            title: '',
            position: defaultPosition,
            image_path: null,
            source_gallery_item_id: null,
        });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const openEditModal = (item: AdminHomepageMediaItem): void => {
        clearFileInput();
        setEditingItem(item);
        setImageSource('keep');
        setImageSourceError(null);
        setGallerySearch('');
        form.setData({
            title: item.title,
            position: item.position,
            image_path: null,
            source_gallery_item_id: null,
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
        resetFormState();
        form.clearErrors();
    };

    const selectImageSource = (nextSource: ImageSource): void => {
        setImageSource(nextSource);
        setImageSourceError(null);
        form.clearErrors('image_path');
        form.clearErrors('source_gallery_item_id');

        if (nextSource !== 'upload') {
            clearFileInput();
            form.setData('image_path', null);
        }

        if (nextSource !== 'gallery') {
            form.setData('source_gallery_item_id', null);
        }
    };

    const handleFileChange = (event: ChangeEvent<HTMLInputElement>): void => {
        const selectedFile = event.target.files?.[0] ?? null;

        if (selectedFile === null) {
            return;
        }

        setImageSourceError(null);
        form.clearErrors('image_path');
        form.setData('image_path', selectedFile);
    };

    const handleClearSelectedFile = (): void => {
        clearFileInput();
        form.clearErrors('image_path');
        form.setData('image_path', null);
    };

    const handleGallerySelect = (galleryItem: GalleryPickerItem): void => {
        setImageSourceError(null);
        form.clearErrors('source_gallery_item_id');
        form.setData('source_gallery_item_id', galleryItem.id);
    };

    const selectedGalleryItem = galleryItems.find(
        (galleryItem) => galleryItem.id === form.data.source_gallery_item_id,
    );

    const filteredGalleryItems = galleryItems.filter((galleryItem) =>
        galleryItem.title
            .toLowerCase()
            .includes(gallerySearch.trim().toLowerCase()),
    );

    const handleFormSubmit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        if (imageSource === 'upload' && form.data.image_path === null) {
            setImageSourceError('Pilih file foto yang ingin diunggah.');

            return;
        }

        if (
            imageSource === 'gallery' &&
            form.data.source_gallery_item_id === null
        ) {
            setImageSourceError(
                'Pilih salah satu foto dari galeri terlebih dahulu.',
            );

            return;
        }

        const isEditing = editingItem !== null;
        const targetUrl = isEditing ? update.url(editingItem.id) : store.url();

        form.transform((data) => {
            const payload: Record<string, unknown> = {
                title: data.title,
                position: data.position,
            };

            if (isEditing) {
                payload._method = 'PUT';
            }

            if (imageSource === 'upload' && data.image_path !== null) {
                payload.image_path = data.image_path;
            }

            if (
                imageSource === 'gallery' &&
                data.source_gallery_item_id !== null
            ) {
                payload.source_gallery_item_id = data.source_gallery_item_id;
            }

            return payload;
        });

        form.post(targetUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setFormModalOpen(false);
                setEditingItem(null);
                resetFormState();
            },
            onError: () => {
                toast.error(
                    'Gagal menyimpan foto beranda. Periksa kembali isian formulir.',
                );
            },
            onHttpException: () => {
                toast.error(
                    'Terjadi kesalahan server saat menyimpan foto beranda.',
                );
            },
            onNetworkError: () => {
                toast.error('Koneksi terganggu. Silakan coba lagi.');
            },
        });
    };

    const handleActivateSlot = (
        item: AdminHomepageMediaItem,
        slot: HomepageSlotKey,
    ): void => {
        if (activatingKey !== null) {
            return;
        }

        const key = `${item.id}-${slot}`;
        setActivatingKey(key);

        router.post(
            activate.url(item.id),
            { slot },
            {
                preserveScroll: true,
                onFinish: () => {
                    setActivatingKey(null);
                },
                onError: () => {
                    toast.error('Gagal memasang foto ke slot beranda.');
                },
                onHttpException: () => {
                    toast.error(
                        'Terjadi kesalahan server saat memasang foto beranda.',
                    );
                },
                onNetworkError: () => {
                    toast.error('Koneksi terganggu. Silakan coba lagi.');
                },
            },
        );
    };

    const openDeleteDialog = (item: AdminHomepageMediaItem): void => {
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
                    'Terjadi kesalahan server saat menghapus foto beranda.',
                );
            },
            onNetworkError: () => {
                toast.error('Koneksi terganggu. Silakan coba lagi.');
            },
        });
    };

    const jumpToLibrary = (): void => {
        librarySectionRef.current?.scrollIntoView({ behavior: 'smooth' });
    };

    let modalPreviewSrc = SMART_IMAGE_FALLBACK;

    if (imageSource === 'upload' && previewUrl !== null) {
        modalPreviewSrc = previewUrl;
    } else if (imageSource === 'gallery' && selectedGalleryItem !== undefined) {
        modalPreviewSrc = selectedGalleryItem.image_url;
    } else if (editingItem !== null) {
        modalPreviewSrc = editingItem.image_url;
    }

    let imageStatusText =
        'Pilih file JPG, PNG, atau WebP (maksimal 5 MB) untuk diunggah.';

    if (imageSource === 'upload' && form.data.image_path !== null) {
        imageStatusText = `Foto baru terpilih: ${form.data.image_path.name} (belum disimpan).`;
    } else if (imageSource === 'gallery' && selectedGalleryItem !== undefined) {
        imageStatusText = `Foto galeri "${selectedGalleryItem.title}" akan disalin ke pustaka media beranda, sehingga foto galeri aslinya tetap aman.`;
    } else if (imageSource === 'gallery') {
        imageStatusText =
            'Pilih salah satu foto dari galeri yang tersedia di bawah.';
    } else if (editingItem !== null && imageSource === 'keep') {
        imageStatusText =
            'Foto saat ini tetap dipakai. Pilih sumber baru hanya jika ingin menggantinya.';
    }

    let deleteWarningMessage: string | null = null;

    if (deletingItem !== null) {
        if (deletingItem.is_active_hero && deletingItem.is_active_banner) {
            deleteWarningMessage =
                'Foto ini sedang aktif pada Hero Utama dan Banner Pengenalan. Menghapusnya akan mengosongkan kedua slot dan mengembalikan gambar cadangan di halaman Beranda publik.';
        } else if (deletingItem.is_active_hero) {
            deleteWarningMessage =
                'Foto ini sedang aktif pada slot Hero Utama. Menghapusnya akan mengosongkan slot Hero dan mengembalikan gambar cadangan di halaman Beranda publik.';
        } else if (deletingItem.is_active_banner) {
            deleteWarningMessage =
                'Foto ini sedang aktif pada slot Banner Pengenalan. Menghapusnya akan mengosongkan slot Banner dan mengembalikan gambar cadangan di halaman Beranda publik.';
        }
    }

    return (
        <>
            <Head title="Beranda Media" />

            <div className="flex flex-col gap-6">
                <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-semibold text-brand">
                            Tampilan Halaman Beranda
                        </p>
                        <h1 className="mt-1 font-display text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                            Kelola Media Beranda
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                            Atur foto Hero Utama dan Banner Pengenalan pada
                            halaman Beranda publik. Anda dapat mengunggah foto
                            baru atau menyalin foto dari Galeri ke pustaka
                            media.
                        </p>
                    </div>

                    <Button
                        type="button"
                        onClick={() => openCreateModal('hero')}
                        data-test="add-homepage-media-button"
                        className="h-auto w-full rounded-full bg-brand px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-hover focus-visible:ring-brand/40 sm:w-auto"
                    >
                        <Plus className="size-4" aria-hidden="true" />
                        Tambah Foto Baru
                    </Button>
                </header>

                <div className="grid grid-cols-1 gap-5 lg:grid-cols-2 lg:gap-6">
                    <SlotPreviewCard
                        slotKey="hero"
                        slotData={slots.hero}
                        badgeLabel="Slot Foto 1 • Bagian Atas"
                        heading="Foto Utama Hero Beranda"
                        description="Ditampilkan di sisi kanan bagian pembuka halaman Beranda publik."
                        previewClassName="bg-[#EEF2F6]"
                        hasLibraryItems={items.length > 0}
                        onAddNew={openCreateModal}
                        onJumpToLibrary={jumpToLibrary}
                    />

                    <SlotPreviewCard
                        slotKey="banner"
                        slotData={slots.banner}
                        badgeLabel="Slot Foto 2 • Banner Gelap"
                        heading="Foto Banner Pengenalan OSIS"
                        description="Ditampilkan di sisi kanan kartu pengenalan gelap pada halaman Beranda publik."
                        previewClassName="bg-ink"
                        hasLibraryItems={items.length > 0}
                        onAddNew={openCreateModal}
                        onJumpToLibrary={jumpToLibrary}
                    />
                </div>

                <section
                    ref={librarySectionRef}
                    id="homepage-media-library"
                    aria-labelledby="admin-homepage-media-list-heading"
                    className="overflow-hidden rounded-3xl border border-slate-200/70 bg-white"
                >
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6 sm:py-5">
                        <div>
                            <h2
                                id="admin-homepage-media-list-heading"
                                className="font-display text-base font-bold text-slate-900 sm:text-lg"
                            >
                                Pustaka &amp; Riwayat Foto Beranda
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-500">
                                Pasang foto mana saja ke Hero atau Banner kapan
                                pun. Satu foto juga dapat mengisi kedua slot
                                sekaligus.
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
                            data-test="homepage-media-empty-state"
                        >
                            <span className="mx-auto mb-4 flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                                <ImageIcon
                                    className="size-6"
                                    aria-hidden="true"
                                />
                            </span>
                            <h3 className="font-display text-base font-bold text-slate-900">
                                Pustaka media beranda masih kosong
                            </h3>
                            <p className="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-slate-500 sm:text-sm">
                                Tambahkan foto baru atau pilih foto dari Galeri
                                untuk dipasang sebagai Hero Utama atau Banner
                                Pengenalan di halaman Beranda.
                            </p>
                            <div className="mt-5">
                                <Button
                                    type="button"
                                    onClick={() => openCreateModal('hero')}
                                    className="h-auto rounded-full bg-brand px-5 py-2.5 text-xs font-semibold text-white hover:bg-brand-hover focus-visible:ring-brand/40"
                                >
                                    <Plus
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                    Tambah Foto Pertama
                                </Button>
                            </div>
                        </div>
                    ) : (
                        <>
                            <div
                                data-test="homepage-media-grid"
                                className="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3"
                            >
                                {items.map((item) => {
                                    const isBothActive =
                                        item.is_active_hero &&
                                        item.is_active_banner;
                                    const isHeroPending =
                                        activatingKey === `${item.id}-hero`;
                                    const isBannerPending =
                                        activatingKey === `${item.id}-banner`;

                                    return (
                                        <article
                                            key={item.id}
                                            data-test="homepage-media-card"
                                            className="flex flex-col justify-between overflow-hidden rounded-3xl border border-slate-200/80 bg-slate-50/60"
                                        >
                                            <div>
                                                <div className="relative aspect-[16/10] overflow-hidden bg-slate-200">
                                                    <SmartImage
                                                        src={item.image_url}
                                                        alt={item.title}
                                                        className="h-full w-full object-cover object-top"
                                                    />
                                                    {(item.is_active_hero ||
                                                        item.is_active_banner) && (
                                                        <div className="absolute top-2.5 left-2.5 flex flex-wrap gap-1.5">
                                                            {isBothActive ? (
                                                                <span
                                                                    data-test={`badge-both-${item.id}`}
                                                                    className="rounded-full bg-brand px-2.5 py-0.5 text-[10px] font-bold text-white shadow-2xs"
                                                                >
                                                                    Aktif di
                                                                    Hero &amp;
                                                                    Banner
                                                                </span>
                                                            ) : (
                                                                <>
                                                                    {item.is_active_hero && (
                                                                        <span
                                                                            data-test={`badge-hero-${item.id}`}
                                                                            className="rounded-full bg-brand px-2.5 py-0.5 text-[10px] font-bold text-white shadow-2xs"
                                                                        >
                                                                            Aktif
                                                                            di
                                                                            Hero
                                                                        </span>
                                                                    )}
                                                                    {item.is_active_banner && (
                                                                        <span
                                                                            data-test={`badge-banner-${item.id}`}
                                                                            className="rounded-full bg-slate-900 px-2.5 py-0.5 text-[10px] font-bold text-white shadow-2xs"
                                                                        >
                                                                            Aktif
                                                                            di
                                                                            Banner
                                                                        </span>
                                                                    )}
                                                                </>
                                                            )}
                                                        </div>
                                                    )}
                                                </div>

                                                <div className="p-4">
                                                    <h3 className="line-clamp-1 font-display text-sm font-bold text-slate-900">
                                                        {item.title}
                                                    </h3>
                                                    <p className="mt-0.5 text-[11px] text-slate-500">
                                                        Rekomendasi:{' '}
                                                        {item.position_label}
                                                    </p>

                                                    <div className="mt-3 grid grid-cols-2 gap-2">
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            disabled={
                                                                activatingKey !==
                                                                null
                                                            }
                                                            onClick={() =>
                                                                handleActivateSlot(
                                                                    item,
                                                                    'hero',
                                                                )
                                                            }
                                                            aria-pressed={
                                                                item.is_active_hero
                                                            }
                                                            data-test={`activate-hero-${item.id}`}
                                                            className={`h-auto rounded-xl px-2.5 py-1.5 text-[11px] font-semibold transition ${
                                                                item.is_active_hero
                                                                    ? 'border-blue-200 bg-brand-soft text-brand hover:bg-blue-100/70 hover:text-brand'
                                                                    : 'border-slate-200 bg-white text-slate-700 hover:border-brand hover:text-brand'
                                                            }`}
                                                        >
                                                            {isHeroPending ? (
                                                                <Spinner
                                                                    className="size-3"
                                                                    aria-hidden="true"
                                                                />
                                                            ) : item.is_active_hero ? (
                                                                <Check
                                                                    className="size-3"
                                                                    aria-hidden="true"
                                                                />
                                                            ) : null}
                                                            {item.is_active_hero
                                                                ? 'Dipakai Hero'
                                                                : 'Pasang ke Hero'}
                                                        </Button>

                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            disabled={
                                                                activatingKey !==
                                                                null
                                                            }
                                                            onClick={() =>
                                                                handleActivateSlot(
                                                                    item,
                                                                    'banner',
                                                                )
                                                            }
                                                            aria-pressed={
                                                                item.is_active_banner
                                                            }
                                                            data-test={`activate-banner-${item.id}`}
                                                            className={`h-auto rounded-xl px-2.5 py-1.5 text-[11px] font-semibold transition ${
                                                                item.is_active_banner
                                                                    ? 'border-slate-900 bg-slate-900 text-white hover:bg-slate-800 hover:text-white'
                                                                    : 'border-slate-200 bg-white text-slate-700 hover:border-slate-900 hover:text-slate-900'
                                                            }`}
                                                        >
                                                            {isBannerPending ? (
                                                                <Spinner
                                                                    className="size-3"
                                                                    aria-hidden="true"
                                                                />
                                                            ) : item.is_active_banner ? (
                                                                <Check
                                                                    className="size-3"
                                                                    aria-hidden="true"
                                                                />
                                                            ) : null}
                                                            {item.is_active_banner
                                                                ? 'Dipakai Banner'
                                                                : 'Pasang ke Banner'}
                                                        </Button>
                                                    </div>
                                                </div>
                                            </div>

                                            <div className="flex items-center justify-end gap-2 border-t border-slate-100 bg-white px-4 py-3">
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
                                        </article>
                                    );
                                })}
                            </div>

                            <AdminHomepageMediaPagination
                                pagination={pagination}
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
                    className="max-h-[90vh] overflow-y-auto rounded-3xl border-slate-200 bg-white p-6 sm:max-w-xl"
                >
                    <DialogHeader>
                        <DialogTitle className="font-display text-lg font-bold text-slate-900">
                            {editingItem !== null
                                ? 'Ubah Foto Beranda'
                                : 'Tambah Foto Beranda'}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-500">
                            {editingItem !== null
                                ? 'Perbarui judul atau rekomendasi posisi foto. Foto saat ini tetap dipakai kecuali Anda memilih sumber pengganti.'
                                : 'Tambahkan foto ke pustaka media beranda dengan mengunggah berkas gambar atau menyalin foto yang sudah ada di Galeri.'}
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleFormSubmit} className="space-y-4">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="grid gap-1.5">
                                <Label
                                    htmlFor="homepage-media-title"
                                    className="text-xs font-semibold text-slate-700"
                                >
                                    Judul / Label Foto
                                </Label>
                                <Input
                                    id="homepage-media-title"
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
                                    placeholder="Contoh: Pengurus OSIS 2026"
                                    aria-invalid={
                                        form.errors.title ? true : undefined
                                    }
                                    aria-describedby={
                                        form.errors.title
                                            ? 'homepage-media-title-error'
                                            : undefined
                                    }
                                    className="h-11 rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                                />
                                <InputError
                                    id="homepage-media-title-error"
                                    message={form.errors.title}
                                />
                            </div>

                            <div className="grid gap-1.5">
                                <Label
                                    htmlFor="homepage-media-position"
                                    className="text-xs font-semibold text-slate-700"
                                >
                                    Rekomendasi Posisi
                                </Label>
                                <Select
                                    value={form.data.position}
                                    disabled={form.processing}
                                    onValueChange={(value) =>
                                        form.setData(
                                            'position',
                                            value as HomepageSlotKey,
                                        )
                                    }
                                >
                                    <SelectTrigger
                                        id="homepage-media-position"
                                        data-test="homepage-media-position-select"
                                        aria-invalid={
                                            form.errors.position
                                                ? true
                                                : undefined
                                        }
                                        className="h-11 w-full rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                                    >
                                        <SelectValue placeholder="Pilih posisi" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="hero">
                                            Hero Utama
                                        </SelectItem>
                                        <SelectItem value="banner">
                                            Banner Pengenalan
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError
                                    id="homepage-media-position-error"
                                    message={form.errors.position}
                                />
                            </div>
                        </div>

                        <fieldset className="space-y-3">
                            <legend className="text-xs font-semibold text-slate-700">
                                Sumber Gambar{' '}
                                <span className="font-normal text-slate-500">
                                    {editingItem !== null
                                        ? '(Opsional saat edit)'
                                        : '(Wajib)'}
                                </span>
                            </legend>

                            <div className="space-y-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                                <div className="aspect-[16/9] overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
                                    <SmartImage
                                        src={modalPreviewSrc}
                                        alt="Preview foto beranda"
                                        data-test="homepage-media-image-preview"
                                        className="h-full w-full object-cover object-top"
                                    />
                                </div>

                                <div className="flex flex-wrap gap-2">
                                    {editingItem !== null && (
                                        <label
                                            className={`inline-flex cursor-pointer items-center gap-2 rounded-full border px-3.5 py-2 text-xs font-semibold transition ${
                                                imageSource === 'keep'
                                                    ? 'border-brand bg-brand-soft text-brand'
                                                    : 'border-slate-200 bg-white text-slate-600 hover:border-brand hover:text-brand'
                                            }`}
                                        >
                                            <input
                                                type="radio"
                                                name="image_source"
                                                value="keep"
                                                className="sr-only"
                                                checked={imageSource === 'keep'}
                                                disabled={form.processing}
                                                onChange={() =>
                                                    selectImageSource('keep')
                                                }
                                                data-test="homepage-media-source-keep"
                                            />
                                            <Sparkles
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                            Pertahankan Foto
                                        </label>
                                    )}

                                    <label
                                        className={`inline-flex cursor-pointer items-center gap-2 rounded-full border px-3.5 py-2 text-xs font-semibold transition ${
                                            imageSource === 'upload'
                                                ? 'border-brand bg-brand-soft text-brand'
                                                : 'border-slate-200 bg-white text-slate-600 hover:border-brand hover:text-brand'
                                        }`}
                                    >
                                        <input
                                            type="radio"
                                            name="image_source"
                                            value="upload"
                                            className="sr-only"
                                            checked={imageSource === 'upload'}
                                            disabled={form.processing}
                                            onChange={() =>
                                                selectImageSource('upload')
                                            }
                                            data-test="homepage-media-source-upload"
                                        />
                                        <Upload
                                            className="size-3.5"
                                            aria-hidden="true"
                                        />
                                        Unggah Gambar
                                    </label>

                                    <label
                                        className={`inline-flex cursor-pointer items-center gap-2 rounded-full border px-3.5 py-2 text-xs font-semibold transition ${
                                            imageSource === 'gallery'
                                                ? 'border-brand bg-brand-soft text-brand'
                                                : 'border-slate-200 bg-white text-slate-600 hover:border-brand hover:text-brand'
                                        }`}
                                    >
                                        <input
                                            type="radio"
                                            name="image_source"
                                            value="gallery"
                                            className="sr-only"
                                            checked={imageSource === 'gallery'}
                                            disabled={form.processing}
                                            onChange={() =>
                                                selectImageSource('gallery')
                                            }
                                            data-test="homepage-media-source-gallery"
                                        />
                                        <ImageIcon
                                            className="size-3.5"
                                            aria-hidden="true"
                                        />
                                        Pilih dari Galeri
                                    </label>
                                </div>

                                <p
                                    data-test="homepage-media-image-status"
                                    className="text-[11px] leading-relaxed text-slate-600"
                                >
                                    {imageStatusText}
                                </p>
                            </div>

                            {imageSource === 'upload' && (
                                <div className="space-y-2 rounded-2xl border border-slate-200/80 bg-white p-3.5">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <input
                                            ref={fileInputRef}
                                            id="homepage-media-image-input"
                                            name="image_path"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            disabled={form.processing}
                                            onChange={handleFileChange}
                                            data-test="homepage-media-image-input"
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
                                            data-test="upload-homepage-media-button"
                                            className="h-auto rounded-full border-blue-200 bg-brand-soft px-3.5 py-2 text-xs font-semibold text-brand hover:bg-blue-100/80 hover:text-brand"
                                        >
                                            <Upload
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                            {form.data.image_path !== null
                                                ? 'Ganti File'
                                                : 'Pilih File Foto'}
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

                            {imageSource === 'gallery' && (
                                <div className="space-y-2 rounded-2xl border border-slate-200/80 bg-white p-3.5">
                                    <Label
                                        htmlFor="homepage-media-gallery-search"
                                        className="text-[11px] font-semibold text-slate-600"
                                    >
                                        Cari foto galeri
                                    </Label>
                                    <Input
                                        id="homepage-media-gallery-search"
                                        type="search"
                                        disabled={form.processing}
                                        value={gallerySearch}
                                        onChange={(event) =>
                                            setGallerySearch(event.target.value)
                                        }
                                        placeholder="Ketik judul foto galeri..."
                                        className="h-10 rounded-xl border-slate-200 bg-slate-50/70 px-3 text-xs focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                                    />

                                    {galleryItems.length === 0 ? (
                                        <p className="rounded-xl bg-slate-50 px-3 py-2.5 text-[11px] leading-relaxed text-slate-500">
                                            Belum ada foto galeri yang dapat
                                            dipilih. Unggah foto baru atau
                                            tambahkan dokumentasi pada menu
                                            Galeri terlebih dahulu.
                                        </p>
                                    ) : filteredGalleryItems.length === 0 ? (
                                        <p className="rounded-xl bg-slate-50 px-3 py-2.5 text-[11px] text-slate-500">
                                            Tidak ada foto galeri yang cocok
                                            dengan pencarian.
                                        </p>
                                    ) : (
                                        <div
                                            role="group"
                                            aria-label="Pilihan foto galeri"
                                            data-test="homepage-media-gallery-picker"
                                            className="grid max-h-56 grid-cols-2 gap-2 overflow-y-auto pr-1 sm:grid-cols-3"
                                        >
                                            {filteredGalleryItems.map(
                                                (galleryItem) => {
                                                    const isSelected =
                                                        form.data
                                                            .source_gallery_item_id ===
                                                        galleryItem.id;

                                                    return (
                                                        <button
                                                            key={galleryItem.id}
                                                            type="button"
                                                            disabled={
                                                                form.processing
                                                            }
                                                            onClick={() =>
                                                                handleGallerySelect(
                                                                    galleryItem,
                                                                )
                                                            }
                                                            aria-pressed={
                                                                isSelected
                                                            }
                                                            data-test={`gallery-picker-option-${galleryItem.id}`}
                                                            className={`flex flex-col overflow-hidden rounded-xl border text-left transition ${
                                                                isSelected
                                                                    ? 'border-brand bg-brand-soft ring-2 ring-brand/20'
                                                                    : 'border-slate-200 bg-white hover:border-brand/60'
                                                            }`}
                                                        >
                                                            <div className="aspect-[16/10] w-full overflow-hidden bg-slate-100">
                                                                <SmartImage
                                                                    src={
                                                                        galleryItem.image_url
                                                                    }
                                                                    alt={
                                                                        galleryItem.title
                                                                    }
                                                                    className="h-full w-full object-cover"
                                                                />
                                                            </div>
                                                            <span className="line-clamp-1 px-2 py-1.5 text-[11px] font-semibold text-slate-700">
                                                                {
                                                                    galleryItem.title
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

                            <InputError
                                message={imageSourceError ?? undefined}
                            />
                            <InputError
                                message={
                                    form.errors.source_gallery_item_id ??
                                    form.errors.image_path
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
                                data-test="save-homepage-media-button"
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
                                ? `Hapus Foto "${deletingItem.title}"?`
                                : 'Hapus Foto Beranda'}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            {deletingItem !== null
                                ? `Foto "${deletingItem.title}" beserta berkas gambarnya akan dihapus dari pustaka media beranda secara permanen.`
                                : 'Foto beranda beserta berkas gambarnya akan dihapus secara permanen.'}
                        </DialogDescription>
                    </DialogHeader>

                    {deleteWarningMessage !== null && (
                        <Alert
                            variant="destructive"
                            data-test="delete-active-warning"
                            className="rounded-2xl border-amber-200 bg-amber-50 text-amber-900"
                        >
                            <AlertTriangle
                                className="size-4 text-amber-700"
                                aria-hidden="true"
                            />
                            <AlertTitle className="text-xs font-bold text-amber-900">
                                Foto sedang terpasang di Beranda
                            </AlertTitle>
                            <AlertDescription className="text-xs leading-relaxed text-amber-800">
                                {deleteWarningMessage}
                            </AlertDescription>
                        </Alert>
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
                            data-test="confirm-delete-homepage-media-button"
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
