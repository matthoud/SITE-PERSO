import type { Labelled, ServiceStatus } from './portal';

export type UptimeDay = { date: string; uptime: number | null };

export type ServiceSummary = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    category: string | null;
    public_url: string | null;
    status: Labelled<ServiceStatus>;
    monitoring: 'auto' | 'manual';
    last_checked_at: string | null;
    response_ms: number | null;
    uptime_90: number | null;
    days: UptimeDay[];
    href: string;
};

export type ServiceIncident = {
    id: number;
    title: string;
    note: string | null;
    status: Labelled<ServiceStatus>;
    started_at: string;
    ended_at: string | null;
    service: { name: string; href: string } | null;
};
