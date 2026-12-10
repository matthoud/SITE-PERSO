import { Link } from '@inertiajs/react';
import DocCard from '@/components/docs/doc-card';
import DocsShell from '@/components/docs/docs-shell';
import type { DocSummary, DocTreeNode } from '@/types';

type Props = {
    tree: DocTreeNode[];
    query: string;
    results: DocSummary[] | null;
    latest: DocSummary[];
};

function countDocs(nodes: DocTreeNode[]): number {
    return nodes.reduce(
        (total, node) => total + node.docs.length + countDocs(node.children),
        0,
    );
}

export default function DocsIndex({ tree, query, results, latest }: Props) {
    return (
        <DocsShell tree={tree} query={query}>
            <header className="flex flex-col gap-3">
                <div className="font-mono text-[13px] text-primary">/docs</div>
                <h1 className="m-0 text-4xl">Documentations</h1>
                <p className="m-0 max-w-2xl text-foreground-soft">
                    Procédures et notes techniques : systèmes, réseaux,
                    virtualisation, services.
                </p>
            </header>

            {results !== null ? (
                <section
                    aria-labelledby="resultats"
                    className="flex flex-col gap-4"
                >
                    <h2 id="resultats" className="m-0 text-xl">
                        {results.length === 0
                            ? `Aucun résultat pour « ${query} »`
                            : `${results.length} résultat${results.length > 1 ? 's' : ''} pour « ${query} »`}
                    </h2>
                    {results.length === 0 && (
                        <p className="m-0 text-sm text-muted-foreground">
                            Essaie avec d'autres mots, ou parcours les
                            catégories.
                        </p>
                    )}
                    <div className="grid gap-3">
                        {results.map((doc) => (
                            <DocCard key={doc.id} doc={doc} />
                        ))}
                    </div>
                </section>
            ) : (
                <>
                    {tree.length > 0 && (
                        <section
                            aria-labelledby="categories"
                            className="flex flex-col gap-4"
                        >
                            <h2 id="categories" className="m-0 text-xl">
                                Catégories
                            </h2>
                            <div className="grid grid-cols-[repeat(auto-fill,minmax(200px,1fr))] gap-3">
                                {tree.map((node) => {
                                    const count =
                                        node.docs.length +
                                        countDocs(node.children);

                                    return (
                                        <Link
                                            key={`${node.id}-${node.href}`}
                                            href={node.href}
                                            className="flex flex-col gap-1 rounded-xl border border-border bg-card p-4 text-foreground transition-colors hover:border-muted-foreground/40"
                                        >
                                            <span className="font-semibold">
                                                {node.name}
                                            </span>
                                            <span className="font-mono text-xs text-muted-foreground">
                                                {count} doc
                                                {count > 1 ? 's' : ''}
                                                {node.children.length > 0 &&
                                                    ` · ${node.children.map((child) => child.name).join(', ')}`}
                                            </span>
                                        </Link>
                                    );
                                })}
                            </div>
                        </section>
                    )}

                    <section
                        aria-labelledby="dernieres"
                        className="flex flex-col gap-4"
                    >
                        <h2 id="dernieres" className="m-0 text-xl">
                            Dernières publiées
                        </h2>
                        {latest.length > 0 ? (
                            <div className="grid grid-cols-[repeat(auto-fill,minmax(280px,1fr))] gap-3">
                                {latest.map((doc) => (
                                    <DocCard key={doc.id} doc={doc} />
                                ))}
                            </div>
                        ) : (
                            <p className="m-0 text-sm text-muted-foreground">
                                Aucune documentation publiée pour le moment.
                            </p>
                        )}
                    </section>
                </>
            )}
        </DocsShell>
    );
}
