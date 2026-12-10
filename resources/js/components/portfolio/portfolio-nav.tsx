import { Link } from '@inertiajs/react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import type { PortfolioPageLink } from '@/types';

const anchors = [
    { id: 'presentation', label: 'Présentation' },
    { id: 'parcours', label: 'Parcours' },
    { id: 'experiences', label: 'Expériences' },
    { id: 'competences', label: 'Compétences' },
    { id: 'missions', label: 'Missions' },
];

/** Sous-navigation du portfolio, présente sur toutes ses pages. */
export default function PortfolioNav({
    pages,
}: {
    pages: PortfolioPageLink[];
}) {
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <nav
            aria-label="Portfolio"
            className="-mx-4 overflow-x-auto border-b border-separator px-4 sm:mx-0 sm:px-0"
        >
            <div className="flex gap-1 py-2">
                {anchors.map((anchor) => (
                    <a
                        key={anchor.id}
                        href={`/portfolio#${anchor.id}`}
                        className="rounded-lg px-3 py-2 text-sm whitespace-nowrap text-muted-foreground hover:bg-surface-2 hover:text-foreground"
                    >
                        {anchor.label}
                    </a>
                ))}
                {pages.map((page) => (
                    <Link
                        key={page.href}
                        href={page.href}
                        aria-current={
                            isCurrentUrl(page.href) ? 'page' : undefined
                        }
                        className={cn(
                            'rounded-lg px-3 py-2 text-sm whitespace-nowrap text-muted-foreground hover:bg-surface-2 hover:text-foreground',
                            isCurrentUrl(page.href) &&
                                'bg-surface-2 text-foreground',
                        )}
                    >
                        {page.title}
                    </Link>
                ))}
            </div>
        </nav>
    );
}
