import { cn } from '@/lib/utils';
import type { UptimeDay } from '@/types';

const dayFormat = new Intl.DateTimeFormat('fr-FR', {
    day: 'numeric',
    month: 'short',
});
const percent = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 });

export function formatPercent(value: number): string {
    return `${percent.format(value)} %`;
}

function tone(uptime: number | null): string {
    if (uptime === null) {
        return 'bg-border';
    }

    if (uptime >= 99.5) {
        return 'bg-status-ok';
    }

    return uptime >= 95 ? 'bg-status-warn' : 'bg-status-down';
}

/**
 * Frise de disponibilité : un trait par jour, du plus ancien au plus récent.
 * La valeur exacte est dans l'infobulle et le résumé est donné en texte à côté.
 */
export default function UptimeBar({
    days,
    label,
    className,
}: {
    days: UptimeDay[];
    label: string;
    className?: string;
}) {
    return (
        <div className={cn('flex flex-col gap-1.5', className)}>
            <div
                role="img"
                aria-label={label}
                className="flex h-7 items-stretch gap-px"
            >
                {days.map((day) => (
                    <span
                        key={day.date}
                        title={`${dayFormat.format(new Date(day.date))} : ${day.uptime === null ? 'pas de mesure' : formatPercent(day.uptime)}`}
                        className={cn(
                            'min-w-0 flex-1 rounded-[1px]',
                            tone(day.uptime),
                        )}
                    />
                ))}
            </div>
            <div
                aria-hidden
                className="flex justify-between font-mono text-[11px] text-muted-foreground"
            >
                <span>il y a {days.length} jours</span>
                <span>aujourd'hui</span>
            </div>
        </div>
    );
}
