import Prose from '@/components/portal/prose';
import type { BotRelease } from '@/types';

const fullDate = new Intl.DateTimeFormat('fr-FR', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

/** Une version du bot dans la frise des évolutions. */
export default function ReleaseItem({ release }: { release: BotRelease }) {
    return (
        <li className="relative">
            <span
                aria-hidden
                className="absolute top-2 -left-[25px] size-2 rounded-full bg-primary ring-[3px] ring-background"
            />
            <div className="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                <span className="font-mono text-sm font-medium text-foreground">
                    v{release.version}
                </span>
                {release.released_at && (
                    <time
                        dateTime={release.released_at}
                        className="font-mono text-xs text-muted-foreground"
                    >
                        {fullDate.format(new Date(release.released_at))}
                    </time>
                )}
            </div>
            {release.title && (
                <div className="mt-1 text-foreground-soft">{release.title}</div>
            )}
            {release.notes_html && (
                <Prose html={release.notes_html} className="mt-3 text-sm" />
            )}
        </li>
    );
}
