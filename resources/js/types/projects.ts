import type { Labelled, ProjectState } from './portal';

export type ProjectSummary = {
    id: number;
    name: string;
    slug: string;
    summary: string | null;
    state: Labelled<ProjectState>;
    category: Labelled | null;
    technologies: string[];
    updated_at: string | null;
    is_featured: boolean;
    href: string;
};
