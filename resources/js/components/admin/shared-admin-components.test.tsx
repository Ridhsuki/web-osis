import { Layers } from 'lucide-react';
import type { ReactElement, ReactNode } from 'react';
import { isValidElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { afterEach, describe, expect, it, vi } from 'vitest';
import {
    ConfirmDialog,
    DataTable,
    EmptyState,
    FormErrorSummary,
    ImageUploadField,
    MobileCardList,
    Pagination,
    ProcessingButton,
    resolvePaginationUrl,
} from '@/components/admin';
import InputError, { getFieldErrorProps } from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { restoreControlledDialogFocus } from '@/hooks/use-dialog-return-focus';
import { syncObjectUrl, useObjectUrl } from '@/hooks/use-object-url';

const hookState = vi.hoisted(() => ({
    objectUrlOverride: null as string | null,
    effectCleanups: [] as Array<() => void>,
}));

vi.mock('@inertiajs/react', async (importOriginal) => {
    const actual = await importOriginal<typeof import('@inertiajs/react')>();

    return {
        ...actual,
        Link: ({
            href,
            children,
            className,
        }: {
            href: string;
            children: ReactNode;
            className?: string;
        }) => (
            <a href={href} className={className}>
                {children}
            </a>
        ),
    };
});

vi.mock('@/hooks/use-object-url', async (importOriginal) => {
    const actual =
        await importOriginal<typeof import('@/hooks/use-object-url')>();

    return {
        ...actual,
        useObjectUrl: (file: File | null) =>
            hookState.objectUrlOverride ??
            (file ? 'blob:selected-preview' : null),
    };
});

vi.mock('@/components/ui/dialog', () => ({
    Dialog: ({
        open,
        onOpenChange,
        children,
    }: {
        open: boolean;
        onOpenChange?: (open: boolean) => void;
        children: ReactNode;
    }) => (
        <div
            data-slot="mock-dialog"
            data-open={String(open)}
            data-on-open-change={onOpenChange ? 'bound' : 'none'}
        >
            {open ? children : null}
        </div>
    ),
    DialogContent: ({
        children,
        showCloseButton,
        onEscapeKeyDown,
        onCloseAutoFocus,
    }: {
        children: ReactNode;
        showCloseButton?: boolean;
        onEscapeKeyDown?: (event: { preventDefault: () => void }) => void;
        onCloseAutoFocus?: (event: Event) => void;
    }) => (
        <div
            role="dialog"
            data-show-close={String(showCloseButton)}
            data-has-escape-handler={String(Boolean(onEscapeKeyDown))}
            data-has-close-autofocus={String(Boolean(onCloseAutoFocus))}
        >
            {children}
        </div>
    ),
    DialogHeader: ({ children }: { children: ReactNode }) => (
        <div>{children}</div>
    ),
    DialogTitle: ({ children }: { children: ReactNode }) => <h2>{children}</h2>,
    DialogDescription: ({ children }: { children: ReactNode }) => (
        <p>{children}</p>
    ),
    DialogFooter: ({ children }: { children: ReactNode }) => (
        <footer>{children}</footer>
    ),
}));

function findElements(
    node: ReactNode,
    predicate: (el: ReactElement<Record<string, unknown>>) => boolean,
): Array<ReactElement<Record<string, unknown>>> {
    if (!isValidElement(node)) {
        if (Array.isArray(node)) {
            return node.flatMap((child) => findElements(child, predicate));
        }

        return [];
    }

    const element = node as ReactElement<Record<string, unknown>>;
    const results: Array<ReactElement<Record<string, unknown>>> = [];

    if (predicate(element)) {
        results.push(element);
    }

    const children = element.props.children as ReactNode;
    if (children !== undefined) {
        results.push(...findElements(children, predicate));
    }

    return results;
}

function renderTree(element: ReactElement): ReactNode {
    if (typeof element.type === 'function') {
        const fn = element.type as (props: unknown) => ReactNode;

        return fn(element.props);
    }

    return element;
}

afterEach(() => {
    hookState.objectUrlOverride = null;
    vi.restoreAllMocks();
});

describe('ConfirmDialog', () => {
    it('supports open/close behavior and closes when cancel is clicked while idle', () => {
        const onOpenChange = vi.fn();
        const onConfirm = vi.fn();

        const closedHtml = renderToStaticMarkup(
            <ConfirmDialog
                open={false}
                onOpenChange={onOpenChange}
                title="Hapus Divisi?"
                description="Data akan dihapus."
                onConfirm={onConfirm}
            />,
        );
        expect(closedHtml).toContain('data-open="false"');
        expect(closedHtml).not.toContain('role="dialog"');

        const dialogTree = ConfirmDialog({
            open: true,
            onOpenChange,
            title: 'Hapus Divisi?',
            description: 'Data akan dihapus.',
            confirmLabel: 'Hapus Divisi',
            cancelLabel: 'Batal',
            cancelTestId: 'cancel-btn',
            confirmTestId: 'confirm-btn',
            onConfirm,
        });

        const html = renderToStaticMarkup(dialogTree);
        expect(html).toContain('data-open="true"');
        expect(html).toContain('role="dialog"');
        expect(html).toContain('data-show-close="true"');

        const cancelButtons = findElements(
            dialogTree,
            (el) => el.props['data-test'] === 'cancel-btn',
        );
        expect(cancelButtons).toHaveLength(1);
        (cancelButtons[0].props.onClick as () => void)();
        expect(onOpenChange).toHaveBeenCalledWith(false);
    });

    it('invokes confirm callback when idle and prevents duplicate submissions while processing', () => {
        const onOpenChange = vi.fn();
        const onConfirm = vi.fn();

        const idleTree = ConfirmDialog({
            open: true,
            onOpenChange,
            title: 'Hapus Berita?',
            description: 'Berita akan dihapus.',
            confirmLabel: 'Hapus Berita',
            confirmTestId: 'confirm-btn',
            onConfirm,
        });

        const confirmButtons = findElements(
            idleTree,
            (el) => el.props['data-test'] === 'confirm-btn',
        );
        const renderedConfirm = renderTree(confirmButtons[0]);
        const innerButton = findElements(
            renderedConfirm,
            (el) => typeof el.props.onClick === 'function',
        )[0];
        (innerButton.props.onClick as () => void)();
        expect(onConfirm).toHaveBeenCalledTimes(1);

        const onConfirmProcessing = vi.fn();
        const onOpenChangeProcessing = vi.fn();
        const processingTree = ConfirmDialog({
            open: true,
            onOpenChange: onOpenChangeProcessing,
            title: 'Hapus Berita?',
            description: 'Berita akan dihapus.',
            confirmLabel: 'Hapus Berita',
            processingLabel: 'Menghapus...',
            processing: true,
            cancelTestId: 'cancel-btn',
            confirmTestId: 'confirm-btn',
            onConfirm: onConfirmProcessing,
        });

        const processingHtml = renderToStaticMarkup(processingTree);
        expect(processingHtml).toContain('Menghapus...');
        expect(processingHtml).toContain('aria-busy="true"');
        expect(processingHtml).toContain('data-show-close="false"');

        // Escape and outside dismissal are blocked while processing.
        const dialogContents = findElements(
            processingTree,
            (el) => typeof el.props.onEscapeKeyDown === 'function',
        );
        const preventDefault = vi.fn();
        (
            dialogContents[0].props.onEscapeKeyDown as (e: {
                preventDefault: () => void;
            }) => void
        )({ preventDefault });
        expect(preventDefault).toHaveBeenCalledTimes(1);

        const processingConfirm = findElements(
            processingTree,
            (el) => el.props['data-test'] === 'confirm-btn',
        )[0];
        (processingConfirm.props.onClick as () => void)();
        expect(onConfirmProcessing).not.toHaveBeenCalled();

        const rootDialog = findElements(
            processingTree,
            (el) => typeof el.props.onOpenChange === 'function',
        )[0];
        (rootDialog.props.onOpenChange as (open: boolean) => void)(false);
        expect(onOpenChangeProcessing).not.toHaveBeenCalled();
    });
});

describe('ImageUploadField and object URL lifecycle', () => {
    it('renders required and optional presentations with accessibility attributes', () => {
        const requiredHtml = renderToStaticMarkup(
            <ImageUploadField
                id="gallery-img"
                name="image_path"
                label="Foto Galeri"
                required
                value={null}
                onChange={() => {}}
                error="Gambar wajib diunggah."
            />,
        );
        const optionalHtml = renderToStaticMarkup(
            <ImageUploadField
                id="member-img"
                name="photo_path"
                label="Foto Profil"
                value={null}
                onChange={() => {}}
            />,
        );

        expect(requiredHtml).toContain('(Wajib)');
        expect(requiredHtml).toContain('aria-invalid="true"');
        expect(requiredHtml).toContain('id="gallery-img-error"');
        expect(requiredHtml).toContain('Gambar wajib diunggah.');
        expect(optionalHtml).toContain('(Opsional)');
        expect(optionalHtml).not.toContain('aria-invalid="true"');
    });

    it('displays selected file preview and clear action', () => {
        const file = new File(['abc'], 'kegiatan.webp', { type: 'image/webp' });
        const onChange = vi.fn();

        const html = renderToStaticMarkup(
            <ImageUploadField
                id="news-cover"
                name="image_path"
                label="Gambar Sampul"
                value={file}
                onChange={onChange}
                previewTestId="preview-img"
                clearButtonTestId="clear-btn"
                statusText="Preview gambar baru: kegiatan.webp (belum disimpan)."
            />,
        );

        expect(html).toContain('src="blob:selected-preview"');
        expect(html).toContain('data-test="clear-btn"');
        expect(html).toContain('Batalkan Pilihan');
        expect(html).toContain('Ganti Gambar');
    });

    it('creates and revokes object URLs on replacement and unmount via syncObjectUrl', () => {
        const createSpy = vi
            .spyOn(URL, 'createObjectURL')
            .mockImplementation(
                (obj: Blob | MediaSource) => `blob:mock-${(obj as File).name}`,
            );
        const revokeSpy = vi
            .spyOn(URL, 'revokeObjectURL')
            .mockImplementation(() => {});

        const urls: Array<string | null> = [];
        const file1 = new File(['1'], 'first.png', { type: 'image/png' });
        const file2 = new File(['2'], 'second.png', { type: 'image/png' });

        expect(typeof useObjectUrl).toBe('function');

        const cleanupFirst = syncObjectUrl(file1, (url) => urls.push(url));
        expect(createSpy).toHaveBeenCalledWith(file1);
        expect(urls.at(-1)).toBe('blob:mock-first.png');

        // Replace with second file -> previous URL revoked before new URL created
        cleanupFirst?.();
        expect(revokeSpy).toHaveBeenCalledWith('blob:mock-first.png');

        const cleanupSecond = syncObjectUrl(file2, (url) => urls.push(url));
        expect(createSpy).toHaveBeenCalledWith(file2);
        expect(urls.at(-1)).toBe('blob:mock-second.png');

        // Unmount / clear -> second URL revoked and cleared
        cleanupSecond?.();
        expect(revokeSpy).toHaveBeenCalledWith('blob:mock-second.png');

        const cleanupNull = syncObjectUrl(null, (url) => urls.push(url));
        expect(cleanupNull).toBeUndefined();
        expect(urls.at(-1)).toBeNull();
    });
});

describe('EmptyState, Pagination, DataTable, MobileCardList, FormErrorSummary, InputError, ProcessingButton', () => {
    it('renders EmptyState with title, description, and action', () => {
        const html = renderToStaticMarkup(
            <EmptyState
                icon={Layers}
                data-test="empty-demo"
                title="Belum ada data divisi"
                description="Tambahkan divisi pertama untuk memulai."
                action={<button type="button">Tambah Divisi Pertama</button>}
            />,
        );

        expect(html).toContain('data-test="empty-demo"');
        expect(html).toContain('Belum ada data divisi');
        expect(html).toContain('Tambahkan divisi pertama untuk memulai.');
        expect(html).toContain('Tambah Divisi Pertama');
    });

    it('renders Pagination active, disabled, and query-preserving links without href="#"', () => {
        const html = renderToStaticMarkup(
            <Pagination
                ariaLabel="Navigasi halaman daftar anggota"
                itemLabel="anggota"
                extraQuery={{ division_id: 2, q: 'osis' }}
                pagination={{
                    current_page: 2,
                    last_page: 3,
                    per_page: 15,
                    total: 40,
                    from: 16,
                    to: 30,
                    links: [
                        {
                            label: 'Sebelumnya',
                            url: '/admin/anggota?page=1',
                            active: false,
                        },
                        {
                            label: '1',
                            url: '/admin/anggota?page=1',
                            active: false,
                        },
                        {
                            label: '2',
                            url: '/admin/anggota?page=2',
                            active: true,
                        },
                        {
                            label: '3',
                            url: null,
                            active: false,
                        },
                        {
                            label: 'Berikutnya',
                            url: null,
                            active: false,
                        },
                    ],
                }}
            />,
        );

        expect(html).toContain(
            '<nav aria-label="Navigasi halaman daftar anggota"',
        );
        expect(html).toContain('aria-current="page"');
        expect(html).toContain('aria-disabled="true"');
        expect(html).toContain(
            '/admin/anggota?page=1&amp;division_id=2&amp;q=osis',
        );
        expect(html).not.toContain('href="#"');
        expect(
            resolvePaginationUrl('/admin/dana-osis?page=3', false, {
                transaction_type: 'income',
                q: 'kas',
            }),
        ).toBe('/admin/dana-osis?page=3&transaction_type=income&q=kas');
    });

    it('renders DataTable with semantic table structure and column alignment', () => {
        type Row = { id: number; name: string; amount: string };
        const rows: Row[] = [{ id: 1, name: 'Iuran Kas', amount: 'Rp 50.000' }];

        const html = renderToStaticMarkup(
            <DataTable
                caption="Daftar Transaksi"
                rowTestId="row-item"
                data={rows}
                getRowKey={(row) => row.id}
                columns={[
                    { id: 'name', header: 'Nama', cell: (row) => row.name },
                    {
                        id: 'amount',
                        header: 'Nominal',
                        align: 'right',
                        cell: (row) => row.amount,
                    },
                ]}
            />,
        );

        expect(html).toContain('<table');
        expect(html).toContain(
            '<caption class="sr-only">Daftar Transaksi</caption>',
        );
        expect(html).toContain('<th scope="col"');
        expect(html).toContain('text-right');
        expect(html).toContain('data-test="row-item"');
        expect(html).toContain('Iuran Kas');
        expect(html).toContain('Rp 50.000');
    });

    it('renders MobileCardList responsive wrappers without horizontal overflow', () => {
        const items = [
            { id: 1, title: 'Program Kerja Utama', amount: 'Rp 1.000.000' },
        ];

        const listHtml = renderToStaticMarkup(
            <MobileCardList
                items={items}
                getItemKey={(item) => item.id}
                itemTestId="mobile-item"
                renderHeader={(item) => <span>{item.title}</span>}
                renderContent={(item) => <span>{item.amount}</span>}
                renderActions={() => <button type="button">Ubah</button>}
            />,
        );

        const gridHtml = renderToStaticMarkup(
            <MobileCardList
                variant="grid"
                items={items}
                getItemKey={(item) => item.id}
                listTestId="grid-list"
                itemTestId="grid-item"
                renderContent={(item) => <span>{item.title}</span>}
                renderActions={() => <button type="button">Hapus</button>}
            />,
        );

        expect(listHtml).toContain('md:hidden');
        expect(listHtml).toContain('break-words');
        expect(listHtml).toContain('data-test="mobile-item"');
        expect(listHtml).toContain('Ubah');
        expect(gridHtml).toContain('data-test="grid-list"');
        expect(gridHtml).toContain('lg:grid-cols-3');
        expect(gridHtml).toContain('data-test="grid-item"');
        expect(gridHtml).toContain('Hapus');
    });

    it('renders FormErrorSummary with deduplicated field labels and alert role', () => {
        const html = renderToStaticMarkup(
            <FormErrorSummary
                errors={{
                    name: 'Nama wajib diisi.',
                    sort_order: 'Urutan minimal 1.',
                    duplicate: 'Nama wajib diisi.',
                }}
                fieldLabels={{
                    name: 'Nama Divisi',
                    sort_order: 'Urutan Tampilan',
                    duplicate: 'Nama Divisi',
                }}
            />,
        );

        expect(html).toContain('role="alert"');
        expect(html).toContain('data-test="form-error-summary"');
        expect(html).toContain('Nama Divisi:');
        expect(html).toContain('Urutan Tampilan:');
        expect(html.match(/Nama wajib diisi\./g)?.length).toBe(1);
    });

    it('renders InputError and field error accessibility attributes', () => {
        const ariaProps = getFieldErrorProps(
            'amount-error',
            'Nominal harus angka bulat.',
            'amount-help',
        );
        const html = renderToStaticMarkup(
            <InputError
                id="amount-error"
                message="Nominal harus angka bulat."
            />,
        );

        expect(ariaProps['aria-invalid']).toBe(true);
        expect(ariaProps['aria-describedby']).toBe('amount-help amount-error');
        expect(html).toContain('id="amount-error"');
        expect(html).toContain('aria-live="polite"');
        expect(html).toContain('Nominal harus angka bulat.');
    });

    it('renders ProcessingButton disabled and aria-busy while processing', () => {
        const html = renderToStaticMarkup(
            <ProcessingButton processing processingLabel="Menyimpan...">
                Simpan Divisi
            </ProcessingButton>,
        );

        expect(html).toContain('disabled=""');
        expect(html).toContain('aria-busy="true"');
        expect(html).toContain('Menyimpan...');
        expect(html).not.toContain('Simpan Divisi');
    });

    it('renders PasswordInput with Indonesian toggle defaults, aria-pressed, and error associations', () => {
        const html = renderToStaticMarkup(
            <PasswordInput
                id="admin-password"
                name="password"
                aria-invalid={true}
                aria-describedby="admin-password-error"
            />,
        );

        expect(html).toContain('type="password"');
        expect(html).toContain('aria-label="Tampilkan kata sandi"');
        expect(html).toContain('aria-pressed="false"');
        expect(html).toContain('aria-invalid="true"');
        expect(html).toContain('aria-describedby="admin-password-error"');
        expect(html).toContain('aria-hidden="true"');
        expect(html).toContain('min-w-11');
    });

    it('restores controlled dialog focus to a connected trigger or falls back safely', () => {
        const triggerFocus = vi.fn();
        const fallbackFocus = vi.fn();

        expect(
            restoreControlledDialogFocus(
                { isConnected: true, focus: triggerFocus },
                { isConnected: true, focus: fallbackFocus },
            ),
        ).toBe(true);
        expect(triggerFocus).toHaveBeenCalledTimes(1);
        expect(fallbackFocus).not.toHaveBeenCalled();

        expect(
            restoreControlledDialogFocus(
                { isConnected: false, focus: triggerFocus },
                { isConnected: true, focus: fallbackFocus },
            ),
        ).toBe(true);
        expect(triggerFocus).toHaveBeenCalledTimes(1);
        expect(fallbackFocus).toHaveBeenCalledTimes(1);

        expect(
            restoreControlledDialogFocus(
                { isConnected: false, focus: triggerFocus },
                { isConnected: false, focus: fallbackFocus },
            ),
        ).toBe(false);
    });

    it('forwards onCloseAutoFocus in ConfirmDialog to DialogContent', () => {
        const html = renderToStaticMarkup(
            <ConfirmDialog
                open={true}
                onOpenChange={() => {}}
                title="Hapus?"
                description="Konfirmasi."
                onConfirm={() => {}}
                onCloseAutoFocus={() => {}}
            />,
        );

        expect(html).toContain('data-has-close-autofocus="true"');
    });
});
