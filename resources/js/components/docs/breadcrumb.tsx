import { Link } from '@inertiajs/react';
import type { DocBreadcrumb } from '@/types';

export default function DocsBreadcrumb({
    items,
    current,
}: {
    items: DocBreadcrumb[];
    current?: string;
}) {
    return (
        <nav
            aria-label="Fil d'Ariane"
            className="text-sm text-muted-foreground"
        >
            <ol className="m-0 flex list-none flex-wrap items-center gap-1.5 p-0">
                <li>
                    <Link href="/docs" className="hover:text-foreground">
                        Documentations
                    </Link>
                </li>
                {items.map((item) => (
                    <li key={item.href} className="flex items-center gap-1.5">
                        <span aria-hidden>/</span>
                        <Link
                            href={item.href}
                            className="hover:text-foreground"
                        >
                            {item.name}
                        </Link>
                    </li>
                ))}
                {current && (
                    <li className="flex min-w-0 items-center gap-1.5">
                        <span aria-hidden>/</span>
                        <span
                            aria-current="page"
                            className="truncate text-foreground-soft"
                        >
                            {current}
                        </span>
                    </li>
                )}
            </ol>
        </nav>
    );
}
