import { Link } from '@inertiajs/react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';

const links = [
    { href: '/admin/portfolio', label: 'Profil', exact: true },
    { href: '/admin/portfolio/missions', label: 'Missions', exact: false },
    {
        href: '/admin/portfolio/experiences',
        label: 'Expériences',
        exact: false,
    },
    { href: '/admin/portfolio/formations', label: 'Formations', exact: false },
    {
        href: '/admin/portfolio/competences',
        label: 'Compétences',
        exact: false,
    },
    { href: '/admin/portfolio/organismes', label: 'Organismes', exact: false },
    {
        href: '/admin/portfolio/documents',
        label: 'Documents',
        exact: false,
    },
    { href: '/admin/portfolio/pages', label: 'Pages', exact: false },
];

/** Onglets de l'administration du portfolio. */
export default function PortfolioAdminNav() {
    const { currentUrl } = useCurrentUrl();
    const active = (link: (typeof links)[number]) =>
        link.exact
            ? currentUrl === link.href
            : currentUrl.startsWith(link.href);

    return (
        <nav
            aria-label="Administration du portfolio"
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

export const portfolioBreadcrumbs = (title?: string, href?: string) => [
    { title: 'Tableau de bord', href: '/espace' },
    { title: 'Portfolio', href: '/admin/portfolio' },
    ...(title && href ? [{ title, href }] : []),
];
