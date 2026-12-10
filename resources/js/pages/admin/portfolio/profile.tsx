import { Head, useForm } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import Field from '@/components/admin/field';
import MarkdownEditor from '@/components/admin/markdown-editor';
import PageHeader from '@/components/admin/page-header';
import PortfolioAdminNav, {
    portfolioBreadcrumbs,
} from '@/components/admin/portfolio-admin-nav';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';

type Props = {
    profile: {
        full_name: string | null;
        headline: string | null;
        presentation: string | null;
    };
    counts: {
        missions: number;
        missions_published: number;
        experiences: number;
        educations: number;
        skills: number;
        pages: number;
    };
};

export default function AdminPortfolioProfile({ profile, counts }: Props) {
    const form = useForm({
        full_name: profile.full_name ?? '',
        headline: profile.headline ?? '',
        presentation: profile.presentation ?? '',
    });
    const { data, setData, errors, processing } = form;

    return (
        <>
            <Head title="Portfolio" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Portfolio"
                    description="Parcours, missions et compétences. Rien de ce qui est saisi ici n’apparaît sur l’accueil."
                    actions={
                        <Button asChild variant="outline">
                            <a
                                href="/portfolio"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <ExternalLink aria-hidden />
                                Voir sur le site
                            </a>
                        </Button>
                    }
                />
                <PortfolioAdminNav />

                <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
                    <form
                        className="flex min-w-0 flex-col gap-5"
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.put('/admin/portfolio', {
                                preserveScroll: true,
                            });
                        }}
                    >
                        <div className="grid items-start gap-4 md:grid-cols-2">
                            <Field
                                id="full_name"
                                label="Nom affiché"
                                error={errors.full_name}
                            >
                                <Input
                                    id="full_name"
                                    value={data.full_name}
                                    onChange={(e) =>
                                        setData('full_name', e.target.value)
                                    }
                                    required
                                    maxLength={255}
                                />
                            </Field>
                            <Field
                                id="headline"
                                label="Accroche"
                                error={errors.headline}
                                hint="Une ligne sous le nom. Vide : rien n’est affiché."
                            >
                                <Input
                                    id="headline"
                                    value={data.headline}
                                    onChange={(e) =>
                                        setData('headline', e.target.value)
                                    }
                                    maxLength={255}
                                />
                            </Field>
                        </div>
                        <div className="grid gap-2">
                            <label
                                htmlFor="presentation-content"
                                className="text-sm leading-none font-medium"
                            >
                                Présentation
                            </label>
                            <MarkdownEditor
                                id="presentation"
                                label="Présentation en Markdown"
                                value={data.presentation}
                                onChange={(value) =>
                                    setData('presentation', value)
                                }
                                previewUrl="/admin/markdown/apercu"
                                invalid={!!errors.presentation}
                                compact
                            />
                            {errors.presentation && (
                                <p className="m-0 text-sm text-red-600 dark:text-red-400">
                                    {errors.presentation}
                                </p>
                            )}
                        </div>
                        <div>
                            <Button type="submit" disabled={processing}>
                                {processing && <Spinner />}
                                Enregistrer
                            </Button>
                        </div>
                    </form>

                    <aside className="flex flex-col gap-2 self-start rounded-xl border border-border bg-card p-4 text-sm">
                        <h2 className="m-0 font-sans text-sm font-medium">
                            Contenu
                        </h2>
                        <dl className="m-0 grid grid-cols-[1fr_auto] gap-x-4 gap-y-1 font-mono text-xs">
                            <dt className="text-muted-foreground">missions</dt>
                            <dd className="m-0">
                                {counts.missions_published} publiées /{' '}
                                {counts.missions}
                            </dd>
                            <dt className="text-muted-foreground">
                                expériences
                            </dt>
                            <dd className="m-0">{counts.experiences}</dd>
                            <dt className="text-muted-foreground">
                                formations
                            </dt>
                            <dd className="m-0">{counts.educations}</dd>
                            <dt className="text-muted-foreground">
                                compétences
                            </dt>
                            <dd className="m-0">{counts.skills}</dd>
                            <dt className="text-muted-foreground">pages</dt>
                            <dd className="m-0">{counts.pages}</dd>
                        </dl>
                    </aside>
                </div>
            </div>
        </>
    );
}

AdminPortfolioProfile.layout = { breadcrumbs: portfolioBreadcrumbs() };
