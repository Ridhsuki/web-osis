import { Head, Link, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    Calendar,
    ExternalLink,
    Newspaper,
    Pencil,
    Plus,
    Trash2,
    Upload,
} from 'lucide-react';
import type { ChangeEvent, FormEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/NewsArticleController';
import InputError from '@/components/input-error';
import SmartImage, { SMART_IMAGE_FALLBACK } from '@/components/smart-image';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { formatIndonesianDate } from '@/lib/format-date';
import { show as newsShow } from '@/routes/news';

type AdminNewsArticle = {
    id: number;
    title: string;
    slug: string;
    content: string;
    excerpt: string;
    published_date: string;
    image_url: string;
    has_image: boolean;
    public_url: string;
};

type PaginationLink = {
    label: string;
    url: string | null;
    active: boolean;
};

type NewsPagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
};

type AdminNewsProps = {
    articles: AdminNewsArticle[];
    pagination: NewsPagination;
    default_published_date: string;
};

type NewsFormData = {
    title: string;
    published_date: string;
    content: string;
    image_path: File | null;
    regenerate_slug: boolean;
};

const MAX_TITLE_LENGTH = 255;
const MAX_CONTENT_LENGTH = 50000;

function AdminNewsPagination({ pagination }: { pagination: NewsPagination }) {
    if (pagination.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label="Navigasi halaman daftar berita"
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
                berita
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

export default function AdminNewsIndex({
    articles,
    pagination,
    default_published_date,
}: AdminNewsProps) {
    const [formModalOpen, setFormModalOpen] = useState(false);
    const [editingArticle, setEditingArticle] =
        useState<AdminNewsArticle | null>(null);
    const [deletingArticle, setDeletingArticle] =
        useState<AdminNewsArticle | null>(null);
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);

    const fileInputRef = useRef<HTMLInputElement | null>(null);

    const form = useForm<NewsFormData>({
        title: '',
        published_date: default_published_date,
        content: '',
        image_path: null,
        regenerate_slug: false,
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
        setEditingArticle(null);
        form.setData({
            title: '',
            published_date: default_published_date,
            content: '',
            image_path: null,
            regenerate_slug: false,
        });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const openEditModal = (article: AdminNewsArticle): void => {
        clearFileInput();
        setEditingArticle(article);
        form.setData({
            title: article.title,
            published_date: article.published_date,
            content: article.content,
            image_path: null,
            regenerate_slug: false,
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
        setEditingArticle(null);
        form.setData('image_path', null);
        form.setData('regenerate_slug', false);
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

        const isEditing = editingArticle !== null;
        const targetUrl = isEditing
            ? update.url(editingArticle.slug)
            : store.url();

        form.transform((data) =>
            isEditing ? { ...data, _method: 'PUT' } : data,
        );

        form.post(targetUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                clearFileInput();
                setFormModalOpen(false);
                setEditingArticle(null);
                form.setData({
                    title: '',
                    published_date: default_published_date,
                    content: '',
                    image_path: null,
                    regenerate_slug: false,
                });
            },
            onError: () => {
                toast.error(
                    'Gagal menyimpan berita. Periksa kembali isian formulir.',
                );
            },
            onHttpException: () => {
                toast.error('Terjadi kesalahan server saat menyimpan berita.');
            },
            onNetworkError: () => {
                toast.error('Koneksi terganggu. Silakan coba lagi.');
            },
        });
    };

    const openDeleteDialog = (article: AdminNewsArticle): void => {
        deleteForm.clearErrors();
        setDeletingArticle(article);
    };

    const closeDeleteDialog = (): void => {
        if (deleteForm.processing) {
            return;
        }

        setDeletingArticle(null);
        deleteForm.clearErrors();
    };

    const handleDeleteConfirm = (): void => {
        if (deletingArticle === null) {
            return;
        }

        deleteForm.delete(destroy.url(deletingArticle.slug), {
            preserveScroll: true,
            onSuccess: () => {
                setDeletingArticle(null);
                deleteForm.clearErrors();
            },
            onHttpException: () => {
                toast.error('Terjadi kesalahan server saat menghapus berita.');
            },
            onNetworkError: () => {
                toast.error('Koneksi terganggu. Silakan coba lagi.');
            },
        });
    };

    const modalPreviewSrc =
        previewUrl !== null
            ? previewUrl
            : editingArticle !== null
              ? editingArticle.image_url
              : SMART_IMAGE_FALLBACK;

    let imageStatusText = 'Menggunakan placeholder bawaan (sampul opsional).';
    if (form.data.image_path !== null) {
        imageStatusText = `Preview gambar baru: ${form.data.image_path.name} (belum disimpan).`;
    } else if (editingArticle !== null && editingArticle.has_image) {
        imageStatusText = 'Menggunakan gambar sampul tersimpan saat ini.';
    }

    return (
        <>
            <Head title="Berita" />

            <div className="flex flex-col gap-6">
                <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-semibold text-brand">
                            Publikasi &amp; Warta
                        </p>
                        <h1 className="mt-1 font-display text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                            Kelola Berita
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                            Publikasikan berita kegiatan OSIS, atur tanggal
                            penerbitan, unggah gambar sampul, dan kendalikan
                            pembaruan slug URL publik.
                        </p>
                    </div>

                    <Button
                        type="button"
                        onClick={openCreateModal}
                        data-test="add-news-button"
                        className="h-auto w-full rounded-full bg-brand px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-hover focus-visible:ring-brand/40 sm:w-auto"
                    >
                        <Plus className="size-4" aria-hidden="true" />
                        Tambah Berita
                    </Button>
                </header>

                <section
                    aria-labelledby="admin-news-list-heading"
                    className="overflow-hidden rounded-3xl border border-slate-200/70 bg-white"
                >
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6 sm:py-5">
                        <div>
                            <h2
                                id="admin-news-list-heading"
                                className="font-display text-base font-bold text-slate-900 sm:text-lg"
                            >
                                Daftar Berita &amp; Artikel
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-500">
                                Diurutkan dari tanggal publikasi terbaru; slug
                                artikel tetap stabil saat judul diubah kecuali
                                diperbarui secara eksplisit.
                            </p>
                        </div>

                        <Badge
                            variant="outline"
                            className="rounded-full border-blue-200 bg-brand-soft px-3 py-1 text-xs font-semibold text-brand"
                        >
                            {pagination.total} Berita
                        </Badge>
                    </div>

                    {articles.length === 0 ? (
                        <div
                            className="px-6 py-12 text-center sm:py-16"
                            data-test="news-empty-state"
                        >
                            <span className="mx-auto mb-4 flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                                <Newspaper
                                    className="size-6"
                                    aria-hidden="true"
                                />
                            </span>
                            <h3 className="font-display text-base font-bold text-slate-900">
                                Belum ada berita yang dipublikasikan
                            </h3>
                            <p className="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-slate-500 sm:text-sm">
                                Tambahkan artikel berita pertama untuk
                                menampilkan laporan kegiatan OSIS pada halaman
                                publik.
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
                                    Tambah Berita Pertama
                                </Button>
                            </div>
                        </div>
                    ) : (
                        <>
                            <div className="divide-y divide-slate-100 md:hidden">
                                {articles.map((article) => (
                                    <article
                                        key={article.id}
                                        data-test="news-mobile-card"
                                        className="space-y-3 p-4"
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="flex min-w-0 items-start gap-3">
                                                <SmartImage
                                                    src={article.image_url}
                                                    alt={`Sampul ${article.title}`}
                                                    className="h-14 w-16 shrink-0 rounded-xl object-cover"
                                                />
                                                <div className="min-w-0">
                                                    <p className="flex items-center gap-1.5 text-[11px] font-semibold text-brand">
                                                        <Calendar
                                                            className="size-3 shrink-0"
                                                            aria-hidden="true"
                                                        />
                                                        <time
                                                            dateTime={
                                                                article.published_date
                                                            }
                                                        >
                                                            {formatIndonesianDate(
                                                                article.published_date,
                                                            )}
                                                        </time>
                                                    </p>
                                                    <p className="mt-0.5 line-clamp-2 text-sm font-semibold text-slate-900">
                                                        {article.title}
                                                    </p>
                                                    <a
                                                        href={newsShow.url(
                                                            article.slug,
                                                        )}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="mt-1 inline-flex max-w-full items-center gap-1 text-[11px] font-medium text-slate-500 hover:text-brand"
                                                    >
                                                        <span className="truncate">
                                                            /berita/
                                                            {article.slug}
                                                        </span>
                                                        <ExternalLink
                                                            className="size-3 shrink-0"
                                                            aria-hidden="true"
                                                        />
                                                    </a>
                                                </div>
                                            </div>

                                            <div className="flex shrink-0 items-center gap-1">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    onClick={() =>
                                                        openEditModal(article)
                                                    }
                                                    aria-label={`Ubah ${article.title}`}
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
                                                            article,
                                                        )
                                                    }
                                                    aria-label={`Hapus ${article.title}`}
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
                                            {article.excerpt}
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
                                                Gambar &amp; Judul
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-6 py-3.5"
                                            >
                                                Tanggal Publikasi
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-6 py-3.5"
                                            >
                                                Slug Publik
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-6 py-3.5"
                                            >
                                                Ringkasan Isi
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
                                        {articles.map((article) => (
                                            <tr
                                                key={article.id}
                                                data-test="news-table-row"
                                                className="transition-colors hover:bg-slate-50/70"
                                            >
                                                <td className="px-6 py-4">
                                                    <div className="flex max-w-sm items-center gap-3.5">
                                                        <SmartImage
                                                            src={
                                                                article.image_url
                                                            }
                                                            alt={`Sampul ${article.title}`}
                                                            className="h-12 w-16 shrink-0 rounded-xl object-cover"
                                                        />
                                                        <span className="line-clamp-2 font-semibold text-slate-900">
                                                            {article.title}
                                                        </span>
                                                    </div>
                                                </td>
                                                <td className="px-6 py-4 text-xs font-medium whitespace-nowrap text-slate-600">
                                                    <time
                                                        dateTime={
                                                            article.published_date
                                                        }
                                                    >
                                                        {formatIndonesianDate(
                                                            article.published_date,
                                                        )}
                                                    </time>
                                                </td>
                                                <td className="max-w-[220px] px-6 py-4">
                                                    <a
                                                        href={newsShow.url(
                                                            article.slug,
                                                        )}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        title={`Buka /berita/${article.slug}`}
                                                        className="inline-flex max-w-full items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700 transition hover:bg-brand-soft hover:text-brand"
                                                    >
                                                        <span className="truncate">
                                                            {article.slug}
                                                        </span>
                                                        <ExternalLink
                                                            className="size-3 shrink-0"
                                                            aria-hidden="true"
                                                        />
                                                    </a>
                                                </td>
                                                <td className="max-w-xs truncate px-6 py-4 text-xs text-slate-500">
                                                    {article.excerpt}
                                                </td>
                                                <td className="px-6 py-4 text-right">
                                                    <div className="inline-flex items-center gap-1.5">
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() =>
                                                                openEditModal(
                                                                    article,
                                                                )
                                                            }
                                                            aria-label={`Ubah ${article.title}`}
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
                                                                    article,
                                                                )
                                                            }
                                                            aria-label={`Hapus ${article.title}`}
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

                            <AdminNewsPagination pagination={pagination} />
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
                            {editingArticle !== null
                                ? 'Ubah Artikel Berita'
                                : 'Tambah Berita Baru'}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-500">
                            {editingArticle !== null
                                ? 'Perbarui judul, tanggal publikasi, gambar sampul, atau isi artikel.'
                                : 'Lengkapi judul, tanggal publikasi, gambar sampul opsional, dan isi berita.'}
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleFormSubmit} className="space-y-4">
                        <div className="grid gap-1.5">
                            <Label
                                htmlFor="news-title"
                                className="text-xs font-semibold text-slate-700"
                            >
                                Judul Berita
                            </Label>
                            <Input
                                id="news-title"
                                name="title"
                                type="text"
                                required
                                maxLength={MAX_TITLE_LENGTH}
                                disabled={form.processing}
                                value={form.data.title}
                                onChange={(event) =>
                                    form.setData('title', event.target.value)
                                }
                                placeholder="Masukkan judul artikel berita..."
                                aria-invalid={
                                    form.errors.title ? true : undefined
                                }
                                aria-describedby={
                                    form.errors.title
                                        ? 'news-title-error'
                                        : undefined
                                }
                                className="h-11 rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                            />
                            <InputError
                                id="news-title-error"
                                message={form.errors.title}
                            />
                        </div>

                        <div className="grid gap-1.5">
                            <Label
                                htmlFor="news-published-date"
                                className="text-xs font-semibold text-slate-700"
                            >
                                Tanggal Publikasi
                            </Label>
                            <Input
                                id="news-published-date"
                                name="published_date"
                                type="date"
                                required
                                disabled={form.processing}
                                value={form.data.published_date}
                                onChange={(event) =>
                                    form.setData(
                                        'published_date',
                                        event.target.value,
                                    )
                                }
                                aria-invalid={
                                    form.errors.published_date
                                        ? true
                                        : undefined
                                }
                                aria-describedby={
                                    form.errors.published_date
                                        ? 'news-published-date-error'
                                        : undefined
                                }
                                className="h-11 rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                            />
                            <InputError
                                id="news-published-date-error"
                                message={form.errors.published_date}
                            />
                        </div>

                        <div className="space-y-2">
                            <Label className="text-xs font-semibold text-slate-700">
                                Gambar Sampul (Opsional)
                            </Label>
                            <div className="flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 sm:flex-row sm:items-center">
                                <SmartImage
                                    src={modalPreviewSrc}
                                    alt="Preview gambar sampul berita"
                                    data-test="news-image-preview"
                                    className="h-20 w-28 shrink-0 rounded-2xl border border-slate-200 object-cover"
                                />
                                <div className="min-w-0 flex-1 space-y-2">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <input
                                            ref={fileInputRef}
                                            id="news-image-input"
                                            name="image_path"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            disabled={form.processing}
                                            onChange={handleFileChange}
                                            data-test="news-image-input"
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
                                            data-test="upload-news-image-button"
                                            className="h-auto rounded-full border-blue-200 bg-brand-soft px-3.5 py-2 text-xs font-semibold text-brand hover:bg-blue-100/80 hover:text-brand"
                                        >
                                            <Upload
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                            {editingArticle !== null &&
                                            editingArticle.has_image
                                                ? 'Ganti Gambar'
                                                : 'Unggah Gambar'}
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
                                                data-test="clear-selected-news-image-button"
                                                className="h-auto rounded-full px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200/70"
                                            >
                                                Batalkan Pilihan
                                            </Button>
                                        )}
                                    </div>

                                    <p
                                        data-test="news-image-status"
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
                                id="news-image-error"
                                message={form.errors.image_path}
                            />
                        </div>

                        {editingArticle !== null && (
                            <div className="space-y-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4">
                                <div className="flex flex-col gap-1">
                                    <p className="text-xs font-semibold text-slate-700">
                                        URL Artikel Saat Ini
                                    </p>
                                    <p
                                        data-test="news-current-slug"
                                        className="truncate font-mono text-xs text-slate-600"
                                    >
                                        {editingArticle.public_url}
                                    </p>
                                </div>

                                <div className="flex items-start gap-2.5">
                                    <Checkbox
                                        id="news-regenerate-slug"
                                        name="regenerate_slug"
                                        checked={form.data.regenerate_slug}
                                        disabled={form.processing}
                                        data-test="news-regenerate-slug-checkbox"
                                        onCheckedChange={(checked) =>
                                            form.setData(
                                                'regenerate_slug',
                                                checked === true,
                                            )
                                        }
                                        className="mt-0.5 border-slate-300 data-[state=checked]:border-brand data-[state=checked]:bg-brand"
                                    />
                                    <div className="space-y-1">
                                        <Label
                                            htmlFor="news-regenerate-slug"
                                            className="cursor-pointer text-xs font-semibold text-slate-800"
                                        >
                                            Perbarui slug berdasarkan judul
                                        </Label>
                                        <p className="text-[11px] leading-relaxed text-slate-500">
                                            Biarkan tidak dicentang agar tautan
                                            publik artikel tetap sama meskipun
                                            judul berita diperbarui.
                                        </p>
                                    </div>
                                </div>

                                {form.data.regenerate_slug && (
                                    <Alert
                                        data-test="news-slug-warning"
                                        className="border-amber-200 bg-amber-50 text-amber-900 [&>svg]:text-amber-600"
                                    >
                                        <AlertTriangle aria-hidden="true" />
                                        <AlertTitle className="text-xs font-bold">
                                            Peringatan Perubahan URL Publik
                                        </AlertTitle>
                                        <AlertDescription className="text-xs leading-relaxed text-amber-800">
                                            Mengaktifkan opsi ini akan mengganti
                                            slug dan mengubah alamat URL publik
                                            artikel. Tautan lama (
                                            <span className="font-mono">
                                                {editingArticle.public_url}
                                            </span>
                                            ) tidak lagi mengarah ke artikel
                                            ini.
                                        </AlertDescription>
                                    </Alert>
                                )}

                                <InputError
                                    id="news-regenerate-slug-error"
                                    message={form.errors.regenerate_slug}
                                />
                            </div>
                        )}

                        <div className="grid gap-1.5">
                            <Label
                                htmlFor="news-content"
                                className="text-xs font-semibold text-slate-700"
                            >
                                Isi Artikel Lengkap
                            </Label>
                            <textarea
                                id="news-content"
                                name="content"
                                rows={6}
                                required
                                maxLength={MAX_CONTENT_LENGTH}
                                disabled={form.processing}
                                value={form.data.content}
                                onChange={(event) =>
                                    form.setData('content', event.target.value)
                                }
                                placeholder="Tuliskan isi berita lengkap..."
                                aria-invalid={
                                    form.errors.content ? true : undefined
                                }
                                aria-describedby={
                                    form.errors.content
                                        ? 'news-content-error'
                                        : undefined
                                }
                                className="w-full rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm text-slate-900 transition outline-none placeholder:text-slate-400 focus:border-brand focus:bg-white focus-visible:ring-3 focus-visible:ring-brand/30 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20"
                            />
                            <InputError
                                id="news-content-error"
                                message={form.errors.content}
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
                                data-test="save-news-button"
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
                                    : editingArticle !== null
                                      ? 'Simpan Perubahan'
                                      : 'Simpan Berita'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={deletingArticle !== null}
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
                            {deletingArticle !== null
                                ? `Hapus Berita "${deletingArticle.title}"?`
                                : 'Hapus Berita'}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            {deletingArticle !== null
                                ? `Artikel berita tanggal ${formatIndonesianDate(deletingArticle.published_date)} (${deletingArticle.public_url}) beserta gambar sampulnya akan dihapus secara permanen.`
                                : 'Artikel berita beserta gambar sampulnya akan dihapus secara permanen.'}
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
                            data-test="confirm-delete-news-button"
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
                                : 'Hapus Berita'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
