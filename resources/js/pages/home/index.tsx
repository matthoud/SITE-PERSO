import { Link } from '@inertiajs/react';
import { Bot } from 'lucide-react';
import ProjectCard from '@/components/projects/project-card';
import {
    liveTone,
    serviceTone,
    StatusDot,
    StatusLabel,
    toneText,
} from '@/components/portal/status';
import {
    formatDuration,
    formatNumber,
    formatShortDate,
    formatSince,
} from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Labelled, LiveState, ProjectState, ServiceStatus } from '@/types';

type IntroData = {
    heading: string;
    text: string;
    portfolio_href: string | null;
    links: { label: string; href: string; primary: boolean }[];
    ecosystem: {
        services_total: number;
        services_operational: number;
        uptime_30d: number | null;
        bot: LiveState;
        services_href: string | null;
    };
};

type ProjectItem = {
    id: number;
    name: string;
    summary: string | null;
    state: Labelled<ProjectState>;
    technologies: string[];
    updated_at: string | null;
    href: string | null;
};

type DocItem = {
    id: number;
    title: string;
    category: string | null;
    published_at: string | null;
    href: string | null;
};
type ServiceItem = {
    id: number;
    name: string;
    status: Labelled<ServiceStatus>;
    response_ms: number | null;
    href: string | null;
};
type ShortcutItem = {
    label: string;
    description: string;
    path: string;
    href: string;
    external: boolean;
};
type RepoItem = {
    id: number;
    name: string;
    description: string | null;
    language: string | null;
    stars: number;
    href: string;
    pushed_at: string | null;
};
type ActivityItem = {
    id: number;
    title: string;
    kind: string | null;
    occurred_at: string;
};

type BotData = {
    href: string | null;
    state: LiveState;
    online_since: string | null;
    version: string | null;
    guild_count: number | null;
    member_count: number | null;
    release: {
        version: string;
        title: string | null;
        released_at: string | null;
    } | null;
};

type Listing<T> = { items: T[]; href?: string | null };

type Block =
    | { id: number; type: 'intro'; title: string | null; data: IntroData }
    | {
          id: number;
          type: 'featured_projects' | 'latest_projects';
          title: string | null;
          data: Listing<ProjectItem>;
      }
    | {
          id: number;
          type: 'latest_documentations';
          title: string | null;
          data: Listing<DocItem>;
      }
    | { id: number; type: 'bot_news'; title: string | null; data: BotData }
    | {
          id: number;
          type: 'services_status';
          title: string | null;
          data: Listing<ServiceItem>;
      }
    | {
          id: number;
          type: 'shortcuts';
          title: string | null;
          data: Listing<ShortcutItem>;
      }
    | {
          id: number;
          type: 'github_repositories';
          title: string | null;
          data: Listing<RepoItem>;
      }
    | {
          id: number;
          type: 'activity_feed';
          title: string | null;
          data: Listing<ActivityItem>;
      };

const card = 'rounded-xl border border-border bg-card';
const linkClass = 'text-sm text-primary hover:text-primary-hover';

const activityKinds: Record<string, string> = {
    project: 'Projet',
    documentation: 'Documentation',
    service: 'Service',
    bot_release: 'Bot Discord',
    bot_feature: 'Bot Discord',
    news: 'Actualité',
};

function SectionHeading({
    title,
    href,
    linkLabel,
    level = 'h2',
}: {
    title: string;
    href?: string | null;
    linkLabel?: string;
    level?: 'h2';
}) {
    const Heading = level;

    return (
        <div className="flex items-baseline justify-between gap-3">
            <Heading className="m-0 text-[22px] sm:text-2xl">{title}</Heading>
            {href && linkLabel && (
                <Link href={href} className={linkClass}>
                    {linkLabel} →
                </Link>
            )}
        </div>
    );
}

function MaybeLink({
    href,
    className,
    children,
}: {
    href: string | null;
    className: string;
    children: React.ReactNode;
}) {
    return href ? (
        <Link
            href={href}
            className={cn(
                className,
                'transition-colors hover:border-muted-foreground/40',
            )}
        >
            {children}
        </Link>
    ) : (
        <div className={className}>{children}</div>
    );
}

function toWatch(count: number): string {
    return count === 1
        ? '1 service à surveiller'
        : `${count} services à surveiller`;
}

function Intro({
    data,
    servicesFirst,
}: {
    data: IntroData;
    servicesFirst?: boolean;
}) {
    const eco = data.ecosystem;
    const allOk =
        eco.services_total > 0 &&
        eco.services_operational === eco.services_total;
    const botLabel = {
        online: 'En ligne',
        offline: 'Hors ligne',
        unknown: 'Non relié',
    }[eco.bot];

    return (
        <section
            className={cn(
                'flex flex-wrap items-stretch gap-8',
                servicesFirst && 'mt-0',
            )}
        >
            <div className="flex min-w-0 flex-[999_1_560px] flex-col justify-center gap-5">
                <div className="font-mono text-[13px] text-primary">
                    $ cd ~/ecosysteme
                </div>
                <h1 className="m-0 text-4xl leading-[1.08] sm:text-[52px]">
                    {data.heading}
                </h1>
                <p className="m-0 max-w-[600px] text-lg text-muted-foreground">
                    {data.text}
                    {data.portfolio_href && (
                        <>
                            {' '}
                            Le parcours et les compétences sont dans le{' '}
                            <Link
                                href={data.portfolio_href}
                                className="text-primary hover:text-primary-hover"
                            >
                                portfolio
                            </Link>
                            .
                        </>
                    )}
                </p>
                {data.links.length > 0 && (
                    <div className="flex flex-wrap gap-3">
                        {data.links.map((link) => (
                            <Link
                                key={link.href}
                                href={link.href}
                                className={cn(
                                    'inline-flex min-h-11 items-center rounded-[10px] px-[18px] text-[15px] font-medium',
                                    link.primary
                                        ? 'bg-primary text-primary-foreground hover:bg-primary-hover'
                                        : 'border border-border hover:bg-surface-2',
                                )}
                            >
                                {link.label}
                            </Link>
                        ))}
                    </div>
                )}
            </div>

            <aside
                className={cn(
                    card,
                    'flex flex-[1_1_340px] flex-col gap-4 p-[22px]',
                )}
                aria-labelledby="etat-ecosysteme"
            >
                <h2 id="etat-ecosysteme" className="m-0 text-base">
                    État de l'écosystème
                </h2>
                {eco.services_total > 0 ? (
                    <div
                        className={cn(
                            'flex items-center gap-3 rounded-[10px] border p-3.5',
                            allOk
                                ? 'border-status-ok/30 bg-status-ok-bg'
                                : 'border-status-warn/30 bg-status-warn-bg',
                        )}
                    >
                        <StatusDot
                            tone={allOk ? 'ok' : 'warn'}
                            className="ring-4 ring-current/15"
                        />
                        <div className="font-medium">
                            {allOk
                                ? 'Tous les services sont opérationnels'
                                : toWatch(
                                      eco.services_total -
                                          eco.services_operational,
                                  )}
                        </div>
                    </div>
                ) : (
                    <p className="m-0 text-sm text-muted-foreground">
                        Aucun service publié pour le moment.
                    </p>
                )}
                <dl className="m-0 grid grid-cols-3 gap-2.5 text-center">
                    <div className="rounded-[10px] bg-surface-2 p-2.5">
                        <dd className="m-0 font-display text-[22px]">
                            {eco.services_operational}/{eco.services_total}
                        </dd>
                        <dt className="text-xs text-muted-foreground">
                            services
                        </dt>
                    </div>
                    <div className="rounded-[10px] bg-surface-2 p-2.5">
                        <dd
                            className={cn(
                                'm-0 flex min-h-[33px] items-center justify-center font-display text-base leading-tight',
                                toneText(liveTone[eco.bot]),
                            )}
                        >
                            {botLabel}
                        </dd>
                        <dt className="text-xs text-muted-foreground">
                            bot Discord
                        </dt>
                    </div>
                    <div className="rounded-[10px] bg-surface-2 p-2.5">
                        <dd className="m-0 font-display text-[22px]">
                            {eco.uptime_30d === null
                                ? '—'
                                : `${formatNumber(eco.uptime_30d)} %`}
                        </dd>
                        <dt className="text-xs text-muted-foreground">
                            sur 30 jours
                        </dt>
                    </div>
                </dl>
                {eco.services_href && (
                    <Link href={eco.services_href} className={linkClass}>
                        Voir l'état détaillé →
                    </Link>
                )}
            </aside>
        </section>
    );
}

function Projects({
    title,
    data,
}: {
    title: string;
    data: Listing<ProjectItem>;
}) {
    return (
        <section className="flex flex-col gap-[18px]">
            <SectionHeading
                title={title}
                href={data.href}
                linkLabel="Tous les projets"
            />
            <div className="grid grid-cols-[repeat(auto-fill,minmax(280px,1fr))] gap-4">
                {data.items.map((project) => (
                    <ProjectCard key={project.id} project={project} />
                ))}
            </div>
        </section>
    );
}

function Documentations({
    title,
    data,
}: {
    title: string;
    data: Listing<DocItem>;
}) {
    return (
        <div className="flex min-w-0 flex-[999_1_560px] flex-col gap-3.5">
            <SectionHeading
                title={title}
                href={data.href}
                linkLabel="Bibliothèque"
            />
            <ul className={cn(card, 'm-0 list-none overflow-hidden p-0')}>
                {data.items.map((doc) => (
                    <li
                        key={doc.id}
                        className="border-b border-separator last:border-b-0"
                    >
                        <MaybeLink
                            href={doc.href}
                            className="flex items-center gap-3.5 px-[18px] py-3.5 text-foreground"
                        >
                            {doc.category && (
                                <span className="min-w-[72px] rounded-md border border-primary/30 px-2 py-0.5 text-center font-mono text-xs text-primary">
                                    {doc.category}
                                </span>
                            )}
                            <span className="min-w-0 flex-1 font-medium">
                                {doc.title}
                            </span>
                            {doc.published_at && (
                                <span className="font-mono text-xs text-muted-foreground">
                                    {formatShortDate(doc.published_at)}
                                </span>
                            )}
                        </MaybeLink>
                    </li>
                ))}
            </ul>
        </div>
    );
}

function BotCard({ title, data }: { title: string; data: BotData }) {
    const stateLabel = {
        online: 'En ligne',
        offline: 'Hors ligne',
        unknown: 'Pas encore relié au portail',
    }[data.state];
    const stats = [
        data.guild_count !== null
            ? { value: data.guild_count, label: 'serveurs' }
            : null,
        data.member_count !== null
            ? { value: data.member_count, label: 'membres' }
            : null,
    ].filter((stat) => stat !== null);

    return (
        <MaybeLink
            href={data.href}
            className={cn(
                card,
                'flex flex-[1_1_320px] flex-col gap-3.5 p-5 text-foreground',
            )}
        >
            <div className="flex items-center gap-3">
                <div className="grid size-11 place-items-center rounded-xl bg-status-info-bg text-status-info">
                    <Bot className="size-[22px]" aria-hidden />
                </div>
                <div className="flex-1">
                    <h2 className="m-0 text-lg">{title}</h2>
                    <StatusLabel
                        tone={liveTone[data.state]}
                        className="text-[13px] font-normal"
                    >
                        {stateLabel}
                        {data.online_since &&
                            ` · depuis ${formatSince(data.online_since)}`}
                    </StatusLabel>
                </div>
                {data.version && (
                    <span className="rounded-md border border-border px-2 py-0.5 font-mono text-xs text-muted-foreground">
                        v{data.version}
                    </span>
                )}
            </div>
            {stats.length > 0 && (
                <dl className="m-0 grid grid-cols-2 gap-2.5">
                    {stats.map((stat) => (
                        <div
                            key={stat.label}
                            className="rounded-[10px] bg-surface-2 px-3 py-2.5"
                        >
                            <dd className="m-0 font-display text-xl">
                                {formatNumber(stat.value)}
                            </dd>
                            <dt className="text-xs text-muted-foreground">
                                {stat.label}
                            </dt>
                        </div>
                    ))}
                </dl>
            )}
            {data.release && (
                <div className="border-t border-separator pt-3 text-[13px] text-muted-foreground">
                    Dernière version :{' '}
                    {data.release.title ?? `v${data.release.version}`}
                    {data.release.released_at &&
                        ` (${formatShortDate(data.release.released_at)})`}
                </div>
            )}
        </MaybeLink>
    );
}

function Services({
    title,
    data,
}: {
    title: string;
    data: Listing<ServiceItem>;
}) {
    return (
        <div className="flex min-w-0 flex-[1_1_420px] flex-col gap-3.5">
            <SectionHeading
                title={title}
                href={data.href}
                linkLabel="Tous les services"
            />
            <ul className={cn(card, 'm-0 list-none py-1.5 pl-0')}>
                {data.items.map((service) => (
                    <li key={service.id}>
                        <MaybeLink
                            href={service.href}
                            className="flex items-center gap-3 px-[18px] py-3 text-foreground hover:bg-surface-2"
                        >
                            <StatusDot
                                tone={serviceTone[service.status.value]}
                            />
                            <span className="flex-1 font-medium">
                                {service.name}
                            </span>
                            <span
                                className={cn(
                                    'text-[13px]',
                                    toneText(serviceTone[service.status.value]),
                                )}
                            >
                                {service.status.label}
                            </span>
                            <span className="w-16 text-right font-mono text-xs text-muted-foreground">
                                {service.response_ms === null
                                    ? '—'
                                    : formatDuration(service.response_ms)}
                            </span>
                        </MaybeLink>
                    </li>
                ))}
            </ul>
        </div>
    );
}

function Activity({
    title,
    data,
}: {
    title: string;
    data: Listing<ActivityItem>;
}) {
    return (
        <div className="flex min-w-0 flex-[1_1_420px] flex-col gap-3.5">
            <SectionHeading title={title} />
            <ol className="m-0 flex list-none flex-col gap-4 border-l border-border py-0 pr-0 pl-[18px]">
                {data.items.map((event) => (
                    <li key={event.id} className="relative">
                        <span
                            aria-hidden
                            className="absolute top-[7px] -left-[23px] size-2 rounded-full bg-primary ring-[3px] ring-background"
                        />
                        <div className="font-mono text-xs text-muted-foreground">
                            {formatShortDate(event.occurred_at)}
                            {event.kind &&
                                activityKinds[event.kind] &&
                                ` · ${activityKinds[event.kind]}`}
                        </div>
                        <div className="font-medium">{event.title}</div>
                    </li>
                ))}
            </ol>
        </div>
    );
}

function Repositories({
    title,
    data,
}: {
    title: string;
    data: Listing<RepoItem>;
}) {
    return (
        <section className="flex flex-col gap-3.5">
            <SectionHeading title={title} />
            <div className="grid grid-cols-[repeat(auto-fill,minmax(260px,1fr))] gap-3">
                {data.items.map((repo) => (
                    <a
                        key={repo.id}
                        href={repo.href}
                        target="_blank"
                        rel="noopener"
                        className={cn(
                            card,
                            'flex flex-col gap-1.5 p-4 text-foreground hover:border-muted-foreground/40',
                        )}
                    >
                        <span className="font-mono text-sm">{repo.name} ↗</span>
                        {repo.description && (
                            <span className="text-[13px] text-muted-foreground">
                                {repo.description}
                            </span>
                        )}
                        <span className="mt-auto flex gap-3 font-mono text-xs text-muted-foreground">
                            {repo.language && <span>{repo.language}</span>}
                            <span>★ {repo.stars}</span>
                        </span>
                    </a>
                ))}
            </div>
        </section>
    );
}

function Shortcuts({
    title,
    data,
}: {
    title: string;
    data: Listing<ShortcutItem>;
}) {
    return (
        <section className="flex flex-col gap-3.5">
            <SectionHeading title={title} />
            <div className="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] gap-3">
                {data.items.map((item) => {
                    const content = (
                        <>
                            <span className="font-mono text-[13px] text-primary">
                                {item.path}
                            </span>
                            <span className="font-semibold">{item.label}</span>
                            <span className="text-[13px] text-muted-foreground">
                                {item.description}
                            </span>
                        </>
                    );
                    const className = cn(
                        card,
                        'flex flex-col gap-1 p-4 text-foreground transition-colors hover:border-muted-foreground/40',
                    );

                    return item.external ? (
                        <a
                            key={item.href}
                            href={item.href}
                            target="_blank"
                            rel="me noopener"
                            className={className}
                        >
                            {content}
                        </a>
                    ) : (
                        <Link
                            key={item.href}
                            href={item.href}
                            className={className}
                        >
                            {content}
                        </Link>
                    );
                })}
            </div>
        </section>
    );
}

const defaultTitles: Record<Block['type'], string> = {
    intro: '',
    featured_projects: 'Projets mis en avant',
    latest_projects: 'Derniers projets',
    latest_documentations: 'Dernières documentations',
    bot_news: 'Bot Discord',
    services_status: 'Services',
    shortcuts: 'Rubriques',
    github_repositories: 'Dépôts GitHub',
    activity_feed: "Fil d'actualité",
};

/** Deux blocs consécutifs de ces types partagent une ligne, comme sur la maquette. */
const pairable: Block['type'][] = [
    'latest_documentations',
    'bot_news',
    'services_status',
    'activity_feed',
];

function renderBlock(block: Block) {
    const title = block.title ?? defaultTitles[block.type];

    switch (block.type) {
        case 'intro':
            return <Intro data={block.data} />;
        case 'featured_projects':
        case 'latest_projects':
            return <Projects title={title} data={block.data} />;
        case 'latest_documentations':
            return <Documentations title={title} data={block.data} />;
        case 'bot_news':
            return <BotCard title={title} data={block.data} />;
        case 'services_status':
            return <Services title={title} data={block.data} />;
        case 'activity_feed':
            return <Activity title={title} data={block.data} />;
        case 'github_repositories':
            return <Repositories title={title} data={block.data} />;
        case 'shortcuts':
            return <Shortcuts title={title} data={block.data} />;
    }
}

export default function Home({ blocks }: { blocks: Block[] }) {
    const rows: Block[][] = [];

    for (const block of blocks) {
        const last = rows.at(-1);

        if (
            last &&
            last.length === 1 &&
            pairable.includes(last[0].type) &&
            pairable.includes(block.type)
        ) {
            last.push(block);
        } else {
            rows.push([block]);
        }
    }

    return (
        <div className="flex flex-col gap-14 pt-10">
            {blocks.length === 0 && (
                <p className="text-muted-foreground">
                    L'accueil est vide : ajoute des blocs depuis
                    l'administration.
                </p>
            )}
            {rows.map((row) =>
                row.length === 1 && !pairable.includes(row[0].type) ? (
                    <div key={row[0].id}>{renderBlock(row[0])}</div>
                ) : (
                    <section
                        key={row.map((b) => b.id).join('-')}
                        className="flex flex-wrap gap-6"
                    >
                        {row.map((block) => (
                            <div
                                key={block.id}
                                className="flex min-w-0 flex-[1_1_420px]"
                            >
                                {renderBlock(block)}
                            </div>
                        ))}
                    </section>
                ),
            )}
        </div>
    );
}
