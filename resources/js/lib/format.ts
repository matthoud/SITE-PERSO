const shortDate = new Intl.DateTimeFormat('fr-FR', {
    day: '2-digit',
    month: '2-digit',
});
const monthYear = new Intl.DateTimeFormat('fr-FR', {
    month: 'short',
    year: 'numeric',
});
const fullDate = new Intl.DateTimeFormat('fr-FR', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});
const number = new Intl.NumberFormat('fr-FR');

/** 09/12 */
export function formatShortDate(iso: string): string {
    return shortDate.format(new Date(iso));
}

/** 12 déc. 2026 */
export function formatDate(iso: string): string {
    return fullDate.format(new Date(iso));
}

/** déc. 2026 */
export function formatMonthYear(iso: string): string {
    return monthYear.format(new Date(iso));
}

export function formatNumber(value: number): string {
    return number.format(value);
}

/** 820 o, 34 Ko, 1,2 Mo */
export function formatBytes(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} o`;
    }

    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} Ko`;
    }

    return `${(bytes / 1024 / 1024).toLocaleString('fr-FR', { maximumFractionDigits: 1 })} Mo`;
}

/** 182 ms, 1,4 s */
export function formatDuration(ms: number): string {
    return ms < 1000
        ? `${ms} ms`
        : `${number.format(Math.round(ms / 100) / 10)} s`;
}

/** « 3 j 4 h », « 2 h 10 min », « 5 min » depuis la date donnée. */
export function formatSince(iso: string, now: Date = new Date()): string {
    const minutes = Math.max(
        0,
        Math.floor((now.getTime() - new Date(iso).getTime()) / 60000),
    );
    const days = Math.floor(minutes / 1440);
    const hours = Math.floor((minutes % 1440) / 60);

    if (days > 0) {
        return `${days} j ${hours} h`;
    }

    if (hours > 0) {
        return `${hours} h ${minutes % 60} min`;
    }

    return `${minutes} min`;
}
