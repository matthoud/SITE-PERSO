export type Section = {
    key: string;
    label: string;
    description: string;
    href: string;
};

export type Site = {
    owner: string;
    sections: Section[];
    links: { github?: string; linkedin?: string; email?: string };
};

export type Seo = {
    title: string | null;
    description: string;
};

export type Labelled<T extends string = string> = { value: T; label: string };

export type ServiceStatus =
    | 'operational'
    | 'degraded'
    | 'down'
    | 'maintenance'
    | 'unknown';
export type ProjectState =
    | 'development'
    | 'production'
    | 'paused'
    | 'done'
    | 'abandoned';
export type LiveState = 'online' | 'offline' | 'unknown';
