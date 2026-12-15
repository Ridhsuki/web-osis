import SmartImage from '@/components/smart-image';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import type { PublicMember } from '@/types';

type MemberDetailModalProps = {
    member: PublicMember | null;
    onClose: () => void;
    returnFocusTo?: HTMLElement | null;
};

/**
 * Shared member detail modal. Radix Dialog supplies focus trapping and Escape
 * to close. The card that opened the modal is focused again on close because the
 * dialog is opened programmatically rather than through a Radix trigger.
 */
export default function MemberDetailModal({
    member,
    onClose,
    returnFocusTo,
}: MemberDetailModalProps) {
    return (
        <Dialog
            open={member !== null}
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
        >
            {member && (
                <DialogContent
                    onCloseAutoFocus={(event) => {
                        if (!returnFocusTo || !returnFocusTo.isConnected) {
                            return;
                        }

                        event.preventDefault();
                        returnFocusTo.focus();
                    }}
                    className="max-h-[calc(100svh-2rem)] w-full max-w-2xl gap-0 overflow-y-auto rounded-3xl border-0 bg-white p-0 shadow-2xl sm:max-w-2xl sm:rounded-[2rem]"
                >
                    <DialogDescription className="sr-only">
                        Profil lengkap {member.name}, anggota{' '}
                        {member.division_name}.
                    </DialogDescription>

                    <div className="grid grid-cols-1 md:grid-cols-12">
                        <div className="aspect-[4/3] max-h-60 bg-[#EEF2F6] md:col-span-5 md:aspect-auto md:max-h-none">
                            <SmartImage
                                src={member.photo_url}
                                alt={`Foto ${member.name}`}
                                className="h-full w-full object-cover object-top"
                            />
                        </div>

                        <div className="flex flex-col justify-between p-5 sm:p-8 md:col-span-7">
                            <div>
                                <div className="mb-2.5 flex flex-wrap items-center gap-1.5 sm:mb-3 sm:gap-2">
                                    <span className="rounded-full bg-brand-soft px-3 py-1 text-[11px] font-semibold text-brand-hover sm:text-xs">
                                        {member.division_name}
                                    </span>
                                    <span className="rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-700 sm:text-xs">
                                        {member.gender_label}
                                    </span>
                                </div>

                                <DialogTitle className="mb-3 font-display text-xl font-extrabold text-ink sm:mb-4 sm:text-2xl">
                                    {member.name}
                                </DialogTitle>

                                <div className="rounded-2xl border border-slate-100 bg-[#F8FAFC] p-3.5 sm:p-4">
                                    <p className="mb-1.5 text-[10px] font-bold tracking-wider text-slate-600 uppercase sm:mb-2 sm:text-[11px]">
                                        Visi &amp; Misi Kepengurusan
                                    </p>
                                    <p className="text-xs leading-relaxed whitespace-pre-line text-slate-700 sm:text-sm">
                                        {member.vision_mission}
                                    </p>
                                </div>
                            </div>

                            <div className="mt-5 flex items-center justify-between gap-2 border-t border-slate-100 pt-3.5 text-[11px] text-slate-600 sm:mt-6 sm:pt-4">
                                {member.registered_at_label ? (
                                    <span>
                                        Terdaftar: {member.registered_at_label}
                                    </span>
                                ) : (
                                    <span />
                                )}
                                <button
                                    type="button"
                                    onClick={onClose}
                                    className="inline-flex min-h-11 items-center rounded-full bg-ink px-4 py-2 text-xs font-semibold text-white transition outline-none hover:bg-slate-800 focus-visible:ring-3 focus-visible:ring-brand/40 sm:px-5"
                                >
                                    Tutup Profil
                                </button>
                            </div>
                        </div>
                    </div>
                </DialogContent>
            )}
        </Dialog>
    );
}
