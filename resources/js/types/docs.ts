export type DocLink = { title: string; href: string };

export type DocTreeNode = {
    id: number;
    name: string;
    href: string;
    children: DocTreeNode[];
    docs: DocLink[];
};

export type DocSummary = {
    id: number;
    title: string;
    excerpt: string | null;
    category: string;
    href: string;
    updated_at: string | null;
    is_private: boolean;
};

export type DocBreadcrumb = { name: string; href: string };

export type DocTocEntry = { level: number; text: string; id: string };
