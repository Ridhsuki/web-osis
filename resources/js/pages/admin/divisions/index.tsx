import { useForm } from '@inertiajs/react';
import { AlertCircle, Layers, Pencil, Plus, Trash2, Users } from 'lucide-react';
import type { FormEvent } from 'react';
import { useRef, useState } from 'react';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/DivisionController';
import {
    ConfirmDialog,
    DataTable,
    EmptyState,
    FormErrorSummary,
    MobileCardList,
    ProcessingButton,
} from '@/components/admin';
import type { DataTableColumn } from '@/components/admin';
import InputError, { getFieldErrorProps } from '@/components/input-error';
import SeoHead from '@/components/seo-head';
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
import { useDialogReturnFocus } from '@/hooks/use-dialog-return-focus';
import { createAdminRequestErrorHandlers } from '@/lib/admin-toast';

type AdminDivision = {
    id: number;
    name: string;
    sort_order: number;
    members_count: number;
};

type AdminDivisionsProps = {
    divisions: AdminDivision[];
};

const DIVISION_FIELD_LABELS: Record<string, string> = {
    name: 'Nama Divisi',
    sort_order: 'Urutan Tampilan',
};

export default function AdminDivisionsIndex({
    divisions,
}: AdminDivisionsProps) {
    const [formModalOpen, setFormModalOpen] = useState(false);
    const [editingDivision, setEditingDivision] =
        useState<AdminDivision | null>(null);
    const [deletingDivision, setDeletingDivision] =
        useState<AdminDivision | null>(null);
    const createButtonRef = useRef<HTMLButtonElement | null>(null);
    const formDialogFocus = useDialogReturnFocus({
        fallbackRef: createButtonRef,
    });
    const deleteDialogFocus = useDialogReturnFocus({
        fallbackRef: createButtonRef,
    });

    const form = useForm({
        name: '',
        sort_order: '1',
    });

    const deleteForm = useForm<{ division?: string }>({});

    const nextSortOrder =
        divisions.length > 0
            ? Math.max(...divisions.map((division) => division.sort_order)) + 1
            : 1;

    const openCreateModal = (trigger?: HTMLElement | null): void => {
        formDialogFocus.captureTrigger(trigger);
        setEditingDivision(null);
        form.setData({
            name: '',
            sort_order: String(nextSortOrder),
        });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const openEditModal = (
        division: AdminDivision,
        trigger?: HTMLElement | null,
    ): void => {
        formDialogFocus.captureTrigger(trigger);
        setEditingDivision(division);
        form.setData({
            name: division.name,
            sort_order: String(division.sort_order),
        });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const closeFormModal = (): void => {
        if (form.processing) {
            return;
        }

        setFormModalOpen(false);
        setEditingDivision(null);
        form.clearErrors();
    };

    const handleFormSubmit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        const errorHandlers = createAdminRequestErrorHandlers({
            validationMessage:
                'Gagal menyimpan divisi. Periksa kembali isian formulir.',
            serverErrorMessage:
                'Terjadi kesalahan server saat menyimpan divisi.',
        });

        if (editingDivision !== null) {
            form.put(update.url(editingDivision.id), {
                preserveScroll: true,
                onSuccess: () => {
                    setFormModalOpen(false);
                    setEditingDivision(null);
                },
                ...errorHandlers,
            });

            return;
        }

        form.post(store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                setFormModalOpen(false);
                setEditingDivision(null);
            },
            ...errorHandlers,
        });
    };

    const openDeleteDialog = (
        division: AdminDivision,
        trigger?: HTMLElement | null,
    ): void => {
        deleteDialogFocus.captureTrigger(trigger);
        deleteForm.clearErrors();
        setDeletingDivision(division);
    };

    const closeDeleteDialog = (): void => {
        if (deleteForm.processing) {
            return;
        }

        setDeletingDivision(null);
        deleteForm.clearErrors();
    };

    const handleDeleteConfirm = (): void => {
        if (deletingDivision === null) {
            return;
        }

        deleteForm.delete(destroy.url(deletingDivision.id), {
            preserveScroll: true,
            onSuccess: () => {
                setDeletingDivision(null);
                deleteForm.clearErrors();
            },
            ...createAdminRequestErrorHandlers({
                serverErrorMessage:
                    'Terjadi kesalahan server saat menghapus divisi.',
            }),
        });
    };

    const columns: DataTableColumn<AdminDivision>[] = [
        {
            id: 'sort_order',
            header: 'Urutan',
            cell: (division) => (
                <span className="inline-flex h-8 min-w-8 items-center justify-center rounded-xl bg-brand-soft px-2 font-display text-xs font-bold text-brand">
                    {division.sort_order}
                </span>
            ),
        },
        {
            id: 'name',
            header: 'Nama Divisi',
            cellClassName: 'font-semibold text-slate-900',
            cell: (division) => division.name,
        },
        {
            id: 'members_count',
            header: 'Jumlah Anggota',
            cell: (division) => (
                <Badge
                    variant="secondary"
                    className="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700"
                >
                    {division.members_count} Anggota
                </Badge>
            ),
        },
        {
            id: 'actions',
            header: 'Aksi',
            align: 'right',
            cell: (division) => (
                <div className="inline-flex items-center gap-1.5">
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={(event) =>
                            openEditModal(division, event.currentTarget)
                        }
                        aria-label={`Ubah ${division.name}`}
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
                            openDeleteDialog(division, event.currentTarget)
                        }
                        aria-label={`Hapus ${division.name}`}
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
            <SeoHead title="Divisi" />

            <div className="flex flex-col gap-6">
                <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-semibold text-brand">
                            Struktur Organisasi
                        </p>
                        <h1 className="mt-1 font-display text-xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                            Kelola Divisi
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                            Atur daftar divisi OSIS dan urutan tampilannya pada
                            halaman publik.
                        </p>
                    </div>

                    <Button
                        ref={createButtonRef}
                        type="button"
                        onClick={(event) =>
                            openCreateModal(event.currentTarget)
                        }
                        data-test="add-division-button"
                        className="h-auto w-full rounded-full bg-brand px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-hover focus-visible:ring-brand/40 sm:w-auto"
                    >
                        <Plus className="size-4" aria-hidden="true" />
                        Tambah Divisi
                    </Button>
                </header>

                <section
                    aria-labelledby="admin-divisions-list-heading"
                    className="overflow-hidden rounded-3xl border border-slate-200/70 bg-white"
                >
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6 sm:py-5">
                        <div>
                            <h2
                                id="admin-divisions-list-heading"
                                className="font-display text-base font-bold text-slate-900 sm:text-lg"
                            >
                                Daftar Divisi Organisasi
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-500">
                                Diurutkan berdasarkan urutan tampilan dari nilai
                                terkecil.
                            </p>
                        </div>

                        <Badge
                            variant="outline"
                            className="rounded-full border-blue-200 bg-brand-soft px-3 py-1 text-xs font-semibold text-brand"
                        >
                            {divisions.length} Divisi
                        </Badge>
                    </div>

                    {divisions.length === 0 ? (
                        <EmptyState
                            icon={Layers}
                            data-test="divisions-empty-state"
                            title="Belum ada data divisi"
                            description="Tambahkan divisi pertama untuk mulai menyusun struktur organisasi dan penempatan anggota OSIS."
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
                                    Tambah Divisi Pertama
                                </Button>
                            }
                        />
                    ) : (
                        <>
                            <MobileCardList
                                items={divisions}
                                getItemKey={(division) => division.id}
                                itemTestId="division-mobile-card"
                                renderHeader={(division) => (
                                    <div className="flex min-w-0 items-center gap-3">
                                        <span className="inline-flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-soft font-display text-xs font-bold text-brand">
                                            #{division.sort_order}
                                        </span>
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-semibold text-slate-900">
                                                {division.name}
                                            </p>
                                            <p className="mt-0.5 flex items-center gap-1.5 text-xs text-slate-500">
                                                <Users
                                                    className="size-3.5 shrink-0 text-slate-400"
                                                    aria-hidden="true"
                                                />
                                                <span>
                                                    {division.members_count}{' '}
                                                    Anggota
                                                </span>
                                            </p>
                                        </div>
                                    </div>
                                )}
                                renderActions={(division) => (
                                    <>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            onClick={(event) =>
                                                openEditModal(
                                                    division,
                                                    event.currentTarget,
                                                )
                                            }
                                            aria-label={`Ubah ${division.name}`}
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
                                                    division,
                                                    event.currentTarget,
                                                )
                                            }
                                            aria-label={`Hapus ${division.name}`}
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
                                data={divisions}
                                getRowKey={(division) => division.id}
                                rowTestId="division-table-row"
                                caption="Daftar Divisi Organisasi"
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
                    className="rounded-3xl border-slate-200 bg-white p-6 sm:max-w-md"
                >
                    <DialogHeader>
                        <DialogTitle className="font-display text-lg font-bold text-slate-900">
                            {editingDivision !== null
                                ? 'Ubah Data Divisi'
                                : 'Tambah Divisi Baru'}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-500">
                            {editingDivision !== null
                                ? 'Perbarui nama divisi atau urutan tampilannya pada halaman publik.'
                                : 'Masukkan nama divisi dan urutan tampilan yang diinginkan.'}
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleFormSubmit} className="space-y-4">
                        <FormErrorSummary
                            errors={form.errors}
                            fieldLabels={DIVISION_FIELD_LABELS}
                        />

                        <div className="grid gap-1.5">
                            <Label
                                htmlFor="division-name"
                                className="text-xs font-semibold text-slate-700"
                            >
                                Nama Divisi
                            </Label>
                            <Input
                                id="division-name"
                                name="name"
                                type="text"
                                required
                                maxLength={191}
                                disabled={form.processing}
                                value={form.data.name}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                                placeholder="Contoh: Divisi Keagamaan & Tahfidz"
                                {...getFieldErrorProps(
                                    'division-name-error',
                                    form.errors.name,
                                )}
                                className="h-11 rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                            />
                            <InputError
                                id="division-name-error"
                                message={form.errors.name}
                            />
                        </div>

                        <div className="grid gap-1.5">
                            <Label
                                htmlFor="division-sort-order"
                                className="text-xs font-semibold text-slate-700"
                            >
                                Urutan Tampilan
                            </Label>
                            <Input
                                id="division-sort-order"
                                name="sort_order"
                                type="number"
                                min={1}
                                step={1}
                                required
                                disabled={form.processing}
                                value={form.data.sort_order}
                                onChange={(event) =>
                                    form.setData(
                                        'sort_order',
                                        event.target.value,
                                    )
                                }
                                {...getFieldErrorProps(
                                    'division-sort-order-error',
                                    form.errors.sort_order,
                                    'division-sort-order-help',
                                )}
                                className="h-11 rounded-2xl border-slate-200 bg-slate-50/70 px-4 text-sm focus-visible:border-brand focus-visible:bg-white focus-visible:ring-brand/30"
                            />
                            <p
                                id="division-sort-order-help"
                                className="text-[11px] text-slate-500"
                            >
                                Bilangan bulat minimal 1. Angka lebih kecil
                                tampil lebih awal.
                            </p>
                            <InputError
                                id="division-sort-order-error"
                                message={form.errors.sort_order}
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
                                data-test="save-division-button"
                                className="h-auto rounded-full bg-brand px-6 py-2.5 text-xs font-semibold text-white hover:bg-brand-hover focus-visible:ring-brand/40"
                            >
                                {editingDivision !== null
                                    ? 'Simpan Perubahan'
                                    : 'Simpan Divisi'}
                            </ProcessingButton>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={deletingDivision !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        closeDeleteDialog();
                    }
                }}
                title={
                    deletingDivision !== null
                        ? `Hapus Divisi "${deletingDivision.name}"?`
                        : 'Hapus Divisi'
                }
                description={
                    deletingDivision !== null &&
                    deletingDivision.members_count > 0
                        ? `Divisi ini masih memiliki ${deletingDivision.members_count} anggota. Sistem melarang penghapusan divisi yang masih memiliki anggota agar data anggota tetap aman.`
                        : 'Data divisi yang dihapus tidak dapat dikembalikan.'
                }
                confirmLabel="Hapus Divisi"
                processingLabel="Menghapus..."
                processing={deleteForm.processing}
                onConfirm={handleDeleteConfirm}
                onCloseAutoFocus={deleteDialogFocus.onCloseAutoFocus}
                confirmTestId="confirm-delete-division-button"
            >
                {deletingDivision !== null &&
                    deletingDivision.members_count > 0 &&
                    !deleteForm.errors.division && (
                        <Alert className="border-amber-200 bg-amber-50 text-amber-900 [&>svg]:text-amber-600">
                            <AlertCircle aria-hidden="true" />
                            <AlertTitle>
                                Divisi masih memiliki anggota
                            </AlertTitle>
                            <AlertDescription className="text-amber-800">
                                Pindahkan atau hapus seluruh anggota di divisi
                                ini terlebih dahulu sebelum menghapus divisi.
                            </AlertDescription>
                        </Alert>
                    )}

                {deleteForm.errors.division && (
                    <Alert
                        variant="destructive"
                        data-test="blocked-delete-alert"
                    >
                        <AlertCircle aria-hidden="true" />
                        <AlertTitle>Penghapusan Ditolak</AlertTitle>
                        <AlertDescription>
                            {deleteForm.errors.division}
                        </AlertDescription>
                    </Alert>
                )}
            </ConfirmDialog>
        </>
    );
}
