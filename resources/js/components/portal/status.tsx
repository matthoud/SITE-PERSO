import { cn } from '@/lib/utils';
import type { LiveState, ProjectState, ServiceStatus } from '@/types';

export type Tone = 'ok' | 'warn' | 'down' | 'info' | 'done' | 'muted';

const dot: Record<Tone, string> = {
    ok: 'bg-status-ok',
    warn: 'bg-status-warn',
    down: 'bg-status-down',
    info: 'bg-status-info',
    done: 'bg-status-done',
    muted: 'bg-muted-foreground',
};

const text: Record<Tone, string> = {
    ok: 'text-status-ok',
    warn: 'text-status-warn',
    down: 'text-status-down',
    info: 'text-status-info',
    done: 'text-status-done',
    muted: 'text-muted-foreground',
};

export const serviceTone: Record<ServiceStatus, Tone> = {
    operational: 'ok',
    degraded: 'warn',
    down: 'down',
    maintenance: 'info',
    unknown: 'muted',
};

export const projectTone: Record<ProjectState, Tone> = {
    production: 'ok',
    development: 'info',
    paused: 'warn',
    done: 'done',
    abandoned: 'muted',
};

export const liveTone: Record<LiveState, Tone> = {
    online: 'ok',
    offline: 'down',
    unknown: 'muted',
};

export function toneText(tone: Tone): string {
    return text[tone];
}

/** Pastille de statut : toujours accompagnée d'un libellé (jamais la couleur seule). */
export function StatusDot({
    tone,
    className,
}: {
    tone: Tone;
    className?: string;
}) {
    return (
        <span
            aria-hidden="true"
            className={cn(
                'inline-block size-2 shrink-0 rounded-full',
                dot[tone],
                className,
            )}
        />
    );
}

export function StatusLabel({
    tone,
    children,
    className,
}: {
    tone: Tone;
    children: React.ReactNode;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 text-xs font-medium',
                text[tone],
                className,
            )}
        >
            <StatusDot tone={tone} />
            {children}
        </span>
    );
}
