import { Link } from '@inertiajs/react';
import {
    adminNavigation,
    isAdminNavigationItemActive,
} from '@/lib/admin-navigation';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';

type AdminNavigationProps = {
    onNavigate?: () => void;
};

/**
 * Render the admin navigation shared by the fixed desktop sidebar and the
 * mobile overlay. Upcoming modules stay non-interactive until their route exists.
 */
export default function AdminNavigation({ onNavigate }: AdminNavigationProps) {
    const { currentUrl } = useCurrentUrl();

    return (
        <nav aria-label="Navigasi admin">
            <p className="mb-3 px-3 text-[10px] font-bold tracking-wider text-slate-600 uppercase">
                Manajemen Konten
            </p>
            <ul className="space-y-1.5">
                {adminNavigation.map((item) => {
                    const isActive = isAdminNavigationItemActive(
                        item,
                        currentUrl,
                    );

                    return (
                        <li key={item.label}>
                            {item.href === null ? (
                                <div
                                    aria-disabled="true"
                                    data-upcoming="true"
                                    className="flex items-center justify-between gap-3 rounded-2xl px-4 py-3 text-xs font-semibold text-slate-500"
                                >
                                    <span className="flex min-w-0 items-center gap-3">
                                        <item.icon
                                            className="size-4 shrink-0"
                                            aria-hidden="true"
                                        />
                                        <span className="truncate">
                                            {item.label}
                                        </span>
                                    </span>
                                    <span className="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold tracking-wide text-slate-500 uppercase">
                                        Segera
                                    </span>
                                </div>
                            ) : (
                                <Link
                                    href={item.href}
                                    onClick={onNavigate}
                                    prefetch
                                    aria-current={isActive ? 'page' : undefined}
                                    className={cn(
                                        'flex min-h-11 items-center gap-3 rounded-2xl px-4 py-3 text-xs font-semibold transition-all duration-200 outline-none focus-visible:ring-3 focus-visible:ring-brand/40 focus-visible:ring-offset-2 motion-reduce:transition-none',
                                        isActive
                                            ? 'bg-brand text-white shadow-sm shadow-blue-600/20'
                                            : 'text-slate-600 hover:bg-surface hover:text-slate-900',
                                    )}
                                >
                                    <item.icon
                                        className="size-4 shrink-0"
                                        aria-hidden="true"
                                    />
                                    <span className="truncate">
                                        {item.label}
                                    </span>
                                </Link>
                            )}
                        </li>
                    );
                })}
            </ul>
        </nav>
    );
}
