import Prose from '@/components/portal/prose';
import PortfolioNav from '@/components/portfolio/portfolio-nav';
import type { PortfolioPageLink } from '@/types';

export default function PortfolioPage({
    page,
    pages,
}: {
    page: { title: string; body_html: string | null };
    pages: PortfolioPageLink[];
}) {
    return (
        <div className="flex flex-col gap-10">
            <PortfolioNav pages={pages} />
            <header className="flex flex-col gap-3">
                <div className="font-mono text-[13px] text-primary">
                    /portfolio
                </div>
                <h1 className="m-0 text-3xl sm:text-5xl">{page.title}</h1>
            </header>
            {page.body_html && <Prose html={page.body_html} />}
        </div>
    );
}
