import Seo from '@/components/portal/seo';
import SiteFooter from '@/components/portal/site-footer';
import SiteHeader from '@/components/portal/site-header';

/** Mise en page des pages publiques : en-tête, contenu, pied de page. */
export default function PortalLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    return (
        <div className="flex min-h-svh flex-col bg-background text-[15px] leading-relaxed text-foreground">
            <Seo />
            <a
                href="#contenu"
                className="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-30 focus:rounded-md focus:bg-primary focus:px-3 focus:py-2 focus:text-primary-foreground"
            >
                Aller au contenu
            </a>
            <SiteHeader />
            <main
                id="contenu"
                className="mx-auto w-full max-w-[1200px] flex-1 px-4 pb-16 sm:px-8"
            >
                {children}
            </main>
            <SiteFooter />
        </div>
    );
}
