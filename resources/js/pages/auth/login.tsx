import { Form } from '@inertiajs/react';
import { AlertCircle } from 'lucide-react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import SeoHead from '@/components/seo-head';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthCardLayout from '@/layouts/auth/auth-card-layout';
import { store } from '@/routes/login';

const inputClassName =
    'h-auto rounded-2xl border-slate-200 bg-[#F8FAFC] px-4 py-3 text-sm text-slate-900 placeholder:text-slate-600 focus-visible:border-[#0066FF] focus-visible:bg-white focus-visible:ring-[#0066FF]/20 aria-invalid:border-red-500 aria-invalid:ring-red-500/20';

export default function Login() {
    return (
        <>
            <SeoHead title="Masuk Admin" />

            <Form
                {...store.form()}
                disableWhileProcessing
                resetOnSuccess={['password']}
                className="space-y-4"
            >
                {({ processing, errors }) => {
                    const errorMessages = Array.from(
                        new Set(
                            Object.values(errors).filter(
                                (message): message is string =>
                                    Boolean(message),
                            ),
                        ),
                    );

                    return (
                        <>
                            {errorMessages.length > 0 && (
                                <div
                                    id="login-error-summary"
                                    role="alert"
                                    aria-live="assertive"
                                    className="mb-1 flex items-start gap-2.5 rounded-2xl border border-red-200 bg-red-50 p-3.5 text-xs text-red-700"
                                >
                                    <AlertCircle
                                        className="mt-0.5 size-4 shrink-0"
                                        aria-hidden="true"
                                    />
                                    <div className="space-y-1">
                                        <p className="font-semibold">
                                            Autentikasi gagal
                                        </p>
                                        {errorMessages.length === 1 ? (
                                            <p>{errorMessages[0]}</p>
                                        ) : (
                                            <ul className="list-inside list-disc space-y-0.5">
                                                {errorMessages.map(
                                                    (message) => (
                                                        <li key={message}>
                                                            {message}
                                                        </li>
                                                    ),
                                                )}
                                            </ul>
                                        )}
                                    </div>
                                </div>
                            )}

                            <div className="grid gap-1.5">
                                <Label
                                    htmlFor="username"
                                    className="text-xs font-semibold text-slate-700"
                                >
                                    Username Admin
                                </Label>
                                <Input
                                    id="username"
                                    type="text"
                                    name="username"
                                    required
                                    autoFocus
                                    autoComplete="username"
                                    autoCapitalize="none"
                                    spellCheck={false}
                                    placeholder="Masukkan username"
                                    aria-invalid={
                                        errors.username ? true : undefined
                                    }
                                    aria-describedby={
                                        errors.username
                                            ? 'username-error'
                                            : undefined
                                    }
                                    className={inputClassName}
                                />
                                <InputError
                                    id="username-error"
                                    message={errors.username}
                                    className="text-xs"
                                />
                            </div>

                            <div className="grid gap-1.5">
                                <Label
                                    htmlFor="password"
                                    className="text-xs font-semibold text-slate-700"
                                >
                                    Kata Sandi
                                </Label>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    autoComplete="current-password"
                                    placeholder="Masukkan kata sandi"
                                    showLabel="Tampilkan kata sandi"
                                    hideLabel="Sembunyikan kata sandi"
                                    aria-invalid={
                                        errors.password ? true : undefined
                                    }
                                    aria-describedby={
                                        errors.password
                                            ? 'password-error'
                                            : undefined
                                    }
                                    className={inputClassName}
                                />
                                <InputError
                                    id="password-error"
                                    message={errors.password}
                                    className="text-xs"
                                />
                            </div>

                            <div className="flex min-h-11 items-center gap-2.5 pt-0.5">
                                <Checkbox
                                    id="remember"
                                    name="remember"
                                    className="border-slate-300 focus-visible:border-[#0066FF] focus-visible:ring-[#0066FF]/20 data-[state=checked]:border-[#0066FF] data-[state=checked]:bg-[#0066FF]"
                                />
                                <Label
                                    htmlFor="remember"
                                    className="cursor-pointer text-xs font-medium text-slate-600"
                                >
                                    Ingat saya di perangkat ini
                                </Label>
                            </div>

                            <Button
                                type="submit"
                                className="mt-2 h-auto w-full rounded-full bg-[#0066FF] py-3.5 text-xs font-semibold text-white shadow-sm shadow-blue-600/20 hover:bg-[#0052CC] focus-visible:border-[#0066FF] focus-visible:ring-[#0066FF]/30"
                                disabled={processing}
                                data-test="login-button"
                            >
                                {processing && <Spinner aria-hidden="true" />}
                                <span>
                                    {processing
                                        ? 'Memproses...'
                                        : 'Masuk Dashboard'}
                                </span>
                            </Button>
                        </>
                    );
                }}
            </Form>
        </>
    );
}

Login.layout = (page: ReactNode) => (
    <AuthCardLayout
        badge="Autentikasi Administrator"
        title="Masuk ke Dashboard Admin"
        description="Kelola data divisi, anggota, berita, galeri, serta foto beranda OSIS SMP Baitul Quran Yogyakarta."
    >
        {page}
    </AuthCardLayout>
);
