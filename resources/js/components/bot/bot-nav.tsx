import { Link } from '@inertiajs/react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';

const links = [
    { href: '/bot', label: 'Présentation' },
    { href: '/bot/commandes', label: 'Commandes' },
    { href: '/bot/evolutions', label: 'Évolutions' },
];

/** Sous-navigation de la rubrique Bot. */
export default function BotNav() {
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <nav
            aria-label="Bot Discord"
            className="-mx-4 overflow-x-auto border-b border-separator px-4 sm:mx-0 sm:px-0"
        >
            <div className="flex gap-1 py-2">
                {links.map((link) => (
                    <Link
                        key={link.href}
                        href={link.href}
                        aria-current={
                            isCurrentUrl(link.href) ? 'page' : undefined
                        }
                        className={cn(
                            'rounded-lg px-3 py-2 text-sm whitespace-nowrap text-muted-foreground hover:bg-surface-2 hover:text-foreground',
                            isCurrentUrl(link.href) &&
                                'bg-surface-2 text-foreground',
                        )}
                    >
                        {link.label}
                    </Link>
                ))}
            </div>
        </nav>
    );
}

/** « à activer » : module inactif sur un serveur tant qu'un administrateur ne l'a pas activé. */
export function ActivationBadge() {
    return (
        <span
            className="rounded-md border border-border px-2 py-0.5 font-mono text-xs text-muted-foreground"
            title="Inactif sur un serveur tant qu'un administrateur ne l'a pas activé avec /module enable"
        >
            à activer
        </span>
    );
}
