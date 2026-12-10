import { Link } from '@inertiajs/react';
import { home } from '@/routes';

const messages: Record<number, { title: string; text: string }> = {
    403: {
        title: 'Accès refusé',
        text: "Cette page est réservée. Si elle t'est destinée, connecte-toi avec le bon compte.",
    },
    404: {
        title: 'Page introuvable',
        text: "Cette adresse ne mène nulle part : la page a peut-être été déplacée ou n'existe pas.",
    },
    500: {
        title: 'Erreur du serveur',
        text: "Quelque chose s'est mal passé de mon côté. Réessaie dans un instant.",
    },
    503: {
        title: 'Maintenance en cours',
        text: 'Le portail est en maintenance. Il revient très vite.',
    },
};

export default function ErrorPage({ status }: { status: number }) {
    const message = messages[status] ?? messages[500];

    return (
        <div className="flex flex-col items-start gap-5 py-24">
            <div className="font-mono text-[13px] text-primary">
                $ HTTP {status}
            </div>
            <h1 className="m-0 text-4xl sm:text-5xl">{message.title}</h1>
            <p className="m-0 max-w-[560px] text-lg text-muted-foreground">
                {message.text}
            </p>
            <Link
                href={home()}
                className="inline-flex min-h-11 items-center rounded-[10px] bg-primary px-[18px] font-medium text-primary-foreground hover:bg-primary-hover"
            >
                Retour à l'accueil
            </Link>
        </div>
    );
}
