import { Link } from '@inertiajs/react';
import Prose from '@/components/portal/prose';
import PortfolioNav from '@/components/portfolio/portfolio-nav';
import type { MissionSummary, PortfolioPageLink } from '@/types';

type Mission = MissionSummary & {
    period_long: string | null;
    context_html: string | null;
    objectives_html: string | null;
    work_done_html: string | null;
    problem_html: string | null;
    solutions_html: string | null;
    results_html: string | null;
    review_html: string | null;
    competencies: string[];
    experience: { name: string; href: string } | null;
};

type Neighbour = { title: string; href: string } | null;

function Block({ title, html }: { title: string; html: string | null }) {
    if (!html) {
        return null;
    }

    return (
        <section className="flex flex-col gap-3">
            <h2 className="m-0 text-xl">{title}</h2>
            <Prose html={html} />
        </section>
    );
}

export default function MissionPage({
    mission,
    previous,
    next,
    pages,
}: {
    mission: Mission;
    previous: Neighbour;
    next: Neighbour;
    pages: PortfolioPageLink[];
}) {
    return (
        <div className="flex flex-col gap-10">
            <PortfolioNav pages={pages} />

            <header className="flex flex-col gap-4">
                <Link
                    href="/portfolio#missions"
                    className="text-sm text-primary hover:text-primary-hover"
                >
                    ← Toutes les missions
                </Link>
                <div className="font-mono text-[13px] text-muted-foreground">
                    {mission.group}
                </div>
                <h1 className="m-0 text-3xl sm:text-[42px] sm:leading-tight">
                    {mission.title}
                </h1>
                <dl className="m-0 flex flex-wrap gap-3">
                    {mission.period_long && (
                        <div className="rounded-[10px] bg-surface-2 px-3.5 py-2">
                            <dt className="text-xs text-muted-foreground">
                                Période
                            </dt>
                            <dd className="m-0 font-mono text-sm">
                                {mission.period_long}
                            </dd>
                        </div>
                    )}
                    <div className="rounded-[10px] bg-surface-2 px-3.5 py-2">
                        <dt className="text-xs text-muted-foreground">
                            Contexte
                        </dt>
                        <dd className="m-0 text-sm">{mission.context.label}</dd>
                    </div>
                    {mission.experience && (
                        <div className="rounded-[10px] bg-surface-2 px-3.5 py-2">
                            <dt className="text-xs text-muted-foreground">
                                Organisation
                            </dt>
                            <dd className="m-0 text-sm">
                                <Link
                                    href={mission.experience.href}
                                    className="text-primary hover:text-primary-hover"
                                >
                                    {mission.experience.name}
                                </Link>
                            </dd>
                        </div>
                    )}
                </dl>
                {mission.technologies.length > 0 && (
                    <ul
                        aria-label="Technologies"
                        className="m-0 flex list-none flex-wrap gap-2 p-0"
                    >
                        {mission.technologies.map((technology) => (
                            <li
                                key={technology}
                                className="rounded-md border border-border px-2.5 py-1 font-mono text-xs text-foreground-soft"
                            >
                                {technology}
                            </li>
                        ))}
                    </ul>
                )}
            </header>

            <div className="flex max-w-[760px] flex-col gap-9">
                <Block title="Contexte" html={mission.context_html} />
                <Block title="Objectifs" html={mission.objectives_html} />
                <Block title="Problématique" html={mission.problem_html} />
                <Block title="Productions" html={mission.work_done_html} />
                <Block
                    title="Solutions retenues"
                    html={mission.solutions_html}
                />
                <Block title="Résultats" html={mission.results_html} />

                {mission.competencies.length > 0 && (
                    <section className="flex flex-col gap-3">
                        <h2 className="m-0 text-xl">Compétences travaillées</h2>
                        <ul className="m-0 flex list-none flex-col gap-2 p-0">
                            {mission.competencies.map((competency) => (
                                <li
                                    key={competency}
                                    className="rounded-lg border border-border bg-card px-4 py-2.5 text-sm"
                                >
                                    {competency}
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                <Block title="Bilan personnel" html={mission.review_html} />
            </div>

            {(previous || next) && (
                <nav
                    aria-label="Autres missions"
                    className="flex flex-wrap justify-between gap-4 border-t border-separator pt-6 text-sm"
                >
                    {previous ? (
                        <Link
                            href={previous.href}
                            className="flex max-w-[45%] flex-col gap-1 text-foreground-soft hover:text-foreground"
                        >
                            <span className="font-mono text-xs text-muted-foreground">
                                ← Précédente
                            </span>
                            {previous.title}
                        </Link>
                    ) : (
                        <span />
                    )}
                    {next && (
                        <Link
                            href={next.href}
                            className="ml-auto flex max-w-[45%] flex-col gap-1 text-right text-foreground-soft hover:text-foreground"
                        >
                            <span className="font-mono text-xs text-muted-foreground">
                                Suivante →
                            </span>
                            {next.title}
                        </Link>
                    )}
                </nav>
            )}
        </div>
    );
}
