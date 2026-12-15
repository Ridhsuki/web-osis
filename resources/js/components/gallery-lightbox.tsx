import { ChevronLeft, ChevronRight, X } from 'lucide-react';
import SmartImage from '@/components/smart-image';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import type { PublicGalleryItem } from '@/types';

type GalleryLightboxProps = {
    items: PublicGalleryItem[];
    selectedIndex: number | null;
    onClose: () => void;
    onSelectIndex: (index: number) => void;
    returnFocusTo?: HTMLElement | null;
};

/**
 * Accessible fullscreen gallery lightbox built on Radix Dialog. Supplies focus
 * trapping, Escape to close, background inerting, left/right arrow navigation,
 * and focus restoration to the invoking gallery thumbnail button.
 */
export default function GalleryLightbox({
    items,
    selectedIndex,
    onClose,
    onSelectIndex,
    returnFocusTo,
}: GalleryLightboxProps) {
    const activeItem =
        selectedIndex !== null ? (items[selectedIndex] ?? null) : null;
    const hasMultiple = items.length > 1;

    const handlePrevious = (): void => {
        if (!hasMultiple || selectedIndex === null) {
            return;
        }

        onSelectIndex((selectedIndex - 1 + items.length) % items.length);
    };

    const handleNext = (): void => {
        if (!hasMultiple || selectedIndex === null) {
            return;
        }

        onSelectIndex((selectedIndex + 1) % items.length);
    };

    const resolvedTitle =
        activeItem && activeItem.title.trim() !== ''
            ? activeItem.title
            : (activeItem?.alt ?? 'Pratinjau Foto Galeri');
    const hasDescription =
        activeItem !== null && activeItem.description.trim() !== '';

    return (
        <Dialog
            open={activeItem !== null}
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
        >
            {activeItem && selectedIndex !== null && (
                <DialogContent
                    showCloseButton={false}
                    overlayClassName="bg-slate-950/85 backdrop-blur-md motion-reduce:animate-none motion-reduce:transition-none"
                    onCloseAutoFocus={(event) => {
                        if (!returnFocusTo || !returnFocusTo.isConnected) {
                            return;
                        }

                        event.preventDefault();
                        returnFocusTo.focus();
                    }}
                    onKeyDown={(event) => {
                        if (
                            !hasMultiple ||
                            event.altKey ||
                            event.ctrlKey ||
                            event.metaKey ||
                            event.shiftKey
                        ) {
                            return;
                        }

                        if (event.key === 'ArrowLeft') {
                            event.preventDefault();
                            handlePrevious();
                        } else if (event.key === 'ArrowRight') {
                            event.preventDefault();
                            handleNext();
                        }
                    }}
                    className="flex max-h-[calc(100svh-1.5rem)] w-full max-w-[calc(100%-1.5rem)] flex-col gap-0 overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 p-0 text-white shadow-2xl motion-reduce:animate-none motion-reduce:transition-none sm:max-w-4xl sm:rounded-3xl"
                >
                    <div className="flex shrink-0 items-center justify-between border-b border-slate-800 px-4 py-3 text-white sm:px-6 sm:py-4">
                        <span className="text-xs font-medium text-slate-400">
                            Foto {selectedIndex + 1} dari {items.length}
                        </span>
                        <button
                            type="button"
                            onClick={onClose}
                            aria-label="Tutup pratinjau foto"
                            className="inline-flex size-11 items-center justify-center rounded-full bg-slate-800 text-slate-300 transition outline-none hover:bg-slate-700 hover:text-white focus-visible:ring-3 focus-visible:ring-brand/60 motion-reduce:transition-none"
                        >
                            <X aria-hidden="true" className="size-4" />
                        </button>
                    </div>

                    <div className="relative flex min-h-0 flex-1 items-center justify-center overflow-hidden bg-black">
                        <SmartImage
                            src={activeItem.image_url}
                            alt={activeItem.alt}
                            loading="eager"
                            className="max-h-[55svh] w-full bg-transparent object-contain sm:max-h-[65svh]"
                        />

                        {hasMultiple && (
                            <>
                                <button
                                    type="button"
                                    onClick={handlePrevious}
                                    aria-label="Foto sebelumnya"
                                    className="absolute top-1/2 left-2.5 flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white text-slate-900 shadow-lg transition outline-none hover:bg-slate-100 focus-visible:ring-3 focus-visible:ring-brand/60 motion-reduce:transition-none sm:left-4"
                                >
                                    <ChevronLeft
                                        aria-hidden="true"
                                        className="size-5"
                                    />
                                </button>
                                <button
                                    type="button"
                                    onClick={handleNext}
                                    aria-label="Foto berikutnya"
                                    className="absolute top-1/2 right-2.5 flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white text-slate-900 shadow-lg transition outline-none hover:bg-slate-100 focus-visible:ring-3 focus-visible:ring-brand/60 motion-reduce:transition-none sm:right-4"
                                >
                                    <ChevronRight
                                        aria-hidden="true"
                                        className="size-5"
                                    />
                                </button>
                            </>
                        )}
                    </div>

                    <div className="shrink-0 overflow-y-auto bg-slate-900 p-4 text-white sm:p-6">
                        <DialogTitle className="mb-1 font-display text-base font-bold text-white sm:text-lg">
                            {resolvedTitle}
                        </DialogTitle>
                        {hasDescription ? (
                            <DialogDescription className="text-xs leading-relaxed text-slate-300 sm:text-sm">
                                {activeItem.description}
                            </DialogDescription>
                        ) : (
                            <DialogDescription className="sr-only">
                                {activeItem.alt}
                            </DialogDescription>
                        )}
                    </div>
                </DialogContent>
            )}
        </Dialog>
    );
}
