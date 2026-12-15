import { Form } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import Heading from '@/components/heading';
import TwoFactorRecoveryCodes from '@/components/two-factor-recovery-codes';
import TwoFactorSetupModal from '@/components/two-factor-setup-modal';
import { Button } from '@/components/ui/button';
import { useDialogReturnFocus } from '@/hooks/use-dialog-return-focus';
import { useTwoFactorAuth } from '@/hooks/use-two-factor-auth';
import { disable, enable } from '@/routes/two-factor';

export type Props = {
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
};

export default function ManageTwoFactor(props: Props) {
    const requiresConfirmation = props.requiresConfirmation ?? false;
    const twoFactorEnabled = props.twoFactorEnabled ?? false;

    const {
        qrCodeSvg,
        hasSetupData,
        manualSetupKey,
        clearSetupData,
        clearTwoFactorAuthData,
        fetchSetupData,
        recoveryCodesList,
        fetchRecoveryCodes,
        errors,
    } = useTwoFactorAuth();
    const [showSetupModal, setShowSetupModal] = useState<boolean>(false);
    const prevTwoFactorEnabled = useRef(twoFactorEnabled);
    const sectionRef = useRef<HTMLDivElement | null>(null);
    const setupModalFocus = useDialogReturnFocus({
        fallbackRef: sectionRef,
    });

    useEffect(() => {
        if (prevTwoFactorEnabled.current && !twoFactorEnabled) {
            clearTwoFactorAuthData();
        }

        prevTwoFactorEnabled.current = twoFactorEnabled;
    }, [twoFactorEnabled, clearTwoFactorAuthData]);

    if (!(props.canManageTwoFactor ?? false)) {
        return null;
    }

    return (
        <div ref={sectionRef} tabIndex={-1} className="space-y-6 outline-none">
            <Heading
                variant="small"
                title="Autentikasi Dua Faktor (2FA)"
                description="Kelola pengamanan tambahan dengan aplikasi autentikator TOTP."
            />
            {twoFactorEnabled ? (
                <div className="flex flex-col items-start justify-start space-y-4">
                    <p className="text-sm text-muted-foreground">
                        Saat login, Anda akan diminta memasukkan kode PIN acak
                        dari aplikasi autentikator TOTP di ponsel Anda.
                    </p>

                    <div className="relative inline">
                        <Form {...disable.form()}>
                            {({ processing }) => (
                                <Button
                                    variant="destructive"
                                    type="submit"
                                    disabled={processing}
                                >
                                    {processing
                                        ? 'Menonaktifkan...'
                                        : 'Nonaktifkan 2FA'}
                                </Button>
                            )}
                        </Form>
                    </div>

                    <TwoFactorRecoveryCodes
                        recoveryCodesList={recoveryCodesList}
                        fetchRecoveryCodes={fetchRecoveryCodes}
                        errors={errors}
                    />
                </div>
            ) : (
                <div className="flex flex-col items-start justify-start space-y-4">
                    <p className="text-sm text-muted-foreground">
                        Aktifkan autentikasi dua faktor untuk menambahkan kode
                        verifikasi sementara dari aplikasi autentikator TOTP
                        saat login.
                    </p>

                    <div>
                        {hasSetupData ? (
                            <Button
                                onClick={(event) => {
                                    setupModalFocus.captureTrigger(
                                        event.currentTarget,
                                    );
                                    setShowSetupModal(true);
                                }}
                            >
                                <ShieldCheck aria-hidden="true" />
                                Lanjutkan Pengaturan
                            </Button>
                        ) : (
                            <Form
                                {...enable.form()}
                                onSuccess={() => setShowSetupModal(true)}
                            >
                                {({ processing }) => (
                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        onClick={(event) =>
                                            setupModalFocus.captureTrigger(
                                                event.currentTarget,
                                            )
                                        }
                                    >
                                        {processing
                                            ? 'Menyiapkan...'
                                            : 'Aktifkan 2FA'}
                                    </Button>
                                )}
                            </Form>
                        )}
                    </div>
                </div>
            )}

            <TwoFactorSetupModal
                isOpen={showSetupModal}
                onClose={() => setShowSetupModal(false)}
                requiresConfirmation={requiresConfirmation}
                twoFactorEnabled={twoFactorEnabled}
                qrCodeSvg={qrCodeSvg}
                manualSetupKey={manualSetupKey}
                clearSetupData={clearSetupData}
                fetchSetupData={fetchSetupData}
                errors={errors}
                onCloseAutoFocus={setupModalFocus.onCloseAutoFocus}
            />
        </div>
    );
}
