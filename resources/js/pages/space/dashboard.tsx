import { Head, Link, usePage } from '@inertiajs/react';
import { BookLock, FilePlus2, Globe } from 'lucide-react';
import PageHeader from '@/components/admin/page-header';
import { liveTone, serviceTone, StatusLabel } from '@/components/portal/status';
import { Button } from '@/components/ui/button';
import { formatSince } from '@/lib/format';
import { dashboard } from '@/routes';
import type { LiveState, ServiceStatus } from '@/types';

type Props = {
    stats: {
        docs_published: number;
        docs_private: number;
        docs_drafts: number;
        projects: number;
        services: number;
        services_issues: number;
        bot: LiveState;
    };
    issues: {
        name: string;
        status: { value: ServiceStatus; label: string };
        href: string;
    }[];
    drafts: { title: string; updated_at: string | null; href: string }[];
    recent: {
        title: string;
        updated_at: string | null;
        is_private: boolean;
        is_draft: boolean;
        href: string;
    }[];
};

const card = 'rounded-xl border border-border bg-card';
const botLabel: Record<LiveState, string> = {
    online: 'En ligne',
    offline: 'Hors ligne',
    unknown: 'Pas encore relié',
};

function Stat({
    value,
    label,
    href,
}: {
    value: React.ReactNode;
    label: string;
    href?: string;
}) {
    const body = (
        <>
            <div className="font-display text-3xl">{value}</div>
            <div className="text-xs text-muted-foreground">{label}</div>
        </>
    );

    return href ? (
        <Link
            href={href}
            className={`${card} p-4 transition-colors hover:border-muted-foreground/40`}
        >
            {body}
        </Link>
    ) : (
        <div className={`${card} p-4`}>{body}</div>
    );
}

export default function SpaceDashboard({
    stats,
    issues,
    drafts,
    recent,
}: Props) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Tableau de bord" />
            <div className="flex flex-col gap-8 p-4 md:p-6">
                <PageHeader
                    title={`Bonjour ${auth.user?.name ?? ''}`.trim()}
                    description="Vue d'ensemble du portail."
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link href="/">
                                    <Globe aria-hidden />
                                    Voir le site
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

                <section
                    aria-label="Chiffres"
                    className="grid grid-cols-[repeat(auto-fill,minmax(170px,1fr))] gap-3"
                >
                    <Stat
                        value={stats.docs_published}
                        label="docs publiées"
                        href="/admin/docs?status=published"
                    />
                    <Stat
                        value={stats.docs_drafts}
                        label="brouillons"
                        href="/admin/docs?status=draft"
                    />
                    <Stat
                        value={stats.docs_private}
                        label="docs privées"
                        href="/espace/docs"
                    />
                    <Stat value={stats.projects} label="projets publiés" />
                    <Stat
                        value={
                            stats.services_issues > 0
                                ? `${stats.services_issues}/${stats.services}`
                                : stats.services
                        }
                        label={
                            stats.services_issues > 0
                                ? 'services en difficulté'
                                : 'services publics'
                        }
                    />
                    <div
                        className={`${card} flex flex-col justify-between gap-2 p-4`}
                    >
                        <StatusLabel
                            tone={liveTone[stats.bot]}
                            className="text-sm"
                        >
                            {botLabel[stats.bot]}
                        </StatusLabel>
                        <div className="text-xs text-muted-foreground">
                            bot Discord
                        </div>
                    </div>
                </section>

                {issues.length > 0 && (
                    <section
                        aria-labelledby="alertes"
                        className={`${card} flex flex-col gap-3 p-5`}
                    >
                        <h2 id="alertes" className="m-0 text-lg">
                            Services à surveiller
                        </h2>
                        <ul className="m-0 flex list-none flex-col gap-2 p-0">
                            {issues.map((issue) => (
                                <li
                                    key={issue.href}
                                    className="flex items-center gap-3"
                                >
                                    <Link
                                        href={issue.href}
                                        className="flex-1 font-medium hover:text-primary"
                                    >
                                        {issue.name}
                                    </Link>
                                    <StatusLabel
                                        tone={serviceTone[issue.status.value]}
                                    >
                                        {issue.status.label}
                                    </StatusLabel>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                <div className="grid gap-4 lg:grid-cols-2">
                    <section
                        aria-labelledby="brouillons"
                        className={`${card} flex flex-col gap-3 p-5`}
                    >
                        <h2 id="brouillons" className="m-0 text-lg">
                            Brouillons
                        </h2>
                        {drafts.length > 0 ? (
                            <ul className="m-0 flex list-none flex-col gap-2 p-0 text-sm">
                                {drafts.map((draft) => (
                                    <li
                                        key={draft.href}
                                        className="flex items-baseline gap-3"
                                    >
                                        <Link
                                            href={draft.href}
                                            className="flex-1 hover:text-primary"
                                        >
                                            {draft.title}
                                        </Link>
                                        {draft.updated_at && (
                                            <span className="font-mono text-xs text-muted-foreground">
                                                il y a{' '}
                                                {formatSince(draft.updated_at)}
                                            </span>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <p className="m-0 text-sm text-muted-foreground">
                                Aucun brouillon en cours.
                            </p>
                        )}
                    </section>

                    <section
                        aria-labelledby="recents"
                        className={`${card} flex flex-col gap-3 p-5`}
                    >
                        <h2 id="recents" className="m-0 text-lg">
                            Modifiées récemment
                        </h2>
                        {recent.length > 0 ? (
                            <ul className="m-0 flex list-none flex-col gap-2 p-0 text-sm">
                                {recent.map((doc) => (
                                    <li
                                        key={doc.href}
                                        className="flex items-baseline gap-2"
                                    >
                                        <Link
                                            href={doc.href}
                                            className="flex-1 hover:text-primary"
                                        >
                                            {doc.title}
                                        </Link>
                                        {doc.is_draft && (
                                            <span className="font-mono text-xs text-muted-foreground">
                                                brouillon
                                            </span>
                                        )}
                                        {doc.is_private && (
                                            <BookLock
                                                className="size-3.5 text-muted-foreground"
                                                aria-label="privée"
                                            />
                                        )}
                                        {doc.updated_at && (
                                            <span className="font-mono text-xs text-muted-foreground">
                                                il y a{' '}
                                                {formatSince(doc.updated_at)}
                                            </span>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <p className="m-0 text-sm text-muted-foreground">
                                Aucune documentation pour le moment.
                            </p>
                        )}
                    </section>
                </div>
            </div>
        </>
    );
}

SpaceDashboard.layout = {
    breadcrumbs: [{ title: 'Tableau de bord', href: dashboard() }],
};
