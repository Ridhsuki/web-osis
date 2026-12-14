import { Head, useForm } from '@inertiajs/react';
import { AlertCircle, Layers, Pencil, Plus, Trash2, Users } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/DivisionController';
import InputError from '@/components/input-error';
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
import { Spinner } from '@/components/ui/spinner';

type AdminDivision = {
    id: number;
    name: string;
    sort_order: number;
    members_count: number;
};

type AdminDivisionsProps = {
    divisions: AdminDivision[];
};

export default function AdminDivisionsIndex({
    divisions,
}: AdminDivisionsProps) {
    const [formModalOpen, setFormModalOpen] = useState(false);
    const [editingDivision, setEditingDivision] =
        useState<AdminDivision | null>(null);
    const [deletingDivision, setDeletingDivision] =
        useState<AdminDivision | null>(null);

    const form = useForm({
        name: '',
        sort_order: '1',
    });

    const deleteForm = useForm<{ division?: string }>({});

    const nextSortOrder =
        divisions.length > 0
            ? Math.max(...divisions.map((division) => division.sort_order)) + 1
            : 1;

    const openCreateModal = (): void => {
        setEditingDivision(null);
        form.setData({
            name: '',
            sort_order: String(nextSortOrder),
        });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const openEditModal = (division: AdminDivision): void => {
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

        if (editingDivision !== null) {
            form.put(update.url(editingDivision.id), {
                preserveScroll: true,
                onSuccess: () => {
                    setFormModalOpen(false);
                    setEditingDivision(null);
                },
            });

            return;
        }

        form.post(store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                setFormModalOpen(false);
                setEditingDivision(null);
            },
        });
    };

    const openDeleteDialog = (division: AdminDivision): void => {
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
        });
    };

    return (
        <>
            <Head title="Divisi" />

            <div className="flex flex-col gap-6">
                <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-semibold text-brand">
                            Struktur Organisasi
                        </p>
                        <h1 className="mt-1 font-display text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                            Kelola Divisi
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                            Atur daftar divisi OSIS dan urutan tampilannya pada
                            halaman publik.
                        </p>
                    </div>

                    <Button
                        type="button"
                        onClick={openCreateModal}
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
                        <div
                            className="px-6 py-12 text-center sm:py-16"
                            data-test="divisions-empty-state"
                        >
                            <span className="mx-auto mb-4 flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                                <Layers className="size-6" aria-hidden="true" />
                            </span>
                            <h3 className="font-display text-base font-bold text-slate-900">
                                Belum ada data divisi
                            </h3>
                            <p className="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-slate-500 sm:text-sm">
                                Tambahkan divisi pertama untuk mulai menyusun
                                struktur organisasi dan penempatan anggota OSIS.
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
                                    Tambah Divisi Pertama
                                </Button>
                            </div>
                        </div>
                    ) : (
                        <>
                            <div className="divide-y divide-slate-100 md:hidden">
                                {divisions.map((division) => (
                                    <article
                                        key={division.id}
                                        data-test="division-mobile-card"
                                        className="flex items-center justify-between gap-3 p-4"
                                    >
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

                                        <div className="flex shrink-0 items-center gap-1">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                onClick={() =>
                                                    openEditModal(division)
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
                                                onClick={() =>
                                                    openDeleteDialog(division)
                                                }
                                                aria-label={`Hapus ${division.name}`}
                                                className="rounded-full text-slate-600 hover:bg-red-50 hover:text-red-600 focus-visible:ring-red-200"
                                            >
                                                <Trash2
                                                    className="size-4"
                                                    aria-hidden="true"
                                                />
                                            </Button>
                                        </div>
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
                                                Urutan
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-6 py-3.5"
                                            >
                                                Nama Divisi
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-6 py-3.5"
                                            >
                                                Jumlah Anggota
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
                                        {divisions.map((division) => (
                                            <tr
                                                key={division.id}
                                                data-test="division-table-row"
                                                className="transition-colors hover:bg-slate-50/70"
                                            >
                                                <td className="px-6 py-4">
                                                    <span className="inline-flex h-8 min-w-8 items-center justify-center rounded-xl bg-brand-soft px-2 font-display text-xs font-bold text-brand">
                                                        {division.sort_order}
                                                    </span>
                                                </td>
                                                <td className="px-6 py-4 font-semibold text-slate-900">
                                                    {division.name}
                                                </td>
                                                <td className="px-6 py-4">
                                                    <Badge
                                                        variant="secondary"
                                                        className="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700"
                                                    >
                                                        {division.members_count}{' '}
                                                        Anggota
                                                    </Badge>
                                                </td>
                                                <td className="px-6 py-4 text-right">
                                                    <div className="inline-flex items-center gap-1.5">
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() =>
                                                                openEditModal(
                                                                    division,
                                                                )
                                                            }
                                                            aria-label={`Ubah ${division.name}`}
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
                                                                    division,
                                                                )
                                                            }
                                                            aria-label={`Hapus ${division.name}`}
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
                                aria-invalid={
                                    form.errors.name ? true : undefined
                                }
                                aria-describedby={
                                    form.errors.name
                                        ? 'division-name-error'
                                        : undefined
                                }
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
                                aria-invalid={
                                    form.errors.sort_order ? true : undefined
                                }
                                aria-describedby={
                                    form.errors.sort_order
                                        ? 'division-sort-order-error'
                                        : 'division-sort-order-help'
                                }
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
                            <Button
                                type="submit"
                                disabled={form.processing}
                                data-test="save-division-button"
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
                                    : editingDivision !== null
                                      ? 'Simpan Perubahan'
                                      : 'Simpan Divisi'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={deletingDivision !== null}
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
                            {deletingDivision !== null
                                ? `Hapus Divisi "${deletingDivision.name}"?`
                                : 'Hapus Divisi'}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            {deletingDivision !== null &&
                            deletingDivision.members_count > 0
                                ? `Divisi ini masih memiliki ${deletingDivision.members_count} anggota. Sistem melarang penghapusan divisi yang masih memiliki anggota agar data anggota tetap aman.`
                                : 'Data divisi yang dihapus tidak dapat dikembalikan.'}
                        </DialogDescription>
                    </DialogHeader>

                    {deletingDivision !== null &&
                        deletingDivision.members_count > 0 &&
                        !deleteForm.errors.division && (
                            <Alert className="border-amber-200 bg-amber-50 text-amber-900 [&>svg]:text-amber-600">
                                <AlertCircle aria-hidden="true" />
                                <AlertTitle>
                                    Divisi masih memiliki anggota
                                </AlertTitle>
                                <AlertDescription className="text-amber-800">
                                    Pindahkan atau hapus seluruh anggota di
                                    divisi ini terlebih dahulu sebelum menghapus
                                    divisi.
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
                            data-test="confirm-delete-division-button"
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
                                : 'Hapus Divisi'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
