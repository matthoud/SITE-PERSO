import { Head, Link, router } from '@inertiajs/react';
import {
    ExternalLink,
    FilePlus2,
    FolderTree,
    Lock,
    Search,
} from 'lucide-react';
import { useState } from 'react';
import { controlClass } from '@/components/admin/field';
import PageHeader from '@/components/admin/page-header';
import { publicationTone } from '@/components/admin/publication';
import Pagination from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { StatusLabel } from '@/components/portal/status';
import { Button } from '@/components/ui/button';
import { formatSince } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Labelled } from '@/types';

type Row = {
    id: number;
    title: string;
    category: string | null;
    visibility: Labelled<'public' | 'private'>;
    state: Labelled<'draft' | 'published' | 'scheduled'>;
    updated_at: string | null;
    public_url: string | null;
    edit_url: string;
};

type Filters = {
    q: string;
    status: string;
    visibility: string;
    category: string;
};

type Props = {
    docs: Paginated<Row>;
    filters: Filters;
    categories: { id: number; name: string; depth: number }[];
};

export default function AdminDocsIndex({ docs, filters, categories }: Props) {
    const [form, setForm] = useState<Filters>(filters);
    const active = Object.values(filters).some((value) => value !== '');

    const apply = (next: Filters) => {
        setForm(next);
        router.get(
            '/admin/docs',
            Object.fromEntries(
                Object.entries(next).filter(([, value]) => value !== ''),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Documentations" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Documentations"
                    description="Procédures et notes techniques, publiques ou privées."
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link href="/admin/categories/doc">
                                    <FolderTree aria-hidden />
                                    Catégories
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link href="/admin/docs/nouvelle">
                                    <FilePlus2 aria-hidden />
                                    Nouvelle documentation
                                </Link>
                            </Button>
                        </>
                    }
                />

                <form
                    role="search"
                    className="flex flex-wrap items-end gap-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        apply(form);
                    }}
                >
                    <div className="relative min-w-56 flex-1">
                        <label htmlFor="q" className="sr-only">
                            Rechercher par titre
                        </label>
                        <Search
                            aria-hidden
                            className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <input
                            id="q"
                            type="search"
                            value={form.q}
                            onChange={(event) =>
                                setForm({ ...form, q: event.target.value })
                            }
                            placeholder="Rechercher par titre…"
                            className={cn(controlClass, 'h-9 pl-9')}
                        />
                    </div>
                    <label className="sr-only" htmlFor="status">
                        Statut
                    </label>
                    <select
                        id="status"
                        value={form.status}
                        onChange={(e) =>
                            apply({ ...form, status: e.target.value })
                        }
                        className={cn(controlClass, 'h-9 w-auto py-0')}
                    >
                        <option value="">Tous les statuts</option>
                        <option value="published">Publiées</option>
                        <option value="scheduled">Programmées</option>
                        <option value="draft">Brouillons</option>
                    </select>
                    <label className="sr-only" htmlFor="visibility">
                        Visibilité
                    </label>
                    <select
                        id="visibility"
                        value={form.visibility}
                        onChange={(e) =>
                            apply({ ...form, visibility: e.target.value })
                        }
                        className={cn(controlClass, 'h-9 w-auto py-0')}
                    >
                        <option value="">Toutes visibilités</option>
                        <option value="public">Publiques</option>
                        <option value="private">Privées</option>
                    </select>
                    <label className="sr-only" htmlFor="category">
                        Catégorie
                    </label>
                    <select
                        id="category"
                        value={form.category}
                        onChange={(e) =>
                            apply({ ...form, category: e.target.value })
                        }
                        className={cn(controlClass, 'h-9 w-auto py-0')}
                    >
                        <option value="">Toutes catégories</option>
                        <option value="none">Sans catégorie</option>
                        {categories.map((category) => (
                            <option
                                key={category.id}
                                value={String(category.id)}
                            >
                                {'— '.repeat(category.depth)}
                                {category.name}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" variant="secondary" className="h-9">
                        Filtrer
                    </Button>
                    {active && (
                        <Button
                            type="button"
                            variant="ghost"
                            className="h-9"
                            onClick={() =>
                                apply({
                                    q: '',
                                    status: '',
                                    visibility: '',
                                    category: '',
                                })
                            }
                        >
                            Effacer
                        </Button>
                    )}
                </form>

                {docs.data.length === 0 ? (
                    <p className="m-0 rounded-xl border border-dashed border-border p-8 text-center text-sm text-muted-foreground">
                        {active
                            ? 'Aucune documentation ne correspond à ces filtres.'
                            : 'Aucune documentation pour le moment.'}
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-xl border border-border bg-card">
                        <table className="w-full min-w-[640px] border-collapse text-sm">
                            <thead>
                                <tr className="border-b border-separator text-left text-xs text-muted-foreground">
                                    <th className="px-4 py-2.5 font-medium">
                                        Titre
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Catégorie
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Statut
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Modifiée
                                    </th>
                                    <th className="px-4 py-2.5">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {docs.data.map((doc) => (
                                    <tr
                                        key={doc.id}
                                        className="border-b border-separator last:border-b-0 hover:bg-surface-2/50"
                                    >
                                        <td className="px-4 py-3">
                                            <Link
                                                href={doc.edit_url}
                                                className="font-medium hover:text-primary"
                                            >
                                                {doc.title}
                                            </Link>
                                            {doc.visibility.value ===
                                                'private' && (
                                                <Lock
                                                    className="ml-2 inline size-3.5 text-muted-foreground"
                                                    aria-label="Privée"
                                                />
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {doc.category ?? 'Général'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusLabel
                                                tone={
                                                    publicationTone[
                                                        doc.state.value
                                                    ]
                                                }
                                            >
                                                {doc.state.label}
                                            </StatusLabel>
                                        </td>
                                        <td className="px-4 py-3 font-mono text-xs whitespace-nowrap text-muted-foreground">
                                            {doc.updated_at
                                                ? `il y a ${formatSince(doc.updated_at)}`
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {doc.public_url && (
                                                <a
                                                    href={doc.public_url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="inline-flex text-muted-foreground hover:text-foreground"
                                                    aria-label={`Voir « ${doc.title} » sur le site (nouvel onglet)`}
                                                >
                                                    <ExternalLink
                                                        className="size-4"
                                                        aria-hidden
                                                    />
                                                </a>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <Pagination page={docs} />
            </div>
        </>
    );
}

AdminDocsIndex.layout = {
    breadcrumbs: [
        { title: 'Tableau de bord', href: '/espace' },
        { title: 'Documentations', href: '/admin/docs' },
    ],
};
