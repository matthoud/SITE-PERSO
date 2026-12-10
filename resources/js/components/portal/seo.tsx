import { Head, usePage } from '@inertiajs/react';

/**
 * Titre et description de la page. Le serveur les écrit déjà dans le HTML
 * initial (app.blade.php) ; ce composant les met à jour pendant la navigation.
 */
export default function Seo() {
    const { seo, name } = usePage().props;
    // Le suffixe « · mhoudin.fr » est ajouté par l'option title de createInertiaApp.
    const title = seo.title ? `${seo.title} · ${name}` : name;

    return (
        <Head title={seo.title ?? ''}>
            <meta
                head-key="description"
                name="description"
                content={seo.description}
            />
            <meta head-key="og:title" property="og:title" content={title} />
            <meta
                head-key="og:description"
                property="og:description"
                content={seo.description}
            />
        </Head>
    );
}
