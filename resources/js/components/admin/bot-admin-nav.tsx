import { Link } from '@inertiajs/react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';

const links = [
    { href: '/admin/bot', label: 'Présentation', exact: true },
    { href: '/admin/bot/modules', label: 'Modules', exact: false },
    { href: '/admin/bot/commandes', label: 'Commandes', exact: false },
    { href: '/admin/bot/versions', label: 'Versions', exact: false },
];

/** Onglets de l'administration du bot. */
export default function BotAdminNav() {
    const { isCurrentUrl, currentUrl } = useCurrentUrl();
    const active = (link: (typeof links)[number]) =>
        link.exact ? isCurrentUrl(link.href) : currentUrl.startsWith(link.href);

    return (
        <nav
            aria-label="Administration du bot"
            className="overflow-x-auto border-b border-separator"
        >
            <div className="flex gap-1 pb-2">
                {links.map((link) => (
                    <Link
                        key={link.href}
                        href={link.href}
                        aria-current={active(link) ? 'page' : undefined}
                        className={cn(
                            'rounded-lg px-3 py-2 text-sm whitespace-nowrap text-muted-foreground hover:bg-surface-2 hover:text-foreground',
                            active(link) && 'bg-surface-2 text-foreground',
                        )}
                    >
                        {link.label}
                    </Link>
                ))}
            </div>
        </nav>
    );
}

export const botBreadcrumbs = (title?: string, href?: string) => [
    { title: 'Tableau de bord', href: '/espace' },
    { title: 'Bot Discord', href: '/admin/bot' },
    ...(title && href ? [{ title, href }] : []),
];
