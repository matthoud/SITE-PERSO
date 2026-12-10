import { usePage } from '@inertiajs/react';

export default function SiteFooter() {
    const { site } = usePage().props;
    const links = [
        site.links.github ? { label: 'GitHub', href: site.links.github } : null,
        site.links.linkedin
            ? { label: 'LinkedIn', href: site.links.linkedin }
            : null,
        site.links.email ? { label: 'Contact', href: site.links.email } : null,
    ].filter((link) => link !== null);

    return (
        <footer className="border-t border-separator">
            <div className="mx-auto flex max-w-[1200px] flex-wrap justify-between gap-4 px-4 py-6 text-[13px] text-muted-foreground sm:px-8">
                <span className="font-mono">
                    © {new Date().getFullYear()} {site.owner} · hébergé sur mon
                    infrastructure
                </span>
                {links.length > 0 && (
                    <span className="flex gap-4">
                        {links.map((link) => (
                            <a
                                key={link.label}
                                href={link.href}
                                rel="me noopener"
                                target={
                                    link.href.startsWith('mailto:')
                                        ? undefined
                                        : '_blank'
                                }
                                className="hover:text-foreground"
                            >
                                {link.label}
                            </a>
                        ))}
                    </span>
                )}
            </div>
        </footer>
    );
}
