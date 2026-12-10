import { Head, Link } from '@inertiajs/react';
import { ExternalLink, Plus } from 'lucide-react';
import { Panel } from '@/components/admin/editable-row';
import PageHeader from '@/components/admin/page-header';
import PortfolioAdminNav, {
    portfolioBreadcrumbs,
} from '@/components/admin/portfolio-admin-nav';
import { StatusLabel } from '@/components/portal/status';
import { Button } from '@/components/ui/button';

type PageRow = {
    id: number;
    title: string;
    slug: string;
    position: number;
    is_published: boolean;
    public_url: string | null;
    edit_url: string;
};

export default function AdminPortfolioPages({ pages }: { pages: PageRow[] }) {
    return (
        <>
            <Head title="Pages du portfolio" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Portfolio"
                    description="Pages libres affichées sous /portfolio, par exemple la présentation du BTS."
                    actions={
                        <Button asChild>
                            <Link href="/admin/portfolio/pages/nouvelle">
                                <Plus aria-hidden />
                                Nouvelle page
                            </Link>
                        </Button>
                    }
                />
                <PortfolioAdminNav />

                <Panel id="liste" title={`Pages (${pages.length})`}>
                    {pages.length === 0 ? (
                        <p className="m-0 p-4 text-sm text-muted-foreground">
                            Aucune page.
                        </p>
                    ) : (
                        <ul className="m-0 list-none p-0">
                            {pages.map((p) => (
                                <li
                                    key={p.id}
                                    className="flex flex-wrap items-center gap-3 border-b border-separator px-4 py-3 last:border-b-0"
                                >
                                    <div className="min-w-48 flex-1">
                                        <Link
                                            href={p.edit_url}
                                            className="font-medium underline-offset-2 hover:underline"
                                        >
                                            {p.title}
                                        </Link>
                                        <div className="font-mono text-xs text-muted-foreground">
                                            /portfolio/{p.slug} · position{' '}
                                            {p.position}
                                        </div>
                                    </div>
                                    <StatusLabel
                                        tone={p.is_published ? 'ok' : 'muted'}
                                    >
                                        {p.is_published
                                            ? 'Publiée'
                                            : 'Brouillon ou programmée'}
                                    </StatusLabel>
                                    {p.public_url && (
                                        <a
                                            href={p.public_url}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="text-muted-foreground hover:text-foreground"
                                            aria-label={`Voir « ${p.title} » sur le site (nouvel onglet)`}
                                        >
                                            <ExternalLink
                                                className="size-4"
                                                aria-hidden
                                            />
                                        </a>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>
        </>
    );
}

AdminPortfolioPages.layout = {
    breadcrumbs: portfolioBreadcrumbs('Pages', '/admin/portfolio/pages'),
};
