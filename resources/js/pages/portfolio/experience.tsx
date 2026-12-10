import { Link } from '@inertiajs/react';
import Prose from '@/components/portal/prose';
import MissionCard from '@/components/portfolio/mission-card';
import PortfolioNav from '@/components/portfolio/portfolio-nav';
import type {
    ExperienceSummary,
    MissionSummary,
    PortfolioPageLink,
} from '@/types';

type Experience = ExperienceSummary & {
    description_html: string | null;
    organization: {
        name: string;
        city: string | null;
        url: string | null;
        description_html: string | null;
    };
};

export default function ExperiencePage({
    experience,
    missions,
    pages,
}: {
    experience: Experience;
    missions: MissionSummary[];
    pages: PortfolioPageLink[];
}) {
    return (
        <div className="flex flex-col gap-10">
            <PortfolioNav pages={pages} />

            <header className="flex flex-col gap-4">
                <Link
                    href="/portfolio#experiences"
                    className="text-sm text-primary hover:text-primary-hover"
                >
                    ← Toutes les expériences
                </Link>
                <div className="font-mono text-[13px] text-muted-foreground">
                    {experience.type.label}
                    {experience.period && ` · ${experience.period}`}
                </div>
                <h1 className="m-0 text-3xl sm:text-[42px] sm:leading-tight">
                    {experience.organization.name}
                </h1>
                <div className="text-foreground-soft">
                    {[
                        experience.role,
                        experience.department,
                        experience.organization.city,
                    ]
                        .filter(Boolean)
                        .join(' · ')}
                </div>
                {experience.organization.url && (
                    <a
                        href={experience.organization.url}
                        target="_blank"
                        rel="noopener"
                        className="text-sm text-primary hover:text-primary-hover"
                    >
                        Site de l'organisation ↗
                    </a>
                )}
            </header>

            {experience.organization.description_html && (
                <section className="flex max-w-[760px] flex-col gap-3">
                    <h2 className="m-0 text-xl">Le service</h2>
                    <Prose html={experience.organization.description_html} />
                </section>
            )}

            {experience.description_html && (
                <section className="flex max-w-[760px] flex-col gap-3">
                    <h2 className="m-0 text-xl">Mon rôle</h2>
                    <Prose html={experience.description_html} />
                </section>
            )}

            {missions.length > 0 && (
                <section className="flex flex-col gap-4">
                    <h2 className="m-0 text-xl">Missions</h2>
                    <div className="grid grid-cols-[repeat(auto-fill,minmax(260px,1fr))] gap-3">
                        {missions.map((mission) => (
                            <MissionCard key={mission.id} mission={mission} />
                        ))}
                    </div>
                </section>
            )}
        </div>
    );
}
