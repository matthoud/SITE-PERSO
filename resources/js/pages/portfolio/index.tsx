import { Link } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { useMemo, useState } from 'react';
import Prose from '@/components/portal/prose';
import MissionCard from '@/components/portfolio/mission-card';
import PortfolioNav from '@/components/portfolio/portfolio-nav';
import { formatBytes } from '@/lib/format';
import { cn } from '@/lib/utils';
import type {
    ExperienceSummary,
    Labelled,
    MissionSummary,
    PortfolioPageLink,
} from '@/types';

type Props = {
    profile: {
        full_name: string;
        headline: string | null;
        presentation_html: string | null;
    } | null;
    educations: {
        id: number;
        title: string;
        speciality: string | null;
        place: string | null;
        period: string | null;
    }[];
    experiences: ExperienceSummary[];
    skills: {
        id: number;
        name: string;
        skills: { id: number; name: string; level: number | null }[];
    }[];
    technologies: { name: string; count: number }[];
    competencies: {
        id: number;
        label: string;
        missions: { title: string; href: string }[];
    }[];
    missions: MissionSummary[];
    contexts: Labelled[];
    pages: PortfolioPageLink[];
    documents: {
        id: number;
        title: string;
        description: string | null;
        extension: string;
        size: number | null;
        url: string | null;
    }[];
};

const card = 'rounded-xl border border-border bg-card';

function initials(name: string): string {
    return name
        .split(/\s+/)
        .filter((word) => /^[A-ZÀ-Ý]/.test(word))
        .slice(0, 2)
        .map((word) => word[0])
        .join('');
}

function Level({ value }: { value: number }) {
    return (
        <span
            className="ml-auto flex gap-0.5"
            role="img"
            aria-label={`Niveau ${value} sur 5`}
        >
            {[1, 2, 3, 4, 5].map((step) => (
                <span
                    key={step}
                    className={cn(
                        'size-1.5 rounded-full',
                        step <= value ? 'bg-primary' : 'bg-border',
                    )}
                />
            ))}
        </span>
    );
}

export default function PortfolioIndex({
    profile,
    educations,
    experiences,
    skills,
    technologies,
    competencies,
    missions,
    contexts,
    pages,
    documents,
}: Props) {
    const [filter, setFilter] = useState<string>('all');
    // Les missions arrivent dans l'ordre chronologique ; la liste montre les plus récentes d'abord, comme la maquette.
    const visible = useMemo(() => {
        const list =
            filter === 'all'
                ? missions
                : missions.filter((m) => m.context.value === filter);

        return [...list].reverse();
    }, [filter, missions]);
    const filters = [
        { value: 'all', label: 'Tout', count: missions.length },
        ...contexts.map((c) => ({
            ...c,
            count: missions.filter((m) => m.context.value === c.value).length,
        })),
    ];

    return (
        <div className="flex flex-col gap-14">
            <PortfolioNav pages={pages} />

            <section
                id="presentation"
                className="flex scroll-mt-24 flex-col gap-4"
            >
                <div className="font-mono text-[13px] text-primary">
                    /portfolio
                </div>
                <h1 className="m-0 text-4xl sm:text-5xl">
                    {profile?.full_name ?? 'Portfolio'}
                </h1>
                {profile?.headline && (
                    <div className="text-lg text-foreground-soft">
                        {profile.headline}
                    </div>
                )}
                {profile?.presentation_html && (
                    <Prose
                        html={profile.presentation_html}
                        className="text-base"
                    />
                )}
                {documents.length > 0 && (
                    <ul
                        aria-label="Documents à télécharger"
                        className="m-0 flex list-none flex-wrap gap-2 p-0"
                    >
                        {documents.map((d) =>
                            d.url ? (
                                <li key={d.id}>
                                    <a
                                        href={d.url}
                                        title={d.description ?? undefined}
                                        className="inline-flex items-center gap-2 rounded-md border border-border bg-card px-3 py-2 text-sm hover:bg-surface-2"
                                    >
                                        <Download
                                            className="size-4"
                                            aria-hidden
                                        />
                                        {d.title}
                                        <span className="font-mono text-xs text-muted-foreground">
                                            {d.extension}
                                            {d.size !== null &&
                                                ` · ${formatBytes(d.size)}`}
                                        </span>
                                    </a>
                                </li>
                            ) : null,
                        )}
                    </ul>
                )}
            </section>

            <section className="flex flex-wrap gap-8">
                {educations.length > 0 && (
                    <div
                        id="parcours"
                        className="flex min-w-0 flex-[1_1_380px] scroll-mt-24 flex-col gap-4"
                    >
                        <h2 className="m-0 text-2xl">Parcours</h2>
                        <ol className="m-0 flex list-none flex-col gap-5 border-l border-border py-1 pr-0 pl-5">
                            {educations.map((education) => (
                                <li key={education.id} className="relative">
                                    <span
                                        aria-hidden
                                        className="absolute top-2 -left-[25px] size-2 rounded-full bg-primary ring-[3px] ring-background"
                                    />
                                    {education.period && (
                                        <div className="font-mono text-xs text-muted-foreground">
                                            {education.period}
                                        </div>
                                    )}
                                    <div className="font-medium">
                                        {education.title}
                                    </div>
                                    {education.speciality && (
                                        <div className="text-sm text-foreground-soft">
                                            {education.speciality}
                                        </div>
                                    )}
                                    {education.place && (
                                        <div className="text-sm text-muted-foreground">
                                            {education.place}
                                        </div>
                                    )}
                                </li>
                            ))}
                        </ol>
                    </div>
                )}

                {experiences.length > 0 && (
                    <div
                        id="experiences"
                        className="flex min-w-0 flex-[1_1_480px] scroll-mt-24 flex-col gap-4"
                    >
                        <h2 className="m-0 text-2xl">Expériences</h2>
                        {experiences.map((experience) => (
                            <Link
                                key={experience.id}
                                href={experience.href}
                                className={cn(
                                    card,
                                    'flex gap-4 p-5 text-foreground transition-colors hover:border-muted-foreground/40',
                                )}
                            >
                                <div
                                    aria-hidden
                                    className="grid size-11 shrink-0 place-items-center rounded-[10px] bg-surface-2 font-mono text-sm text-muted-foreground"
                                >
                                    {initials(experience.organization)}
                                </div>
                                <div className="flex min-w-0 flex-col gap-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="font-semibold">
                                            {experience.organization}
                                        </span>
                                        <span className="rounded-md border border-border px-2 py-0.5 font-mono text-xs text-muted-foreground">
                                            {experience.type.label}
                                        </span>
                                    </div>
                                    <div className="text-sm text-muted-foreground">
                                        {[
                                            experience.department,
                                            experience.period,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </div>
                                    {experience.summary && (
                                        <div className="text-sm text-foreground-soft">
                                            {experience.summary}
                                        </div>
                                    )}
                                    {experience.missions_count ? (
                                        <div className="text-sm text-primary">
                                            {experience.missions_count} mission
                                            {experience.missions_count > 1
                                                ? 's'
                                                : ''}{' '}
                                            →
                                        </div>
                                    ) : null}
                                </div>
                            </Link>
                        ))}
                    </div>
                )}
            </section>

            <section
                id="competences"
                className="flex scroll-mt-24 flex-col gap-6"
            >
                <h2 className="m-0 text-2xl">Compétences</h2>

                {skills.length > 0 && (
                    <div className="grid grid-cols-[repeat(auto-fill,minmax(260px,1fr))] gap-3">
                        {skills.map((category) => (
                            <div
                                key={category.id}
                                className={cn(card, 'flex flex-col gap-2 p-4')}
                            >
                                <h3 className="m-0 text-base">
                                    {category.name}
                                </h3>
                                <ul className="m-0 flex list-none flex-col gap-1.5 p-0 text-sm">
                                    {category.skills.map((skill) => (
                                        <li
                                            key={skill.id}
                                            className="flex items-center gap-3"
                                        >
                                            {skill.name}
                                            {skill.level !== null && (
                                                <Level value={skill.level} />
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>
                )}

                {competencies.length > 0 && (
                    <div className="flex flex-col gap-3">
                        <h3 className="m-0 text-lg">
                            Compétences du BTS SIO travaillées
                        </h3>
                        <div className="grid grid-cols-[repeat(auto-fill,minmax(320px,1fr))] gap-3">
                            {competencies.map((competency) => (
                                <details
                                    key={competency.id}
                                    className={cn(card, 'group p-4')}
                                >
                                    <summary className="flex cursor-pointer list-none items-start justify-between gap-3">
                                        <span className="font-medium">
                                            {competency.label}
                                        </span>
                                        <span className="shrink-0 rounded-md bg-surface-2 px-2 py-0.5 font-mono text-xs text-muted-foreground">
                                            {competency.missions.length} mission
                                            {competency.missions.length > 1
                                                ? 's'
                                                : ''}
                                        </span>
                                    </summary>
                                    <ul className="mt-3 mb-0 flex list-none flex-col gap-1 border-t border-separator p-0 pt-3 text-sm">
                                        {competency.missions.map((mission) => (
                                            <li key={mission.href}>
                                                <Link
                                                    href={mission.href}
                                                    className="text-foreground-soft hover:text-primary"
                                                >
                                                    {mission.title}
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                </details>
                            ))}
                        </div>
                    </div>
                )}

                {technologies.length > 0 && (
                    <div className="flex flex-col gap-3">
                        <h3 className="m-0 text-lg">
                            Technologies utilisées dans les missions
                        </h3>
                        <ul className="m-0 flex list-none flex-wrap gap-2 p-0">
                            {technologies.map((technology) => (
                                <li
                                    key={technology.name}
                                    className="rounded-md border border-border px-2.5 py-1 font-mono text-xs text-foreground-soft"
                                    title={`${technology.count} mission${technology.count > 1 ? 's' : ''}`}
                                >
                                    {technology.name}
                                    {technology.count > 1 && (
                                        <span className="ml-1.5 text-muted-foreground">
                                            ×{technology.count}
                                        </span>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </section>

            {missions.length > 0 && (
                <section
                    id="missions"
                    className="flex scroll-mt-24 flex-col gap-5"
                >
                    <div className="flex flex-wrap items-baseline justify-between gap-4">
                        <h2 className="m-0 text-2xl">
                            Missions et réalisations
                        </h2>
                        <div
                            role="group"
                            aria-label="Filtrer les missions"
                            className="flex flex-wrap gap-2"
                        >
                            {filters.map((item) => (
                                <button
                                    key={item.value}
                                    type="button"
                                    aria-pressed={filter === item.value}
                                    onClick={() => setFilter(item.value)}
                                    className={cn(
                                        'inline-flex min-h-9 items-center gap-2 rounded-lg border px-3 text-sm transition-colors',
                                        filter === item.value
                                            ? 'border-primary bg-primary/10 text-foreground'
                                            : 'border-border text-muted-foreground hover:text-foreground',
                                    )}
                                >
                                    {item.label}
                                    <span className="font-mono text-xs text-muted-foreground">
                                        {item.count}
                                    </span>
                                </button>
                            ))}
                        </div>
                    </div>
                    <div className="grid grid-cols-[repeat(auto-fill,minmax(260px,1fr))] gap-3">
                        {visible.map((mission) => (
                            <MissionCard key={mission.id} mission={mission} />
                        ))}
                    </div>
                </section>
            )}
        </div>
    );
}
