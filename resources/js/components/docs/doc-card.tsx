import { Link } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import { formatMonthYear } from '@/lib/format';
import type { DocSummary } from '@/types';

export function PrivateBadge() {
    return (
        <span className="inline-flex items-center gap-1 rounded-md border border-border px-2 py-0.5 font-mono text-xs text-muted-foreground">
            <Lock aria-hidden className="size-3" />
            Privée
        </span>
    );
}

/** Carte d'une documentation dans une liste (catégorie, recherche, dernières publiées). */
export default function DocCard({
    doc,
    showCategory = true,
}: {
    doc: DocSummary;
    showCategory?: boolean;
}) {
    return (
        <Link
            href={doc.href}
            className="flex flex-col gap-1.5 rounded-xl border border-border bg-card p-4 text-foreground transition-colors hover:border-muted-foreground/40"
        >
            <div className="flex flex-wrap items-center gap-2 font-mono text-xs text-muted-foreground">
                {showCategory && (
                    <span className="text-primary">{doc.category}</span>
                )}
                {doc.updated_at && (
                    <span>mis à jour {formatMonthYear(doc.updated_at)}</span>
                )}
                {doc.is_private && <PrivateBadge />}
            </div>
            <div className="font-semibold">{doc.title}</div>
            {doc.excerpt && (
                <p className="m-0 line-clamp-2 text-sm text-foreground-soft">
                    {doc.excerpt}
                </p>
            )}
        </Link>
    );
}
