import { Search } from 'lucide-react';
import { useState } from 'react';
import ProjectCard from '@/components/projects/project-card';
import { cn } from '@/lib/utils';
import type { Labelled, ProjectSummary } from '@/types';

type Props = {
    projects: ProjectSummary[];
    states: Labelled[];
    categories: Labelled[];
};

function normalize(value: string): string {
    return value
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '')
        .toLowerCase();
}

function FilterGroup({
    label,
    items,
    value,
    onChange,
    count,
}: {
    label: string;
    items: Labelled[];
    value: string;
    onChange: (value: string) => void;
    count: (value: string) => number;
}) {
    return (
        <div
            role="group"
            aria-label={`Filtrer par ${label.toLowerCase()}`}
            className="flex flex-wrap items-center gap-2"
        >
            <span
                aria-hidden
                className="w-20 font-mono text-xs text-muted-foreground"
            >
                {label}
            </span>
            {[{ value: 'all', label: 'Tout' }, ...items].map((item) => (
                <button
                    key={item.value}
                    type="button"
                    aria-pressed={value === item.value}
                    onClick={() => onChange(item.value)}
                    className={cn(
                        'inline-flex min-h-9 items-center gap-2 rounded-lg border px-3 text-sm transition-colors',
                        value === item.value
                            ? 'border-primary bg-primary/10 text-foreground'
                            : 'border-border text-muted-foreground hover:text-foreground',
                    )}
                >
                    {item.label}
                    <span className="font-mono text-xs text-muted-foreground">
                        {count(item.value)}
                    </span>
                </button>
            ))}
        </div>
    );
}

export default function ProjectsIndex({ projects, states, categories }: Props) {
    const [state, setState] = useState('all');
    const [category, setCategory] = useState('all');
    const [query, setQuery] = useState('');
    const needle = normalize(query.trim());

    const matchesText = (p: ProjectSummary) =>
        needle === '' ||
        normalize(
            [p.name, p.summary, ...p.technologies].filter(Boolean).join(' '),
        ).includes(needle);
    const matchesState = (p: ProjectSummary, value = state) =>
        value === 'all' || p.state.value === value;
    const matchesCategory = (p: ProjectSummary, value = category) =>
        value === 'all' || p.category?.value === value;

    const visible = projects.filter(
        (p) => matchesText(p) && matchesState(p) && matchesCategory(p),
    );

    return (
        <div className="flex flex-col gap-10 pt-8">
            <header className="flex flex-col gap-3">
                <div className="font-mono text-[13px] text-primary">
                    /projets
                </div>
                <h1 className="m-0 text-4xl sm:text-5xl">Projets</h1>
                <p className="m-0 max-w-2xl text-foreground-soft">
                    Applications, scripts et expériences : leur état, les
                    technologies utilisées et leurs évolutions.
                </p>
            </header>

            {projects.length === 0 ? (
                <p className="text-muted-foreground">
                    Aucun projet publié pour le moment.
                </p>
            ) : (
                <>
                    <div className="flex flex-col gap-3">
                        <div className="relative max-w-sm">
                            <label
                                htmlFor="projects-filter"
                                className="sr-only"
                            >
                                Rechercher un projet
                            </label>
                            <Search
                                aria-hidden
                                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <input
                                id="projects-filter"
                                type="search"
                                value={query}
                                onChange={(event) =>
                                    setQuery(event.target.value)
                                }
                                placeholder="Nom, technologie…"
                                className="h-10 w-full rounded-lg border border-border bg-card pr-3 pl-9 text-sm placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            />
                        </div>
                        {states.length > 1 && (
                            <FilterGroup
                                label="État"
                                items={states}
                                value={state}
                                onChange={setState}
                                count={(value) =>
                                    projects.filter(
                                        (p) =>
                                            matchesText(p) &&
                                            matchesCategory(p) &&
                                            matchesState(p, value),
                                    ).length
                                }
                            />
                        )}
                        {categories.length > 1 && (
                            <FilterGroup
                                label="Catégorie"
                                items={categories}
                                value={category}
                                onChange={setCategory}
                                count={(value) =>
                                    projects.filter(
                                        (p) =>
                                            matchesText(p) &&
                                            matchesState(p) &&
                                            matchesCategory(p, value),
                                    ).length
                                }
                            />
                        )}
                    </div>

                    {visible.length > 0 ? (
                        <div className="grid grid-cols-[repeat(auto-fill,minmax(280px,1fr))] gap-4">
                            {visible.map((project) => (
                                <ProjectCard
                                    key={project.id}
                                    project={project}
                                />
                            ))}
                        </div>
                    ) : (
                        <p role="status" className="text-muted-foreground">
                            Aucun projet ne correspond à ces critères.
                        </p>
                    )}
                </>
            )}
        </div>
    );
}
