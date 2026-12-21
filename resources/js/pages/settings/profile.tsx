import { useForm, usePage } from '@inertiajs/react';
import { type FormEvent, useEffect } from 'react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import SeoHead from '@/components/seo-head';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';

type PageProps = {
    auth: Auth;
};

export default function Profile() {
    const { auth } = usePage<PageProps>().props;
    const { data, setData, patch, processing, errors, recentlySuccessful } =
        useForm({
            name: auth.user.name,
            username: auth.user.username,
            email: auth.user.email ?? '',
        });

    useEffect(() => {
        setData({
            name: auth.user.name,
            username: auth.user.username,
            email: auth.user.email ?? '',
        });
    }, [auth.user.name, auth.user.username, auth.user.email, setData]);

    const handleSubmit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();
        patch(ProfileController.update.url(), {
            preserveScroll: true,
        });
    };

    return (
        <>
            <SeoHead title="Pengaturan Profil" />

            <h1 className="sr-only">Pengaturan Profil</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Informasi Profil"
                    description="Perbarui nama tampilan, username untuk login, dan alamat email opsional administrator."
                />

                <form onSubmit={handleSubmit} className="space-y-6">
                    <div className="grid gap-2">
                        <Label htmlFor="name">Nama Lengkap</Label>

                        <Input
                            id="name"
                            className="mt-1 block w-full"
                            value={data.name}
                            onChange={(event) =>
                                setData('name', event.target.value)
                            }
                            name="name"
                            required
                            autoComplete="name"
                            placeholder="Masukkan nama lengkap"
                            aria-invalid={errors.name ? true : undefined}
                            aria-describedby={
                                errors.name ? 'name-error' : undefined
                            }
                        />

                        <InputError
                            id="name-error"
                            className="mt-1"
                            message={errors.name}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="username">Username</Label>

                        <Input
                            id="username"
                            type="text"
                            className="mt-1 block w-full"
                            value={data.username}
                            onChange={(event) =>
                                setData('username', event.target.value)
                            }
                            name="username"
                            required
                            autoComplete="username"
                            autoCapitalize="none"
                            spellCheck={false}
                            placeholder="contoh: osis.admin"
                            aria-invalid={errors.username ? true : undefined}
                            aria-describedby={
                                errors.username
                                    ? 'username-error'
                                    : 'username-help'
                            }
                        />

                        <p
                            id="username-help"
                            className="text-xs text-muted-foreground"
                        >
                            Gunakan 3–50 karakter huruf kecil, angka, titik (.),
                            garis bawah (_), atau tanda hubung (-). Username
                            otomatis disimpan dalam huruf kecil.
                        </p>

                        <InputError
                            id="username-error"
                            className="mt-1"
                            message={errors.username}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="email">Alamat Email (Opsional)</Label>

                        <Input
                            id="email"
                            type="email"
                            className="mt-1 block w-full"
                            value={data.email}
                            onChange={(event) =>
                                setData('email', event.target.value)
                            }
                            name="email"
                            autoComplete="email"
                            placeholder="Kosongkan jika tidak menggunakan email"
                            aria-invalid={errors.email ? true : undefined}
                            aria-describedby={
                                errors.email ? 'email-error' : 'email-help'
                            }
                        />

                        <p
                            id="email-help"
                            className="text-xs text-muted-foreground"
                        >
                            Email bersifat opsional dan dapat dikosongkan. Login
                            administrator tetap menggunakan username.
                        </p>

                        <InputError
                            id="email-error"
                            className="mt-1"
                            message={errors.email}
                        />
                    </div>

                    <div className="flex flex-wrap items-center gap-4">
                        <Button
                            type="submit"
                            disabled={processing}
                            data-test="update-profile-button"
                        >
                            {processing && <Spinner aria-hidden="true" />}
                            <span>
                                {processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Perubahan'}
                            </span>
                        </Button>

                        {recentlySuccessful && (
                            <p
                                role="status"
                                aria-live="polite"
                                className="text-sm font-medium text-emerald-700"
                            >
                                Profil berhasil diperbarui.
                            </p>
                        )}
                    </div>
                </form>
            </div>
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Pengaturan Profil',
            href: edit(),
        },
    ],
};
