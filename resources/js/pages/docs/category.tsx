import { Link } from '@inertiajs/react';
import DocsBreadcrumb from '@/components/docs/breadcrumb';
import DocCard from '@/components/docs/doc-card';
import DocsShell from '@/components/docs/docs-shell';
import type { DocBreadcrumb, DocSummary, DocTreeNode } from '@/types';

type Props = {
    tree: DocTreeNode[];
    category: {
        name: string;
        description: string | null;
        breadcrumb: DocBreadcrumb[];
    };
    docs: DocSummary[];
};

function findNode(nodes: DocTreeNode[], href: string): DocTreeNode | null {
    for (const node of nodes) {
        if (node.href === href) {
            return node;
        }

        const found = findNode(node.children, href);

        if (found) {
            return found;
        }
    }

    return null;
}

export default function DocsCategory({ tree, category, docs }: Props) {
    const current = category.breadcrumb.at(-1);
    const children = current
        ? (findNode(tree, current.href)?.children ?? [])
        : [];

    return (
        <DocsShell tree={tree}>
            <header className="flex flex-col gap-3">
                <DocsBreadcrumb
                    items={category.breadcrumb.slice(0, -1)}
                    current={category.name}
                />
                <h1 className="m-0 text-4xl">{category.name}</h1>
                {category.description && (
                    <p className="m-0 max-w-2xl text-foreground-soft">
                        {category.description}
                    </p>
                )}
            </header>

            {children.length > 0 && (
                <section
                    aria-labelledby="sous-categories"
                    className="flex flex-col gap-3"
                >
                    <h2 id="sous-categories" className="m-0 text-xl">
                        Sous-catégories
                    </h2>
                    <ul className="m-0 flex list-none flex-wrap gap-2 p-0">
                        {children.map((child) => (
                            <li key={child.href}>
                                <Link
                                    href={child.href}
                                    className="inline-flex rounded-lg border border-border px-3 py-1.5 text-sm text-foreground-soft hover:text-foreground"
                                >
                                    {child.name}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            {docs.length > 0 && (
                <section
                    aria-label="Documentations de la catégorie"
                    className="grid gap-3"
                >
                    {docs.map((doc) => (
                        <DocCard key={doc.id} doc={doc} showCategory={false} />
                    ))}
                </section>
            )}
        </DocsShell>
    );
}
