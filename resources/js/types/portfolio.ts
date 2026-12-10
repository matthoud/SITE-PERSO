import type { Labelled } from '@/types/portal';

export type MissionSummary = {
    id: number;
    slug: string;
    title: string;
    context: Labelled<
        'training' | 'internship' | 'apprenticeship' | 'professional'
    >;
    group: string;
    period: string | null;
    technologies: string[];
    href: string;
};

export type ExperienceSummary = {
    id: number;
    organization: string;
    city: string | null;
    type: Labelled<'internship' | 'apprenticeship' | 'job'>;
    role: string;
    department: string | null;
    period: string | null;
    summary: string | null;
    missions_count: number | null;
    href: string;
};

export type PortfolioPageLink = { title: string; href: string };
