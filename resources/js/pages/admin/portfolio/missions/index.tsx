import { Head, Link, router } from '@inertiajs/react';
import {
    ExternalLink,
    FilePlus2,
    FolderTree,
    Search,
    Star,
} from 'lucide-react';
import { useState } from 'react';
import { controlClass } from '@/components/admin/field';
import PageHeader from '@/components/admin/page-header';
import PortfolioAdminNav, {
    portfolioBreadcrumbs,
} from '@/components/admin/portfolio-admin-nav';
import { StatusLabel } from '@/components/portal/status';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { Labelled } from '@/types';

type Row = {
    id: number;
    title: string;
    context: string;
    attached_to: string | null;
    is_published: boolean;
    is_featured: boolean;
    position: number;
    public_url: string | null;
    edit_url: string;
};

type Filters = { q: string; status: string; context: string };

type Props = {
    missions: Row[];
    filters: Filters;
    contexts: Labelled[];
};

export default function AdminMissionsIndex({
    missions,
    filters,
    contexts,
}: Props) {
    const [form, setForm] = useState<Filters>(filters);
    const active = Object.values(filters).some((value) => value !== '');
    const select = cn(controlClass, 'h-9 w-auto py-0');

    const apply = (next: Filters) => {
        setForm(next);
        router.get(
            '/admin/portfolio/missions',
            Object.fromEntries(
                Object.entries(next).filter(([, value]) => value !== ''),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Missions" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Portfolio"
                    description="Missions présentées sur le portfolio, dans l’ordre des positions."
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link href="/admin/categories/mission">
                                    <FolderTree aria-hidden />
                                    Catégories
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link href="/admin/portfolio/missions/nouvelle">
                                    <FilePlus2 aria-hidden />
                                    Nouvelle mission
                                </Link>
                            </Button>
                        </>
                    }
                />
                <PortfolioAdminNav />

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
                            onChange={(e) =>
                                setForm({ ...form, q: e.target.value })
                            }
                            placeholder="Rechercher par titre…"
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
                        <option value="published">Publiées</option>
                        <option value="draft">Brouillons</option>
                    </select>
                    <label className="sr-only" htmlFor="context">
                        Cadre
                    </label>
                    <select
                        id="context"
                        value={form.context}
                        onChange={(e) =>
                            apply({ ...form, context: e.target.value })
                        }
                        className={select}
                    >
                        <option value="">Tous les cadres</option>
                        {contexts.map((c) => (
                            <option key={c.value} value={c.value}>
                                {c.label}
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
                                apply({ q: '', status: '', context: '' })
                            }
                        >
                            Effacer
                        </Button>
                    )}
                </form>

                {missions.length === 0 ? (
                    <p className="m-0 rounded-xl border border-dashed border-border p-8 text-center text-sm text-muted-foreground">
                        {active
                            ? 'Aucune mission ne correspond à ces filtres.'
                            : 'Aucune mission pour le moment.'}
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
                                        Cadre
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Publication
                                    </th>
                                    <th className="px-4 py-2.5">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {missions.map((mission) => (
                                    <tr
                                        key={mission.id}
                                        className="border-b border-separator last:border-b-0 hover:bg-surface-2/50"
                                    >
                                        <td className="px-4 py-3">
                                            <Link
                                                href={mission.edit_url}
                                                className="font-medium hover:text-primary"
                                            >
                                                {mission.title}
                                            </Link>
                                            {mission.is_featured && (
                                                <Star
                                                    className="ml-2 inline size-3.5 text-muted-foreground"
                                                    aria-label="Mise en avant"
                                                />
                                            )}
                                            <span className="block font-mono text-xs text-muted-foreground">
                                                position {mission.position}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {mission.context}
                                            {mission.attached_to && (
                                                <span className="block text-xs">
                                                    {mission.attached_to}
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusLabel
                                                tone={
                                                    mission.is_published
                                                        ? 'ok'
                                                        : 'muted'
                                                }
                                            >
                                                {mission.is_published
                                                    ? 'Publiée'
                                                    : 'Brouillon'}
                                            </StatusLabel>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {mission.public_url && (
                                                <a
                                                    href={mission.public_url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="inline-flex text-muted-foreground hover:text-foreground"
                                                    aria-label={`Voir « ${mission.title} » sur le site (nouvel onglet)`}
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
            </div>
        </>
    );
}

AdminMissionsIndex.layout = {
    breadcrumbs: portfolioBreadcrumbs('Missions', '/admin/portfolio/missions'),
};
