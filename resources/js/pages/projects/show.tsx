import { Link } from '@inertiajs/react';
import { Archive, ExternalLink, Star } from 'lucide-react';
import Prose from '@/components/portal/prose';
import { projectTone, StatusLabel } from '@/components/portal/status';
import { formatMonthYear, formatNumber } from '@/lib/format';
import type { ProjectSummary } from '@/types';

type Props = {
    project: ProjectSummary & {
        started_at: string | null;
        description_html: string | null;
        objectives_html: string | null;
        repository_url: string | null;
        demo_url: string | null;
    };
    repository: {
        full_name: string;
        description: string | null;
        html_url: string;
        language: string | null;
        languages: { name: string; percent: number }[];
        stars: number;
        is_archived: boolean;
        pushed_at: string | null;
    } | null;
    updates: {
        id: number;
        version: string | null;
        title: string;
        body_html: string | null;
        published_at: string | null;
    }[];
    documentations: { title: string; href: string }[];
};

const card = 'rounded-xl border border-border bg-card';
const fullDate = new Intl.DateTimeFormat('fr-FR', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

function ExternalButton({
    href,
    children,
    primary,
}: {
    href: string;
    children: React.ReactNode;
    primary?: boolean;
}) {
    return (
        <a
            href={href}
            target="_blank"
            rel="noopener noreferrer"
            className={
                primary
                    ? 'inline-flex min-h-10 items-center gap-2 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90'
                    : 'inline-flex min-h-10 items-center gap-2 rounded-lg border border-border px-4 text-sm text-foreground hover:bg-surface-2'
            }
        >
            {children}
            <ExternalLink className="size-4" aria-hidden />
        </a>
    );
}

export default function ProjectShow({
    project,
    repository,
    updates,
    documentations,
}: Props) {
    const meta = [
        project.category?.label,
        project.started_at &&
            `commencé en ${formatMonthYear(project.started_at)}`,
        project.updated_at &&
            `mis à jour en ${formatMonthYear(project.updated_at)}`,
    ].filter(Boolean);

    return (
        <div className="flex flex-col gap-10 pt-8">
            <nav
                aria-label="Fil d'Ariane"
                className="text-sm text-muted-foreground"
            >
                <Link href="/projets" className="hover:text-foreground">
                    ← Tous les projets
                </Link>
            </nav>

            <header className="flex flex-col gap-4">
                <StatusLabel
                    tone={projectTone[project.state.value]}
                    className="text-sm"
                >
                    {project.state.label}
                </StatusLabel>
                <h1 className="m-0 text-4xl sm:text-5xl">{project.name}</h1>
                {project.summary && (
                    <p className="m-0 max-w-3xl text-lg text-foreground-soft">
                        {project.summary}
                    </p>
                )}
                {meta.length > 0 && (
                    <div className="font-mono text-xs text-muted-foreground">
                        {meta.join(' · ')}
                    </div>
                )}
                {project.technologies.length > 0 && (
                    <ul
                        aria-label="Technologies"
                        className="m-0 flex list-none flex-wrap gap-1.5 p-0"
                    >
                        {project.technologies.map((tech) => (
                            <li
                                key={tech}
                                className="rounded-md border border-border px-2 py-0.5 font-mono text-xs text-foreground-soft"
                            >
                                {tech}
                            </li>
                        ))}
                    </ul>
                )}
                {(project.demo_url || project.repository_url) && (
                    <div className="flex flex-wrap gap-3 pt-1">
                        {project.demo_url && (
                            <ExternalButton href={project.demo_url} primary>
                                Voir le projet
                            </ExternalButton>
                        )}
                        {project.repository_url && (
                            <ExternalButton href={project.repository_url}>
                                Code source
                            </ExternalButton>
                        )}
                    </div>
                )}
            </header>

            <div className="flex flex-col gap-10 lg:flex-row lg:items-start">
                <div className="flex min-w-0 flex-1 flex-col gap-10">
                    {project.description_html && (
                        <section
                            aria-labelledby="presentation"
                            className="flex flex-col gap-3"
                        >
                            <h2 id="presentation" className="m-0 text-2xl">
                                Présentation
                            </h2>
                            <Prose
                                html={project.description_html}
                                className="max-w-3xl"
                            />
                        </section>
                    )}
                    {project.objectives_html && (
                        <section
                            aria-labelledby="objectifs"
                            className="flex flex-col gap-3"
                        >
                            <h2 id="objectifs" className="m-0 text-2xl">
                                Objectifs
                            </h2>
                            <Prose
                                html={project.objectives_html}
                                className="max-w-3xl"
                            />
                        </section>
                    )}
                    {updates.length > 0 && (
                        <section
                            aria-labelledby="evolutions"
                            className="flex flex-col gap-4"
                        >
                            <h2 id="evolutions" className="m-0 text-2xl">
                                Évolutions
                            </h2>
                            <ol className="m-0 flex max-w-3xl list-none flex-col gap-6 border-l border-border py-1 pr-0 pl-5">
                                {updates.map((update) => (
                                    <li key={update.id} className="relative">
                                        <span
                                            aria-hidden
                                            className="absolute top-2 -left-[25px] size-2 rounded-full bg-primary ring-[3px] ring-background"
                                        />
                                        <div className="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                                            {update.version && (
                                                <span className="font-mono text-sm font-medium">
                                                    v{update.version}
                                                </span>
                                            )}
                                            {update.published_at && (
                                                <time
                                                    dateTime={
                                                        update.published_at
                                                    }
                                                    className="font-mono text-xs text-muted-foreground"
                                                >
                                                    {fullDate.format(
                                                        new Date(
                                                            update.published_at,
                                                        ),
                                                    )}
                                                </time>
                                            )}
                                        </div>
                                        <div className="mt-1 font-medium">
                                            {update.title}
                                        </div>
                                        {update.body_html && (
                                            <Prose
                                                html={update.body_html}
                                                className="mt-2 text-sm"
                                            />
                                        )}
                                    </li>
                                ))}
                            </ol>
                        </section>
                    )}
                    {!project.description_html &&
                        !project.objectives_html &&
                        updates.length === 0 && (
                            <p className="m-0 text-muted-foreground">
                                La fiche détaillée de ce projet n'est pas encore
                                rédigée.
                            </p>
                        )}
                </div>

                {(repository || documentations.length > 0) && (
                    <aside className="flex flex-col gap-4 lg:sticky lg:top-24 lg:w-80 lg:shrink-0">
                        {repository && (
                            <section
                                aria-labelledby="depot"
                                className={`${card} flex flex-col gap-3 p-5`}
                            >
                                <h2
                                    id="depot"
                                    className="m-0 font-sans text-sm font-medium text-muted-foreground"
                                >
                                    Dépôt GitHub
                                </h2>
                                <a
                                    href={repository.html_url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="font-mono text-sm break-all text-foreground hover:text-primary"
                                >
                                    {repository.full_name}
                                </a>
                                {repository.description && (
                                    <p className="m-0 text-sm text-foreground-soft">
                                        {repository.description}
                                    </p>
                                )}
                                <div className="flex flex-wrap gap-x-4 gap-y-1 font-mono text-xs text-muted-foreground">
                                    <span className="inline-flex items-center gap-1">
                                        <Star
                                            className="size-3.5"
                                            aria-hidden
                                        />
                                        {formatNumber(repository.stars)}
                                        <span className="sr-only">étoiles</span>
                                    </span>
                                    {repository.pushed_at && (
                                        <span>
                                            dernier envoi{' '}
                                            {formatMonthYear(
                                                repository.pushed_at,
                                            )}
                                        </span>
                                    )}
                                    {repository.is_archived && (
                                        <span className="inline-flex items-center gap-1">
                                            <Archive
                                                className="size-3.5"
                                                aria-hidden
                                            />
                                            archivé
                                        </span>
                                    )}
                                </div>
                                {repository.languages.length > 0 && (
                                    <div className="flex flex-col gap-2">
                                        <div
                                            className="flex h-1.5 overflow-hidden rounded-full bg-surface-2"
                                            aria-hidden
                                        >
                                            {repository.languages.map(
                                                (lang, i) => (
                                                    <span
                                                        key={lang.name}
                                                        style={{
                                                            width: `${lang.percent}%`,
                                                            opacity:
                                                                1 - i * 0.18,
                                                        }}
                                                        className="bg-primary"
                                                    />
                                                ),
                                            )}
                                        </div>
                                        <ul className="m-0 flex list-none flex-wrap gap-x-3 gap-y-1 p-0 text-xs text-muted-foreground">
                                            {repository.languages
                                                .slice(0, 5)
                                                .map((lang) => (
                                                    <li key={lang.name}>
                                                        {lang.name}{' '}
                                                        <span className="font-mono">
                                                            {lang.percent} %
                                                        </span>
                                                    </li>
                                                ))}
                                        </ul>
                                    </div>
                                )}
                            </section>
                        )}
                        {documentations.length > 0 && (
                            <section
                                aria-labelledby="docs-liees"
                                className={`${card} flex flex-col gap-2 p-5`}
                            >
                                <h2
                                    id="docs-liees"
                                    className="m-0 font-sans text-sm font-medium text-muted-foreground"
                                >
                                    Documentations liées
                                </h2>
                                <ul className="m-0 flex list-none flex-col gap-1.5 p-0 text-sm">
                                    {documentations.map((doc) => (
                                        <li key={doc.href}>
                                            <Link
                                                href={doc.href}
                                                className="text-foreground-soft hover:text-primary"
                                            >
                                                {doc.title}
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}
                    </aside>
                )}
            </div>
        </div>
    );
}
