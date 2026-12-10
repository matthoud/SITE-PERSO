import { Head, useForm } from '@inertiajs/react';
import { Panel } from '@/components/admin/editable-row';
import Field, { controlClass } from '@/components/admin/field';
import PageHeader from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';

type Key =
    | 'site_name'
    | 'owner'
    | 'description'
    | 'github_url'
    | 'linkedin_url'
    | 'contact_email';

type Props = {
    settings: Record<Key, string>;
    defaults: Record<Key, string | null>;
};

export default function AdminSiteSettings({ settings, defaults }: Props) {
    const form = useForm<Record<Key, string>>(settings);
    const { data, setData, errors, processing, isDirty } = form;

    const fallback = (key: Key, empty: string) =>
        defaults[key] ? `Vide : « ${defaults[key]} ».` : empty;

    return (
        <>
            <Head title="Paramètres" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Paramètres"
                    description="Informations publiques du site. Les clés, jetons et mots de passe restent dans le fichier .env et n’apparaissent jamais ici."
                />

                <form
                    className="flex max-w-3xl flex-col gap-6"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.put('/admin/parametres', { preserveScroll: true });
                    }}
                >
                    <Panel id="identite" title="Identité">
                        <div className="grid items-start gap-4 p-4 md:grid-cols-2">
                            <Field
                                id="site_name"
                                label="Nom du site"
                                error={errors.site_name}
                                hint={fallback(
                                    'site_name',
                                    'Affiché dans l’onglet du navigateur.',
                                )}
                            >
                                <Input
                                    id="site_name"
                                    value={data.site_name}
                                    placeholder={defaults.site_name ?? ''}
                                    onChange={(e) =>
                                        setData('site_name', e.target.value)
                                    }
                                    maxLength={60}
                                />
                            </Field>
                            <Field
                                id="owner"
                                label="Nom affiché"
                                error={errors.owner}
                                hint={fallback(
                                    'owner',
                                    'Affiché dans le pied de page.',
                                )}
                            >
                                <Input
                                    id="owner"
                                    value={data.owner}
                                    placeholder={defaults.owner ?? ''}
                                    onChange={(e) =>
                                        setData('owner', e.target.value)
                                    }
                                    maxLength={120}
                                />
                            </Field>
                            <Field
                                id="description"
                                label="Description du site"
                                error={errors.description}
                                hint="Reprise par les moteurs de recherche et l’accueil quand une page n’a pas la sienne. Vide : celle du fichier .env."
                                className="md:col-span-2"
                            >
                                <textarea
                                    id="description"
                                    rows={3}
                                    maxLength={320}
                                    value={data.description}
                                    placeholder={defaults.description ?? ''}
                                    onChange={(e) =>
                                        setData('description', e.target.value)
                                    }
                                    className={controlClass}
                                />
                            </Field>
                        </div>
                    </Panel>

                    <Panel id="liens" title="Liens publics">
                        <div className="grid items-start gap-4 p-4 md:grid-cols-2">
                            <Field
                                id="github_url"
                                label="GitHub"
                                error={errors.github_url}
                                hint={fallback(
                                    'github_url',
                                    'Vide : non affiché.',
                                )}
                            >
                                <Input
                                    id="github_url"
                                    type="url"
                                    value={data.github_url}
                                    placeholder="https://github.com/…"
                                    onChange={(e) =>
                                        setData('github_url', e.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                id="linkedin_url"
                                label="LinkedIn"
                                error={errors.linkedin_url}
                                hint={fallback(
                                    'linkedin_url',
                                    'Vide : non affiché.',
                                )}
                            >
                                <Input
                                    id="linkedin_url"
                                    type="url"
                                    value={data.linkedin_url}
                                    placeholder="https://www.linkedin.com/in/…"
                                    onChange={(e) =>
                                        setData('linkedin_url', e.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                id="contact_email"
                                label="E-mail de contact"
                                error={errors.contact_email}
                                hint="Lien « Contact » dans le pied de page ; l’adresse reste lisible par les robots. Vide : non affiché."
                            >
                                <Input
                                    id="contact_email"
                                    type="email"
                                    value={data.contact_email}
                                    onChange={(e) =>
                                        setData('contact_email', e.target.value)
                                    }
                                />
                            </Field>
                        </div>
                    </Panel>

                    <div>
                        <Button type="submit" disabled={processing || !isDirty}>
                            {processing && <Spinner />}
                            Enregistrer
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

AdminSiteSettings.layout = {
    breadcrumbs: [
        { title: 'Tableau de bord', href: '/espace' },
        { title: 'Paramètres', href: '/admin/parametres' },
    ],
};
