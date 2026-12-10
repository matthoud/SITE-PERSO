import { Form, Link } from '@inertiajs/react';
import { BookOpen, Search } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import type { DocTreeNode } from '@/types';

function SearchForm({ query }: { query?: string }) {
    return (
        <Form action="/docs" method="get" role="search" className="relative">
            <label htmlFor="docs-search" className="sr-only">
                Rechercher dans les documentations
            </label>
            <Search
                aria-hidden
                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <input
                id="docs-search"
                type="search"
                name="q"
                defaultValue={query}
                placeholder="Rechercher…"
                className="h-10 w-full rounded-lg border border-border bg-card pr-3 pl-9 text-sm placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            />
        </Form>
    );
}

function TreeNodes({
    nodes,
    onNavigate,
}: {
    nodes: DocTreeNode[];
    onNavigate?: () => void;
}) {
    const { isCurrentUrl } = useCurrentUrl();
    const linkClass = (href: string) =>
        cn(
            'block rounded-md px-2 py-1 text-sm text-muted-foreground hover:bg-surface-2 hover:text-foreground',
            isCurrentUrl(href) && 'bg-surface-2 text-foreground',
        );

    return (
        <ul className="m-0 flex list-none flex-col gap-0.5 p-0">
            {nodes.map((node) => (
                <li key={`${node.id}-${node.href}`}>
                    <Link
                        href={node.href}
                        onClick={onNavigate}
                        aria-current={
                            isCurrentUrl(node.href) ? 'page' : undefined
                        }
                        className={cn(
                            linkClass(node.href),
                            'font-medium text-foreground-soft',
                        )}
                    >
                        {node.name}
                    </Link>
                    {(node.docs.length > 0 || node.children.length > 0) && (
                        <div className="ml-2 border-l border-separator pl-2">
                            {node.docs.length > 0 && (
                                <ul className="m-0 flex list-none flex-col gap-0.5 p-0">
                                    {node.docs.map((doc) => (
                                        <li key={doc.href}>
                                            <Link
                                                href={doc.href}
                                                onClick={onNavigate}
                                                aria-current={
                                                    isCurrentUrl(doc.href)
                                                        ? 'page'
                                                        : undefined
                                                }
                                                className={linkClass(doc.href)}
                                            >
                                                {doc.title}
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                            {node.children.length > 0 && (
                                <TreeNodes
                                    nodes={node.children}
                                    onNavigate={onNavigate}
                                />
                            )}
                        </div>
                    )}
                </li>
            ))}
        </ul>
    );
}

function Sidebar({
    tree,
    query,
    onNavigate,
}: {
    tree: DocTreeNode[];
    query?: string;
    onNavigate?: () => void;
}) {
    return (
        <div className="flex flex-col gap-5">
            <SearchForm query={query} />
            <nav aria-label="Catégories des documentations">
                <Link
                    href="/docs"
                    onClick={onNavigate}
                    className="mb-2 block font-mono text-xs text-muted-foreground hover:text-foreground"
                >
                    /docs
                </Link>
                {tree.length > 0 ? (
                    <TreeNodes nodes={tree} onNavigate={onNavigate} />
                ) : (
                    <p className="text-sm text-muted-foreground">
                        Aucune documentation publiée.
                    </p>
                )}
            </nav>
        </div>
    );
}

/**
 * Cadre commun des pages de documentation : recherche et arborescence à gauche
 * (dans un panneau sur mobile), contenu au centre, et un éventuel sommaire à droite.
 */
export default function DocsShell({
    tree,
    query,
    aside,
    children,
}: {
    tree: DocTreeNode[];
    query?: string;
    aside?: React.ReactNode;
    children: React.ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <div className="flex gap-10 pt-8">
            <aside className="hidden w-60 shrink-0 lg:block">
                <div className="sticky top-24 max-h-[calc(100svh-7rem)] overflow-y-auto pr-1 pb-6">
                    <Sidebar tree={tree} query={query} />
                </div>
            </aside>

            <div className="flex min-w-0 flex-1 flex-col gap-6">
                <div className="lg:hidden">
                    <Sheet open={open} onOpenChange={setOpen}>
                        <SheetTrigger asChild>
                            <Button variant="outline" size="sm">
                                <BookOpen aria-hidden />
                                Catégories et recherche
                            </Button>
                        </SheetTrigger>
                        <SheetContent
                            side="left"
                            className="w-80 overflow-y-auto"
                        >
                            <SheetHeader>
                                <SheetTitle>Documentations</SheetTitle>
                                <SheetDescription className="sr-only">
                                    Recherche et liste des catégories
                                </SheetDescription>
                            </SheetHeader>
                            <div className="px-4 pb-6">
                                <Sidebar
                                    tree={tree}
                                    query={query}
                                    onNavigate={() => setOpen(false)}
                                />
                            </div>
                        </SheetContent>
                    </Sheet>
                </div>
                {children}
            </div>

            {aside && (
                <aside className="hidden w-52 shrink-0 xl:block">
                    <div className="sticky top-24">{aside}</div>
                </aside>
            )}
        </div>
    );
}
