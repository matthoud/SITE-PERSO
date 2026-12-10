import { Head, Link, router } from '@inertiajs/react';
import { ExternalLink, EyeOff, FolderTree, Plus, Search } from 'lucide-react';
import { useState } from 'react';
import { controlClass } from '@/components/admin/field';
import PageHeader from '@/components/admin/page-header';
import { serviceTone, StatusLabel } from '@/components/portal/status';
import { Button } from '@/components/ui/button';
import { formatSince } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Labelled, ServiceStatus } from '@/types';

type Row = {
    id: number;
    name: string;
    category: string | null;
    status: Labelled<ServiceStatus>;
    monitoring: string;
    is_public: boolean;
    position: number;
    open_incidents: number;
    last_checked_at: string | null;
    public_url: string | null;
    edit_url: string;
};

type Filters = { q: string; visibility: string };

type Props = {
    services: Row[];
    filters: Filters;
};

export default function AdminServicesIndex({ services, filters }: Props) {
    const [form, setForm] = useState<Filters>(filters);
    const active = Object.values(filters).some((value) => value !== '');

    const apply = (next: Filters) => {
        setForm(next);
        router.get(
            '/admin/services',
            Object.fromEntries(
                Object.entries(next).filter(([, value]) => value !== ''),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Services" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Services"
                    description="Services présentés sur la page d’état, dans l’ordre des positions."
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link href="/admin/categories/service">
                                    <FolderTree aria-hidden />
                                    Catégories
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link href="/admin/services/nouveau">
                                    <Plus aria-hidden />
                                    Nouveau service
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
                        <option value="">Tous les services</option>
                        <option value="public">Affichés sur le site</option>
                        <option value="private">Masqués</option>
                    </select>
                    <Button type="submit" variant="secondary" className="h-9">
                        Filtrer
                    </Button>
                    {active && (
                        <Button
                            type="button"
                            variant="ghost"
                            className="h-9"
                            onClick={() => apply({ q: '', visibility: '' })}
                        >
                            Effacer
                        </Button>
                    )}
                </form>

                {services.length === 0 ? (
                    <p className="m-0 rounded-xl border border-dashed border-border p-8 text-center text-sm text-muted-foreground">
                        {active
                            ? 'Aucun service ne correspond à ces filtres.'
                            : 'Aucun service pour le moment.'}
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
                                        Statut affiché
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Surveillance
                                    </th>
                                    <th className="px-4 py-2.5">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {services.map((service) => (
                                    <tr
                                        key={service.id}
                                        className="border-b border-separator last:border-b-0 hover:bg-surface-2/50"
                                    >
                                        <td className="px-4 py-3">
                                            <Link
                                                href={service.edit_url}
                                                className="font-medium hover:text-primary"
                                            >
                                                {service.name}
                                            </Link>
                                            {!service.is_public && (
                                                <EyeOff
                                                    className="ml-2 inline size-3.5 text-muted-foreground"
                                                    aria-label="Masqué sur le site"
                                                />
                                            )}
                                            <span className="block font-mono text-xs text-muted-foreground">
                                                position {service.position}
                                                {service.open_incidents > 0 &&
                                                    ` · ${service.open_incidents} incident${service.open_incidents > 1 ? 's' : ''} en cours`}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {service.category ?? '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusLabel
                                                tone={
                                                    serviceTone[
                                                        service.status.value
                                                    ]
                                                }
                                            >
                                                {service.status.label}
                                            </StatusLabel>
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {service.monitoring}
                                            <span className="block font-mono text-xs">
                                                {service.last_checked_at
                                                    ? `mesuré il y a ${formatSince(service.last_checked_at)}`
                                                    : 'aucune mesure'}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {service.public_url && (
                                                <a
                                                    href={service.public_url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="inline-flex text-muted-foreground hover:text-foreground"
                                                    aria-label={`Voir « ${service.name} » sur le site (nouvel onglet)`}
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

AdminServicesIndex.layout = {
    breadcrumbs: [
        { title: 'Tableau de bord', href: '/espace' },
        { title: 'Services', href: '/admin/services' },
    ],
};
