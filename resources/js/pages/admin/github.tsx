import { Head, Link, router } from '@inertiajs/react';
import { Archive, ExternalLink, RefreshCw, Star } from 'lucide-react';
import { useState } from 'react';
import PageHeader from '@/components/admin/page-header';
import { StatusLabel } from '@/components/portal/status';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { formatDate, formatSince } from '@/lib/format';

type Repository = {
    id: number;
    full_name: string;
    description: string | null;
    html_url: string;
    language: string | null;
    stars: number;
    is_archived: boolean;
    pushed_at: string | null;
    projects: { name: string; href: string }[];
};

type Props = {
    username: string | null;
    has_token: boolean;
    sync_enabled: boolean;
    last_run: { ok: boolean; at: string; message: string } | null;
    repositories: Repository[];
};

export default function AdminGithub({
    username,
    has_token,
    sync_enabled,
    last_run,
    repositories,
}: Props) {
    const [syncing, setSyncing] = useState(false);

    return (
        <>
            <Head title="GitHub" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="GitHub"
                    description="Copie locale de tes dépôts publics, mise à jour toutes les heures. Les dépôts privés ne sont jamais lus ; un dépôt n’apparaît sur un projet que si tu le lies depuis la fiche du projet."
                    actions={
                        <Button
                            disabled={syncing || username === null}
                            onClick={() =>
                                router.post(
                                    '/admin/github/synchroniser',
                                    {},
                                    {
                                        preserveScroll: true,
                                        onStart: () => setSyncing(true),
                                        onFinish: () => setSyncing(false),
                                    },
                                )
                            }
                        >
                            {syncing ? <Spinner /> : <RefreshCw />}
                            Synchroniser maintenant
                        </Button>
                    }
                />

                <dl className="grid gap-4 rounded-xl border border-border bg-card p-4 text-sm sm:grid-cols-3">
                    <div className="flex flex-col gap-1">
                        <dt className="text-xs text-muted-foreground">
                            Compte
                        </dt>
                        <dd className="m-0 font-mono">
                            {username ?? (
                                <span className="font-sans text-muted-foreground">
                                    Aucun : renseigne le lien GitHub dans les{' '}
                                    <Link
                                        href="/admin/parametres"
                                        className="text-primary hover:underline"
                                    >
                                        paramètres
                                    </Link>{' '}
                                    ou PORTAL_GITHUB_USERNAME.
                                </span>
                            )}
                        </dd>
                    </div>
                    <div className="flex flex-col gap-1">
                        <dt className="text-xs text-muted-foreground">
                            Jeton (lecture seule)
                        </dt>
                        <dd
                            className={
                                has_token ? 'm-0' : 'm-0 text-muted-foreground'
                            }
                        >
                            {has_token
                                ? 'Présent dans le .env'
                                : 'Aucun : 60 requêtes par heure, suffisant pour quelques dizaines de dépôts'}
                        </dd>
                    </div>
                    <div className="flex flex-col gap-1">
                        <dt className="text-xs text-muted-foreground">
                            Dernière synchronisation
                        </dt>
                        <dd className="m-0">
                            {!sync_enabled && (
                                <span className="block text-muted-foreground">
                                    Tâche horaire désactivée
                                    (PORTAL_GITHUB_SYNC=false).
                                </span>
                            )}
                            {last_run === null ? (
                                <span className="text-muted-foreground">
                                    Jamais
                                </span>
                            ) : (
                                <>
                                    <StatusLabel
                                        tone={last_run.ok ? 'ok' : 'down'}
                                    >
                                        {last_run.ok ? 'Réussie' : 'Échec'}
                                    </StatusLabel>{' '}
                                    <span className="text-muted-foreground">
                                        il y a {formatSince(last_run.at)}
                                    </span>
                                    <span className="block text-xs text-muted-foreground">
                                        {last_run.message}
                                    </span>
                                </>
                            )}
                        </dd>
                    </div>
                </dl>

                {repositories.length === 0 ? (
                    <p className="m-0 rounded-xl border border-dashed border-border p-8 text-center text-sm text-muted-foreground">
                        Aucun dépôt en cache pour le moment.
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-xl border border-border bg-card">
                        <table className="w-full min-w-[720px] border-collapse text-sm">
                            <thead>
                                <tr className="border-b border-separator text-left text-xs text-muted-foreground">
                                    <th className="px-4 py-2.5 font-medium">
                                        Dépôt
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Langage
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Dernier push
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Projet lié
                                    </th>
                                    <th className="px-4 py-2.5">
                                        <span className="sr-only">Lien</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {repositories.map((repo) => (
                                    <tr
                                        key={repo.id}
                                        className="border-b border-separator last:border-b-0 hover:bg-surface-2/50"
                                    >
                                        <td className="px-4 py-3">
                                            <span className="font-medium">
                                                {repo.full_name}
                                            </span>
                                            {repo.is_archived && (
                                                <Archive
                                                    className="ml-2 inline size-3.5 text-muted-foreground"
                                                    aria-label="Archivé"
                                                />
                                            )}
                                            {repo.description && (
                                                <span className="block max-w-md truncate text-xs text-muted-foreground">
                                                    {repo.description}
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {repo.language ?? '—'}
                                            {repo.stars > 0 && (
                                                <span className="ml-2 inline-flex items-center gap-0.5 font-mono text-xs">
                                                    <Star
                                                        className="size-3"
                                                        aria-label="Étoiles"
                                                    />
                                                    {repo.stars}
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 font-mono text-xs text-muted-foreground">
                                            {repo.pushed_at
                                                ? formatDate(repo.pushed_at)
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            {repo.projects.length === 0 ? (
                                                <span className="text-muted-foreground">
                                                    —
                                                </span>
                                            ) : (
                                                repo.projects.map((p) => (
                                                    <Link
                                                        key={p.href}
                                                        href={p.href}
                                                        className="block hover:text-primary"
                                                    >
                                                        {p.name}
                                                    </Link>
                                                ))
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <a
                                                href={repo.html_url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="inline-flex text-muted-foreground hover:text-primary"
                                                aria-label={`Ouvrir ${repo.full_name} sur GitHub`}
                                            >
                                                <ExternalLink className="size-4" />
                                            </a>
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

AdminGithub.layout = {
    breadcrumbs: [
        { title: 'Tableau de bord', href: '/espace' },
        { title: 'GitHub', href: '/admin/github' },
    ],
};
