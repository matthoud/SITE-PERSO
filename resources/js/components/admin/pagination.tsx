import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: { url: string | null; label: string; active: boolean }[];
};

/** Pagination Laravel : précédent, numéros de page, suivant. */
export default function Pagination({ page }: { page: Paginated<unknown> }) {
    if (page.last_page <= 1) {
        return page.total > 0 ? (
            <p className="m-0 text-xs text-muted-foreground">
                {page.total} élément(s)
            </p>
        ) : null;
    }

    const numbers = page.links.slice(1, -1);
    const item =
        'inline-flex min-w-9 min-h-9 items-center justify-center rounded-md border px-2 text-sm';

    return (
        <nav
            aria-label="Pagination"
            className="flex flex-wrap items-center justify-between gap-3"
        >
            <p className="m-0 text-xs text-muted-foreground">
                {page.from}–{page.to} sur {page.total}
            </p>
            <div className="flex flex-wrap gap-1">
                {page.prev_page_url && (
                    <Link
                        href={page.prev_page_url}
                        preserveScroll
                        className={cn(item, 'border-border')}
                        rel="prev"
                    >
                        ← Précédente
                    </Link>
                )}
                {numbers.map((link) =>
                    link.url === null ? (
                        <span
                            key={link.label}
                            className={cn(
                                item,
                                'border-transparent text-muted-foreground',
                            )}
                        >
                            …
                        </span>
                    ) : (
                        <Link
                            key={link.label}
                            href={link.url}
                            preserveScroll
                            aria-current={link.active ? 'page' : undefined}
                            className={cn(
                                item,
                                link.active
                                    ? 'border-primary bg-primary/10'
                                    : 'border-border',
                            )}
                        >
                            {link.label}
                        </Link>
                    ),
                )}
                {page.next_page_url && (
                    <Link
                        href={page.next_page_url}
                        preserveScroll
                        className={cn(item, 'border-border')}
                        rel="next"
                    >
                        Suivante →
                    </Link>
                )}
            </div>
        </nav>
    );
}
