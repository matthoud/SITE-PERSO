import { Head, Link } from '@inertiajs/react';
import PageHeader from '@/components/admin/page-header';
import { formatMonthYear } from '@/lib/format';

type Props = {
    groups: {
        name: string;
        docs: {
            id: number;
            title: string;
            excerpt: string | null;
            updated_at: string | null;
            href: string;
            edit_url: string;
        }[];
    }[];
};

export default function SpaceDocs({ groups }: Props) {
    return (
        <>
            <Head title="Documentations privées" />
            <div className="flex flex-col gap-8 p-4 md:p-6">
                <PageHeader
                    title="Documentations privées"
                    description="Publiées mais visibles par toi seul : le serveur les cache aux visiteurs et aux moteurs de recherche."
                />
                {groups.length === 0 ? (
                    <p className="m-0 text-sm text-muted-foreground">
                        Aucune documentation privée publiée. Choisis la
                        visibilité « Privé » dans le formulaire d'une
                        documentation.
                    </p>
                ) : (
                    groups.map((group) => (
                        <section
                            key={group.name}
                            aria-label={group.name}
                            className="flex flex-col gap-3"
                        >
                            <h2 className="m-0 text-lg">{group.name}</h2>
                            <ul className="m-0 grid list-none gap-3 p-0 md:grid-cols-2">
                                {group.docs.map((doc) => (
                                    <li
                                        key={doc.id}
                                        className="flex flex-col gap-1.5 rounded-xl border border-border bg-card p-4"
                                    >
                                        <Link
                                            href={doc.href}
                                            className="font-medium hover:text-primary"
                                        >
                                            {doc.title}
                                        </Link>
                                        {doc.excerpt && (
                                            <p className="m-0 text-sm text-foreground-soft">
                                                {doc.excerpt}
                                            </p>
                                        )}
                                        <div className="mt-auto flex items-center justify-between pt-1 text-xs text-muted-foreground">
                                            {doc.updated_at && (
                                                <span className="font-mono">
                                                    mise à jour{' '}
                                                    {formatMonthYear(
                                                        doc.updated_at,
                                                    )}
                                                </span>
                                            )}
                                            <Link
                                                href={doc.edit_url}
                                                className="hover:text-foreground"
                                            >
                                                Modifier
                                            </Link>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    ))
                )}
            </div>
        </>
    );
}

SpaceDocs.layout = {
    breadcrumbs: [
        { title: 'Tableau de bord', href: '/espace' },
        { title: 'Documentations privées', href: '/espace/docs' },
    ],
};
