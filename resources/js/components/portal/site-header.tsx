import { Link, usePage } from '@inertiajs/react';
import { Lock, Menu } from 'lucide-react';
import ThemeToggle from '@/components/portal/theme-toggle';
import {
    Sheet,
    SheetContent,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import { dashboard, home, login } from '@/routes';

const iconButton =
    'grid size-10 place-items-center rounded-[10px] border border-border text-muted-foreground transition-colors hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';

export function Wordmark() {
    return (
        <Link
            href={home()}
            className="flex items-center gap-1.5 font-mono text-base font-medium text-foreground"
        >
            <span className="text-primary" aria-hidden>
                ›
            </span>
            ~/mhoudin
        </Link>
    );
}

export default function SiteHeader() {
    const { site, auth } = usePage().props;
    const { isCurrentOrParentUrl, isCurrentUrl } = useCurrentUrl();

    const items = [
        { key: 'home', label: 'Accueil', href: home().url },
        ...site.sections,
    ];
    const isActive = (href: string) =>
        href === home().url ? isCurrentUrl(href) : isCurrentOrParentUrl(href);
    const space = auth.user
        ? { href: dashboard(), label: 'Espace personnel' }
        : { href: login(), label: 'Connexion' };

    return (
        <header className="sticky top-0 z-20 border-b border-separator bg-background/90 backdrop-blur">
            <div className="mx-auto flex max-w-[1200px] items-center gap-4 px-4 py-3 sm:px-8">
                <Wordmark />

                <nav
                    aria-label="Navigation principale"
                    className="hidden flex-1 flex-wrap gap-0.5 md:flex"
                >
                    {items.map((item) => (
                        <Link
                            key={item.key}
                            href={item.href}
                            aria-current={
                                isActive(item.href) ? 'page' : undefined
                            }
                            className={cn(
                                'rounded-lg px-3 py-2 text-sm text-muted-foreground transition-colors hover:bg-surface-2 hover:text-foreground',
                                isActive(item.href) &&
                                    'bg-surface-2 text-foreground',
                            )}
                        >
                            {item.label}
                        </Link>
                    ))}
                </nav>

                <div className="ml-auto flex items-center gap-2">
                    <ThemeToggle />
                    <Link
                        href={space.href}
                        aria-label={space.label}
                        title={space.label}
                        className={iconButton}
                    >
                        <Lock className="size-[18px]" aria-hidden />
                    </Link>

                    <Sheet>
                        <SheetTrigger
                            className={cn(iconButton, 'md:hidden')}
                            aria-label="Ouvrir le menu"
                        >
                            <Menu className="size-[18px]" aria-hidden />
                        </SheetTrigger>
                        <SheetContent
                            side="right"
                            className="w-72 bg-background p-6"
                        >
                            <SheetTitle className="font-mono text-sm text-muted-foreground">
                                Menu
                            </SheetTitle>
                            <nav
                                aria-label="Navigation mobile"
                                className="mt-4 flex flex-col gap-1"
                            >
                                {items.map((item) => (
                                    <Link
                                        key={item.key}
                                        href={item.href}
                                        aria-current={
                                            isActive(item.href)
                                                ? 'page'
                                                : undefined
                                        }
                                        className={cn(
                                            'flex min-h-11 items-center rounded-lg px-3 text-base text-muted-foreground hover:bg-surface-2 hover:text-foreground',
                                            isActive(item.href) &&
                                                'bg-surface-2 text-foreground',
                                        )}
                                    >
                                        {item.label}
                                    </Link>
                                ))}
                                <Link
                                    href={space.href}
                                    className="mt-4 flex min-h-11 items-center gap-2 rounded-lg border border-border px-3 text-sm"
                                >
                                    <Lock className="size-4" aria-hidden />
                                    {space.label}
                                </Link>
                            </nav>
                        </SheetContent>
                    </Sheet>
                </div>
            </div>
        </header>
    );
}
