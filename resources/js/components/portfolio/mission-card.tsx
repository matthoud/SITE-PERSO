import { Link } from '@inertiajs/react';
import type { MissionSummary } from '@/types';

export default function MissionCard({ mission }: { mission: MissionSummary }) {
    return (
        <Link
            href={mission.href}
            className="flex flex-col gap-2 rounded-xl border border-border bg-card p-4 text-foreground transition-colors hover:border-muted-foreground/40"
        >
            <span className="font-mono text-xs text-muted-foreground">
                {mission.group}
                {mission.period && ` · ${mission.period}`}
            </span>
            <span className="font-medium">{mission.title}</span>
            {mission.technologies.length > 0 && (
                <span className="mt-auto font-mono text-xs text-muted-foreground">
                    {mission.technologies.slice(0, 4).join(' · ')}
                </span>
            )}
        </Link>
    );
}
