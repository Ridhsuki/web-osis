import { useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    Calendar,
    ExternalLink,
    Newspaper,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useRef, useState } from 'react';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/NewsArticleController';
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
import { useDialogReturnFocus } from '@/hooks/use-dialog-return-focus';
import { createAdminRequestErrorHandlers } from '@/lib/admin-toast';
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

type AdminNewsProps = {
    articles: AdminNewsArticle[];
    pagination: PaginationMeta;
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

const NEWS_FIELD_LABELS: Record<string, string> = {
    title: 'Judul Berita',
    published_date: 'Tanggal Publikasi',
    image_path: 'Gambar Sampul',
    regenerate_slug: 'Pembaruan Slug',
    content: 'Isi Artikel Lengkap',
};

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
    const createButtonRef = useRef<HTMLButtonElement | null>(null);
    const formDialogFocus = useDialogReturnFocus({
        fallbackRef: createButtonRef,
    });
    const deleteDialogFocus = useDialogReturnFocus({
        fallbackRef: createButtonRef,
    });

    const form = useForm<NewsFormData>({
        title: '',
        published_date: default_published_date,
        content: '',
        image_path: null,
        regenerate_slug: false,
    });

    const deleteForm = useForm<Record<string, never>>({});

    const openCreateModal = (trigger?: HTMLElement | null): void => {
        formDialogFocus.captureTrigger(trigger);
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

    const openEditModal = (
        article: AdminNewsArticle,
        trigger?: HTMLElement | null,
    ): void => {
        formDialogFocus.captureTrigger(trigger);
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

        setFormModalOpen(false);
        setEditingArticle(null);
        form.setData('image_path', null);
        form.setData('regenerate_slug', false);
        form.clearErrors();
    };

    const handleFileChange = (selectedFile: File | null): void => {
        form.clearErrors('image_path');
        form.setData('image_path', selectedFile);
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
            ...createAdminRequestErrorHandlers({
                validationMessage:
                    'Gagal menyimpan berita. Periksa kembali isian formulir.',
                serverErrorMessage:
                    'Terjadi kesalahan server saat menyimpan berita.',
            }),
        });
    };

    const openDeleteDialog = (
        article: AdminNewsArticle,
        trigger?: HTMLElement | null,
    ): void => {
        deleteDialogFocus.captureTrigger(trigger);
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
            ...createAdminRequestErrorHandlers({
                serverErrorMessage:
                    'Terjadi kesalahan server saat menghapus berita.',
            }),
        });
    };

    let imageStatusText = 'Menggunakan placeholder bawaan (sampul opsional).';
    if (form.data.image_path !== null) {
        imageStatusText = `Preview gambar baru: ${form.data.image_path.name} (belum disimpan).`;
    } else if (editingArticle !== null && editingArticle.has_image) {
        imageStatusText = 'Menggunakan gambar sampul tersimpan saat ini.';
    }

    const columns: DataTableColumn<AdminNewsArticle>[] = [
        {
            id: 'title',
            header: 'Gambar & Judul',
            cell: (article) => (
                <div className="flex max-w-sm items-center gap-3.5">
                    <SmartImage
                        src={article.image_url}
                        alt={`Sampul ${article.title}`}
                        className="h-12 w-16 shrink-0 rounded-xl object-cover"
                    />
                    <span className="line-clamp-2 font-semibold text-slate-900">
                        {article.title}
                    </span>
                </div>
            ),
        },
        {
            id: 'published_date',
            header: 'Tanggal Publikasi',
            cellClassName:
                'text-xs font-medium whitespace-nowrap text-slate-600',
            cell: (article) => (
                <time dateTime={article.published_date}>
                    {formatIndonesianDate(article.published_date)}
                </time>
            ),
        },
        {
            id: 'slug',
            header: 'Slug Publik',
            cellClassName: 'max-w-[220px]',
            cell: (article) => (
                <a
                    href={newsShow.url(article.slug)}
                    target="_blank"
                    rel="noopener noreferrer"
                    title={`Buka /berita/${article.slug}`}
                    className="inline-flex min-h-11 max-w-full items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700 transition hover:bg-brand-soft hover:text-brand"
                >
                    <span className="truncate">{article.slug}</span>
                    <ExternalLink
                        className="size-3 shrink-0"
                        aria-hidden="true"
                    />
                </a>
            ),
        },
        {
            id: 'excerpt',
            header: 'Ringkasan Isi',
            cellClassName: 'max-w-xs truncate text-xs text-slate-500',
            cell: (article) => article.excerpt,
        },
        {
            id: 'actions',
            header: 'Aksi',
            align: 'right',
            cell: (article) => (
                <div className="inline-flex items-center gap-1.5">
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={(event) =>
                            openEditModal(article, event.currentTarget)
                        }
                        aria-label={`Ubah ${article.title}`}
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
                            openDeleteDialog(article, event.currentTarget)
                        }
                        aria-label={`Hapus ${article.title}`}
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
            <SeoHead title="Berita" />

            <div className="flex flex-col gap-6">
                <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-semibold text-brand">
                            Publikasi &amp; Warta
                        </p>
                        <h1 className="mt-1 font-display text-xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                            Kelola Berita
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                            Publikasikan berita kegiatan OSIS, atur tanggal
                            penerbitan, unggah gambar sampul, dan kendalikan
                            pembaruan slug URL publik.
                        </p>
                    </div>

                    <Button
                        ref={createButtonRef}
                        type="button"
                        onClick={(event) =>
                            openCreateModal(event.currentTarget)
                        }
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
                        <EmptyState
                            icon={Newspaper}
                            data-test="news-empty-state"
                            title="Belum ada berita yang dipublikasikan"
                            description="Tambahkan artikel berita pertama untuk menampilkan laporan kegiatan OSIS pada halaman publik."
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
                                    Tambah Berita Pertama
                                </Button>
                            }
                        />
                    ) : (
                        <>
                            <MobileCardList
                                items={articles}
                                getItemKey={(article) => article.id}
                                itemTestId="news-mobile-card"
                                itemClassName="space-y-3"
                                renderHeader={(article) => (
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
                                                className="mt-1 inline-flex min-h-11 max-w-full items-center gap-1 text-[11px] font-medium text-slate-600 hover:text-brand"
                                            >
                                                <span className="truncate">
                                                    /berita/{article.slug}
                                                </span>
                                                <ExternalLink
                                                    className="size-3 shrink-0"
                                                    aria-hidden="true"
                                                />
                                            </a>
                                        </div>
                                    </div>
                                )}
                                renderContent={(article) => (
                                    <p className="line-clamp-2 text-xs leading-relaxed text-slate-500">
                                        {article.excerpt}
                                    </p>
                                )}
                                renderActions={(article) => (
                                    <>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            onClick={(event) =>
                                                openEditModal(
                                                    article,
                                                    event.currentTarget,
                                                )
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
                                            onClick={(event) =>
                                                openDeleteDialog(
                                                    article,
                                                    event.currentTarget,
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
                                    </>
                                )}
                            />

                            <DataTable
                                columns={columns}
                                data={articles}
                                getRowKey={(article) => article.id}
                                rowTestId="news-table-row"
                                caption="Daftar Berita dan Artikel"
                            />

                            <Pagination
                                pagination={pagination}
                                itemLabel="berita"
                                ariaLabel="Navigasi halaman daftar berita"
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
                        <FormErrorSummary
                            errors={form.errors}
                            fieldLabels={NEWS_FIELD_LABELS}
                        />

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
                                {...getFieldErrorProps(
                                    'news-title-error',
                                    form.errors.title,
                                )}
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
                                {...getFieldErrorProps(
                                    'news-published-date-error',
                                    form.errors.published_date,
                                )}
                                className="h-11 rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                            />
                            <InputError
                                id="news-published-date-error"
                                message={form.errors.published_date}
                            />
                        </div>

                        <ImageUploadField
                            id="news-image-input"
                            name="image_path"
                            label="Gambar Sampul"
                            requiredLabel="(Opsional)"
                            value={form.data.image_path}
                            onChange={handleFileChange}
                            currentImageUrl={editingArticle?.image_url ?? null}
                            hasExistingImage={
                                editingArticle !== null &&
                                editingArticle.has_image
                            }
                            processing={form.processing}
                            error={form.errors.image_path}
                            statusText={imageStatusText}
                            previewAlt="Preview gambar sampul berita"
                            uploadButtonLabel="Unggah Gambar"
                            replaceButtonLabel="Ganti Gambar"
                            previewTestId="news-image-preview"
                            inputTestId="news-image-input"
                            uploadButtonTestId="upload-news-image-button"
                            clearButtonTestId="clear-selected-news-image-button"
                            statusTestId="news-image-status"
                            errorId="news-image-error"
                        />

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
                                        {...getFieldErrorProps(
                                            'news-regenerate-slug-error',
                                            form.errors.regenerate_slug,
                                        )}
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
                                {...getFieldErrorProps(
                                    'news-content-error',
                                    form.errors.content,
                                )}
                                className="w-full rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm text-slate-900 transition outline-none placeholder:text-slate-600 focus:border-brand focus:bg-white focus-visible:ring-3 focus-visible:ring-brand/30 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20"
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
                            <ProcessingButton
                                type="submit"
                                processing={form.processing}
                                processingLabel="Menyimpan..."
                                data-test="save-news-button"
                                className="h-auto rounded-full bg-brand px-6 py-2.5 text-xs font-semibold text-white hover:bg-brand-hover focus-visible:ring-brand/40"
                            >
                                {editingArticle !== null
                                    ? 'Simpan Perubahan'
                                    : 'Simpan Berita'}
                            </ProcessingButton>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={deletingArticle !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        closeDeleteDialog();
                    }
                }}
                title={
                    deletingArticle !== null
                        ? `Hapus Berita "${deletingArticle.title}"?`
                        : 'Hapus Berita'
                }
                description={
                    deletingArticle !== null
                        ? `Artikel berita tanggal ${formatIndonesianDate(deletingArticle.published_date)} (${deletingArticle.public_url}) beserta gambar sampulnya akan dihapus secara permanen.`
                        : 'Artikel berita beserta gambar sampulnya akan dihapus secara permanen.'
                }
                confirmLabel="Hapus Berita"
                processingLabel="Menghapus..."
                processing={deleteForm.processing}
                onConfirm={handleDeleteConfirm}
                onCloseAutoFocus={deleteDialogFocus.onCloseAutoFocus}
                confirmTestId="confirm-delete-news-button"
            />
        </>
    );
}
