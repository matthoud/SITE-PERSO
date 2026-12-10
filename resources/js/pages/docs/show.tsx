import { Link } from '@inertiajs/react';
import DocsBreadcrumb from '@/components/docs/breadcrumb';
import { PrivateBadge } from '@/components/docs/doc-card';
import DocsShell from '@/components/docs/docs-shell';
import Prose from '@/components/portal/prose';
import { formatBytes } from '@/lib/format';
import { cn } from '@/lib/utils';
import type {
    DocBreadcrumb,
    DocLink,
    DocSummary,
    DocTocEntry,
    DocTreeNode,
} from '@/types';

type Props = {
    tree: DocTreeNode[];
    doc: DocSummary & {
        html: string | null;
        toc: DocTocEntry[];
        reading_minutes: number;
        tags: string[];
        breadcrumb: DocBreadcrumb[];
        attachments: {
            id: number;
            name: string;
            size: number;
            is_image: boolean;
            url: string;
        }[];
    };
    previous: DocLink | null;
    next: DocLink | null;
};

const fullDate = new Intl.DateTimeFormat('fr-FR', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

function Toc({ entries }: { entries: DocTocEntry[] }) {
    return (
        <nav aria-labelledby="sur-cette-page">
            <div
                id="sur-cette-page"
                className="mb-2 font-mono text-xs text-muted-foreground"
            >
                Sur cette page
            </div>
            <ul className="m-0 flex list-none flex-col gap-1 border-l border-separator p-0 text-sm">
                {entries.map((entry) => (
                    <li key={entry.id}>
                        <a
                            href={`#${entry.id}`}
                            className={cn(
                                'block py-0.5 text-muted-foreground hover:text-foreground',
                                entry.level === 3 ? 'pl-6' : 'pl-3',
                            )}
                        >
                            {entry.text}
                        </a>
                    </li>
                ))}
            </ul>
        </nav>
    );
}

export default function DocsShow({ tree, doc, previous, next }: Props) {
    return (
        <DocsShell
            tree={tree}
            aside={doc.toc.length > 1 ? <Toc entries={doc.toc} /> : undefined}
        >
            <article className="flex max-w-3xl flex-col gap-8">
                <header className="flex flex-col gap-3">
                    <DocsBreadcrumb items={doc.breadcrumb} />
                    <h1 className="m-0 text-3xl sm:text-4xl">{doc.title}</h1>
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-2 font-mono text-xs text-muted-foreground">
                        {doc.updated_at && (
                            <span>
                                Mis à jour le{' '}
                                <time dateTime={doc.updated_at}>
                                    {fullDate.format(new Date(doc.updated_at))}
                                </time>
                            </span>
                        )}
                        <span>{doc.reading_minutes} min de lecture</span>
                        {doc.is_private && <PrivateBadge />}
                    </div>
                    {doc.tags.length > 0 && (
                        <ul
                            aria-label="Mots-clés"
                            className="m-0 flex list-none flex-wrap gap-1.5 p-0"
                        >
                            {doc.tags.map((tag) => (
                                <li
                                    key={tag}
                                    className="rounded-md bg-surface-2 px-2 py-0.5 font-mono text-xs text-muted-foreground"
                                >
                                    {tag}
                                </li>
                            ))}
                        </ul>
                    )}
                </header>

                {doc.html ? (
                    <Prose html={doc.html} />
                ) : (
                    <p className="text-muted-foreground">
                        Cette documentation est vide.
                    </p>
                )}

                {doc.attachments.length > 0 && (
                    <section
                        aria-labelledby="fichiers-joints"
                        className="flex flex-col gap-2 rounded-xl border border-border bg-card p-4"
                    >
                        <h2
                            id="fichiers-joints"
                            className="m-0 font-sans text-sm font-medium"
                        >
                            Fichiers joints
                        </h2>
                        <ul className="m-0 flex list-none flex-col gap-1.5 p-0 text-sm">
                            {doc.attachments.map((a) => (
                                <li key={a.id} className="flex gap-2">
                                    <a
                                        href={a.url}
                                        className="min-w-0 truncate text-primary underline-offset-2 hover:underline"
                                    >
                                        {a.name}
                                    </a>
                                    <span className="font-mono text-xs leading-5 text-muted-foreground">
                                        {formatBytes(a.size)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                {(previous || next) && (
                    <nav
                        aria-label="Documentations voisines"
                        className="grid gap-3 border-t border-separator pt-6 sm:grid-cols-2"
                    >
                        {previous ? (
                            <Link
                                href={previous.href}
                                className="flex flex-col gap-1 rounded-xl border border-border p-4 hover:border-muted-foreground/40"
                            >
                                <span className="font-mono text-xs text-muted-foreground">
                                    ← Précédente
                                </span>
                                <span className="font-medium text-foreground">
                                    {previous.title}
                                </span>
                            </Link>
                        ) : (
                            <span aria-hidden />
                        )}
                        {next && (
                            <Link
                                href={next.href}
                                className="flex flex-col gap-1 rounded-xl border border-border p-4 text-right hover:border-muted-foreground/40"
                            >
                                <span className="font-mono text-xs text-muted-foreground">
                                    Suivante →
                                </span>
                                <span className="font-medium text-foreground">
                                    {next.title}
                                </span>
                            </Link>
                        )}
                    </nav>
                )}
            </article>
        </DocsShell>
    );
}
