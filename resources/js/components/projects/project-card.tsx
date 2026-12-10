import { Link } from '@inertiajs/react';
import { projectTone, StatusLabel } from '@/components/portal/status';
import { formatMonthYear } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Labelled, ProjectState } from '@/types';

export type ProjectCardData = {
    name: string;
    summary: string | null;
    state: Labelled<ProjectState>;
    technologies: string[];
    updated_at: string | null;
    href: string | null;
};

/** Carte d'un projet : accueil (projets mis en avant) et liste des projets. */
export default function ProjectCard({
    project,
    className,
}: {
    project: ProjectCardData;
    className?: string;
}) {
    const classes = cn(
        'flex flex-col gap-3 rounded-xl border border-border bg-card p-5 text-foreground',
        project.href && 'transition-colors hover:border-muted-foreground/40',
        className,
    );
    const content = (
        <>
            <StatusLabel tone={projectTone[project.state.value]}>
                {project.state.label}
            </StatusLabel>
            <h3 className="m-0 text-lg">{project.name}</h3>
            {project.summary && (
                <p className="m-0 flex-1 text-sm text-muted-foreground">
                    {project.summary}
                </p>
            )}
            <div className="flex flex-wrap items-center gap-1.5">
                {project.technologies.map((tech) => (
                    <span
                        key={tech}
                        className="rounded-md border border-border px-2 py-0.5 font-mono text-xs text-muted-foreground"
                    >
                        {tech}
                    </span>
                ))}
                {project.updated_at && (
                    <span className="ml-auto font-mono text-xs text-muted-foreground">
                        {formatMonthYear(project.updated_at)}
                    </span>
                )}
            </div>
        </>
    );

    return project.href ? (
        <Link href={project.href} className={classes}>
            {content}
        </Link>
    ) : (
        <div className={classes}>{content}</div>
    );
}
