import { Head, Link, useForm } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import EditableRow, { Panel } from '@/components/admin/editable-row';
import Field, { controlClass } from '@/components/admin/field';
import PageHeader from '@/components/admin/page-header';
import PortfolioAdminNav, {
    portfolioBreadcrumbs,
} from '@/components/admin/portfolio-admin-nav';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import type { Labelled } from '@/types';

type Experience = {
    id: number;
    organization_id: number;
    organization: string;
    type: string;
    role: string;
    department: string | null;
    start_date: string | null;
    end_date: string | null;
    period_label: string | null;
    description: string | null;
    status: string;
    is_published: boolean;
    position: number;
    slug: string;
    missions_count: number;
    public_url: string | null;
};

type Option = { value: number; label: string };

type Props = {
    experiences: Experience[];
    organizations: Option[];
    types: Labelled[];
};

function ExperienceForm({
    experience,
    organizations,
    types,
    onDone,
}: {
    experience?: Experience;
    organizations: Option[];
    types: Labelled[];
    onDone?: () => void;
}) {
    const p = experience ? `exp-${experience.id}` : 'exp-new';
    const form = useForm({
        organization_id: experience?.organization_id ?? ('' as number | ''),
        type: experience?.type ?? types[0]?.value ?? 'internship',
        role: experience?.role ?? '',
        department: experience?.department ?? '',
        start_date: experience?.start_date ?? '',
        end_date: experience?.end_date ?? '',
        period_label: experience?.period_label ?? '',
        description: experience?.description ?? '',
        status: experience?.status ?? 'draft',
        position: experience ? String(experience.position) : '',
        slug: experience?.slug ?? '',
    });
    const { data, setData, errors, processing } = form;

    return (
        <form
            className="grid gap-4 p-4"
            onSubmit={(event) => {
                event.preventDefault();
                form.transform((values) => ({
                    ...values,
                    position:
                        values.position === '' ? null : Number(values.position),
                }));
                const options = {
                    preserveScroll: true,
                    onSuccess: () => (experience ? onDone?.() : form.reset()),
                };

                if (experience) {
                    form.put(
                        `/admin/portfolio/experiences/${experience.id}`,
                        options,
                    );
                } else {
                    form.post('/admin/portfolio/experiences', options);
                }
            }}
        >
            <div className="grid items-start gap-4 md:grid-cols-3">
                <Field
                    id={`${p}-org`}
                    label="Organisation"
                    error={errors.organization_id}
                >
                    <select
                        id={`${p}-org`}
                        value={String(data.organization_id)}
                        onChange={(e) =>
                            setData(
                                'organization_id',
                                e.target.value === ''
                                    ? ''
                                    : Number(e.target.value),
                            )
                        }
                        className={controlClass}
                        required
                    >
                        <option value="">Choisir…</option>
                        {organizations.map((o) => (
                            <option key={o.value} value={String(o.value)}>
                                {o.label}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field id={`${p}-type`} label="Type" error={errors.type}>
                    <select
                        id={`${p}-type`}
                        value={data.type}
                        onChange={(e) => setData('type', e.target.value)}
                        className={controlClass}
                    >
                        {types.map((t) => (
                            <option key={t.value} value={t.value}>
                                {t.label}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field id={`${p}-status`} label="Statut" error={errors.status}>
                    <select
                        id={`${p}-status`}
                        value={data.status}
                        onChange={(e) => setData('status', e.target.value)}
                        className={controlClass}
                    >
                        <option value="published">Publiée</option>
                        <option value="draft">Brouillon</option>
                    </select>
                </Field>
                <Field id={`${p}-role`} label="Poste" error={errors.role}>
                    <Input
                        id={`${p}-role`}
                        value={data.role}
                        onChange={(e) => setData('role', e.target.value)}
                        required
                        maxLength={255}
                    />
                </Field>
                <Field
                    id={`${p}-department`}
                    label="Service"
                    error={errors.department}
                >
                    <Input
                        id={`${p}-department`}
                        value={data.department}
                        onChange={(e) => setData('department', e.target.value)}
                        maxLength={255}
                    />
                </Field>
                <Field
                    id={`${p}-position`}
                    label="Position"
                    error={errors.position}
                >
                    <Input
                        id={`${p}-position`}
                        type="number"
                        min={0}
                        value={data.position}
                        onChange={(e) => setData('position', e.target.value)}
                    />
                </Field>
                <Field
                    id={`${p}-start`}
                    label="Début"
                    error={errors.start_date}
                >
                    <Input
                        id={`${p}-start`}
                        type="date"
                        value={data.start_date}
                        onChange={(e) => setData('start_date', e.target.value)}
                    />
                </Field>
                <Field id={`${p}-end`} label="Fin" error={errors.end_date}>
                    <Input
                        id={`${p}-end`}
                        type="date"
                        value={data.end_date}
                        onChange={(e) => setData('end_date', e.target.value)}
                    />
                </Field>
                <Field
                    id={`${p}-label`}
                    label="Période affichée"
                    error={errors.period_label}
                    hint="Affichée quand le début ou la fin manque."
                >
                    <Input
                        id={`${p}-label`}
                        value={data.period_label}
                        onChange={(e) =>
                            setData('period_label', e.target.value)
                        }
                        maxLength={255}
                    />
                </Field>
            </div>
            <Field
                id={`${p}-description`}
                label="Description"
                error={errors.description}
                hint="Markdown accepté. Vide : la description de l’organisation est reprise."
            >
                <textarea
                    id={`${p}-description`}
                    rows={4}
                    maxLength={20000}
                    value={data.description}
                    onChange={(e) => setData('description', e.target.value)}
                    className={controlClass}
                />
            </Field>
            <Field
                id={`${p}-slug`}
                label="Adresse"
                error={errors.slug}
                hint={
                    experience
                        ? 'Changer l’adresse casse les liens déjà partagés.'
                        : 'Vide : calculée à partir de l’organisation et du type.'
                }
            >
                <Input
                    id={`${p}-slug`}
                    value={data.slug}
                    onChange={(e) => setData('slug', e.target.value)}
                    className="font-mono"
                />
            </Field>
            <div className="flex flex-wrap gap-2">
                <Button type="submit" disabled={processing}>
                    {processing && <Spinner />}
                    {experience ? 'Enregistrer' : 'Ajouter l’expérience'}
                </Button>
                {experience && (
                    <Button type="button" variant="ghost" onClick={onDone}>
                        Annuler
                    </Button>
                )}
            </div>
        </form>
    );
}

export default function AdminExperiences({
    experiences,
    organizations,
    types,
}: Props) {
    const typeLabel = (value: string) =>
        types.find((t) => t.value === value)?.label ?? value;

    return (
        <>
            <Head title="Expériences" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Portfolio"
                    description="Stages, alternance et emplois. Une expérience regroupe les missions qui y sont rattachées."
                />
                <PortfolioAdminNav />

                <Panel id="liste" title={`Expériences (${experiences.length})`}>
                    {experiences.length === 0 ? (
                        <p className="m-0 p-4 text-sm text-muted-foreground">
                            Aucune expérience.
                        </p>
                    ) : (
                        <ul className="m-0 list-none p-0">
                            {experiences.map((e) => (
                                <li
                                    key={e.id}
                                    className="border-b border-separator last:border-b-0"
                                >
                                    <EditableRow
                                        label={`${e.organization} · ${e.role}`}
                                        view={
                                            <div className="px-4 py-3">
                                                <div className="font-medium">
                                                    {e.organization}
                                                    <span className="font-normal text-muted-foreground">
                                                        {' '}
                                                        · {typeLabel(e.type)}
                                                    </span>
                                                    {!e.is_published && (
                                                        <span className="ml-2 text-xs font-normal text-muted-foreground">
                                                            (brouillon)
                                                        </span>
                                                    )}
                                                    {e.public_url && (
                                                        <a
                                                            href={e.public_url}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            className="ml-2 inline-flex align-middle text-muted-foreground hover:text-foreground"
                                                            aria-label={`Voir ${e.organization} sur le site (nouvel onglet)`}
                                                        >
                                                            <ExternalLink
                                                                className="size-3.5"
                                                                aria-hidden
                                                            />
                                                        </a>
                                                    )}
                                                </div>
                                                <div className="text-sm text-muted-foreground">
                                                    {e.role}
                                                    {e.department &&
                                                        ` · ${e.department}`}
                                                </div>
                                                <div className="font-mono text-xs text-muted-foreground">
                                                    {e.start_date ??
                                                        e.period_label ??
                                                        'sans date'}
                                                    {e.end_date &&
                                                        ` → ${e.end_date}`}{' '}
                                                    · {e.missions_count} mission
                                                    {e.missions_count > 1
                                                        ? 's'
                                                        : ''}{' '}
                                                    · position {e.position}
                                                </div>
                                            </div>
                                        }
                                        form={(done) => (
                                            <ExperienceForm
                                                experience={e}
                                                organizations={organizations}
                                                types={types}
                                                onDone={done}
                                            />
                                        )}
                                        deleteHref={`/admin/portfolio/experiences/${e.id}`}
                                        deleteTitle={`Supprimer l’expérience chez ${e.organization} ?`}
                                        deleteDescription={
                                            e.missions_count > 0
                                                ? `Ses ${e.missions_count} missions restent publiées, sans lien vers l'expérience. Elle reste conservée en base (suppression réversible).`
                                                : 'Elle disparaît du portfolio. Elle reste conservée en base (suppression réversible).'
                                        }
                                    />
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>

                <Panel id="ajout" title="Nouvelle expérience">
                    {organizations.length === 0 ? (
                        <p className="m-0 p-4 text-sm text-muted-foreground">
                            Ajoute d’abord l’organisation dans l’onglet{' '}
                            <Link
                                href="/admin/portfolio/organismes"
                                className="underline underline-offset-2"
                            >
                                Organismes
                            </Link>
                            .
                        </p>
                    ) : (
                        <ExperienceForm
                            organizations={organizations}
                            types={types}
                        />
                    )}
                </Panel>
            </div>
        </>
    );
}

AdminExperiences.layout = {
    breadcrumbs: portfolioBreadcrumbs(
        'Expériences',
        '/admin/portfolio/experiences',
    ),
};
