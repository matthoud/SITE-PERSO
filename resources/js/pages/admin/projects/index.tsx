import { Head, Link, router } from '@inertiajs/react';
import {
    ExternalLink,
    FolderPlus,
    FolderTree,
    Search,
    Star,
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
    name: string;
    category: string | null;
    state: Labelled;
    publication: Labelled<'draft' | 'published' | 'scheduled'>;
    is_featured: boolean;
    position: number;
    updates_count: number;
    updated_at: string | null;
    public_url: string | null;
    edit_url: string;
};

type Filters = {
    q: string;
    status: string;
    state: string;
    category: string;
};

type Props = {
    projects: Paginated<Row>;
    filters: Filters;
    categories: { id: number; name: string; depth: number }[];
    states: Labelled[];
};

const empty: Filters = { q: '', status: '', state: '', category: '' };

export default function AdminProjectsIndex({
    projects,
    filters,
    categories,
    states,
}: Props) {
    const [form, setForm] = useState<Filters>(filters);
    const active = Object.values(filters).some((value) => value !== '');

    const apply = (next: Filters) => {
        setForm(next);
        router.get(
            '/admin/projets',
            Object.fromEntries(
                Object.entries(next).filter(([, value]) => value !== ''),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const select = cn(controlClass, 'h-9 w-auto py-0');

    return (
        <>
            <Head title="Projets" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Projets"
                    description="Fiches des projets, triées par mise en avant puis par position."
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link href="/admin/categories/project">
                                    <FolderTree aria-hidden />
                                    Catégories
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link href="/admin/projets/nouveau">
                                    <FolderPlus aria-hidden />
                                    Nouveau projet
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
                            Rechercher par nom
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
                            placeholder="Rechercher par nom…"
                            className={cn(controlClass, 'h-9 pl-9')}
                        />
                    </div>
                    <label className="sr-only" htmlFor="status">
                        Publication
                    </label>
                    <select
                        id="status"
                        value={form.status}
                        onChange={(e) =>
                            apply({ ...form, status: e.target.value })
                        }
                        className={select}
                    >
                        <option value="">Toutes publications</option>
                        <option value="published">Publiés</option>
                        <option value="scheduled">Programmés</option>
                        <option value="draft">Brouillons</option>
                    </select>
                    <label className="sr-only" htmlFor="state">
                        État
                    </label>
                    <select
                        id="state"
                        value={form.state}
                        onChange={(e) =>
                            apply({ ...form, state: e.target.value })
                        }
                        className={select}
                    >
                        <option value="">Tous les états</option>
                        {states.map((s) => (
                            <option key={s.value} value={s.value}>
                                {s.label}
                            </option>
                        ))}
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
                        className={select}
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
                            onClick={() => apply(empty)}
                        >
                            Effacer
                        </Button>
                    )}
                </form>

                {projects.data.length === 0 ? (
                    <p className="m-0 rounded-xl border border-dashed border-border p-8 text-center text-sm text-muted-foreground">
                        {active
                            ? 'Aucun projet ne correspond à ces filtres.'
                            : 'Aucun projet pour le moment.'}
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-xl border border-border bg-card">
                        <table className="w-full min-w-[720px] border-collapse text-sm">
                            <thead>
                                <tr className="border-b border-separator text-left text-xs text-muted-foreground">
                                    <th className="px-4 py-2.5 font-medium">
                                        Nom
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Catégorie
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        État
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Publication
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Modifié
                                    </th>
                                    <th className="px-4 py-2.5">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {projects.data.map((project) => (
                                    <tr
                                        key={project.id}
                                        className="border-b border-separator last:border-b-0 hover:bg-surface-2/50"
                                    >
                                        <td className="px-4 py-3">
                                            <Link
                                                href={project.edit_url}
                                                className="font-medium hover:text-primary"
                                            >
                                                {project.name}
                                            </Link>
                                            {project.is_featured && (
                                                <Star
                                                    className="ml-2 inline size-3.5 text-muted-foreground"
                                                    aria-label="Mis en avant"
                                                />
                                            )}
                                            <span className="block font-mono text-xs text-muted-foreground">
                                                position {project.position}
                                                {project.updates_count > 0 &&
                                                    ` · ${project.updates_count} évolution${project.updates_count > 1 ? 's' : ''}`}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {project.category ?? '—'}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {project.state.label}
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusLabel
                                                tone={
                                                    publicationTone[
                                                        project.publication
                                                            .value
                                                    ]
                                                }
                                            >
                                                {project.publication.label}
                                            </StatusLabel>
                                        </td>
                                        <td className="px-4 py-3 font-mono text-xs whitespace-nowrap text-muted-foreground">
                                            {project.updated_at
                                                ? `il y a ${formatSince(project.updated_at)}`
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {project.public_url && (
                                                <a
                                                    href={project.public_url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="inline-flex text-muted-foreground hover:text-foreground"
                                                    aria-label={`Voir « ${project.name} » sur le site (nouvel onglet)`}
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

                <Pagination page={projects} />
            </div>
        </>
    );
}

AdminProjectsIndex.layout = {
    breadcrumbs: [
        { title: 'Tableau de bord', href: '/espace' },
        { title: 'Projets', href: '/admin/projets' },
    ],
};
