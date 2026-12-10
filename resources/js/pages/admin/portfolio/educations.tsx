import { Head, useForm } from '@inertiajs/react';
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

type Education = {
    id: number;
    institution_id: number | null;
    institution: string | null;
    type: string;
    title: string;
    speciality: string | null;
    start_date: string | null;
    end_date: string | null;
    period_label: string | null;
    is_obtained: boolean | null;
    description: string | null;
    status: string;
    position: number;
};

type Option = { value: number; label: string };

type Props = {
    educations: Education[];
    institutions: Option[];
    types: Labelled[];
};

const obtainedValue = (value: boolean | null | undefined): string =>
    value === true ? '1' : value === false ? '0' : '';

function EducationForm({
    education,
    institutions,
    types,
    onDone,
}: {
    education?: Education;
    institutions: Option[];
    types: Labelled[];
    onDone?: () => void;
}) {
    const p = education ? `edu-${education.id}` : 'edu-new';
    const form = useForm({
        institution_id: education?.institution_id ?? ('' as number | ''),
        type: education?.type ?? types[0]?.value ?? 'diploma',
        title: education?.title ?? '',
        speciality: education?.speciality ?? '',
        start_date: education?.start_date ?? '',
        end_date: education?.end_date ?? '',
        period_label: education?.period_label ?? '',
        is_obtained: obtainedValue(education?.is_obtained),
        description: education?.description ?? '',
        status: education?.status ?? 'draft',
        position: education ? String(education.position) : '',
    });
    const { data, setData, errors, processing } = form;

    return (
        <form
            className="grid gap-4 p-4"
            onSubmit={(event) => {
                event.preventDefault();
                form.transform((values) => ({
                    ...values,
                    institution_id:
                        values.institution_id === ''
                            ? null
                            : values.institution_id,
                    is_obtained:
                        values.is_obtained === ''
                            ? null
                            : values.is_obtained === '1',
                    position:
                        values.position === '' ? null : Number(values.position),
                }));
                const options = {
                    preserveScroll: true,
                    onSuccess: () => (education ? onDone?.() : form.reset()),
                };

                if (education) {
                    form.put(
                        `/admin/portfolio/formations/${education.id}`,
                        options,
                    );
                } else {
                    form.post('/admin/portfolio/formations', options);
                }
            }}
        >
            <div className="grid items-start gap-4 md:grid-cols-3">
                <Field id={`${p}-title`} label="Intitulé" error={errors.title}>
                    <Input
                        id={`${p}-title`}
                        value={data.title}
                        onChange={(e) => setData('title', e.target.value)}
                        required
                        maxLength={255}
                    />
                </Field>
                <Field
                    id={`${p}-speciality`}
                    label="Spécialité"
                    error={errors.speciality}
                >
                    <Input
                        id={`${p}-speciality`}
                        value={data.speciality}
                        onChange={(e) => setData('speciality', e.target.value)}
                        maxLength={255}
                    />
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
                <Field
                    id={`${p}-institution`}
                    label="Établissement"
                    error={errors.institution_id}
                >
                    <select
                        id={`${p}-institution`}
                        value={String(data.institution_id)}
                        onChange={(e) =>
                            setData(
                                'institution_id',
                                e.target.value === ''
                                    ? ''
                                    : Number(e.target.value),
                            )
                        }
                        className={controlClass}
                    >
                        <option value="">Non précisé</option>
                        {institutions.map((i) => (
                            <option key={i.value} value={String(i.value)}>
                                {i.label}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field
                    id={`${p}-obtained`}
                    label="Obtention"
                    error={errors.is_obtained}
                    hint="« Non précisé » n’affiche rien."
                >
                    <select
                        id={`${p}-obtained`}
                        value={data.is_obtained}
                        onChange={(e) => setData('is_obtained', e.target.value)}
                        className={controlClass}
                    >
                        <option value="">Non précisé</option>
                        <option value="1">Obtenu</option>
                        <option value="0">Non obtenu</option>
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
                    hint="Remplace les années, par exemple « 2024-2025 »."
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
            <div className="grid items-start gap-4 md:grid-cols-3">
                <Field
                    id={`${p}-description`}
                    className="md:col-span-2"
                    label="Description"
                    error={errors.description}
                >
                    <textarea
                        id={`${p}-description`}
                        rows={3}
                        maxLength={20000}
                        value={data.description}
                        onChange={(e) => setData('description', e.target.value)}
                        className={controlClass}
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
            </div>
            <div className="flex flex-wrap gap-2">
                <Button type="submit" disabled={processing}>
                    {processing && <Spinner />}
                    {education ? 'Enregistrer' : 'Ajouter la formation'}
                </Button>
                {education && (
                    <Button type="button" variant="ghost" onClick={onDone}>
                        Annuler
                    </Button>
                )}
            </div>
        </form>
    );
}

export default function AdminEducations({
    educations,
    institutions,
    types,
}: Props) {
    const typeLabel = (value: string) =>
        types.find((t) => t.value === value)?.label ?? value;

    return (
        <>
            <Head title="Formations" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Portfolio"
                    description="Diplômes, formations et certifications du parcours."
                />
                <PortfolioAdminNav />

                <Panel id="liste" title={`Formations (${educations.length})`}>
                    {educations.length === 0 ? (
                        <p className="m-0 p-4 text-sm text-muted-foreground">
                            Aucune formation.
                        </p>
                    ) : (
                        <ul className="m-0 list-none p-0">
                            {educations.map((e) => (
                                <li
                                    key={e.id}
                                    className="border-b border-separator last:border-b-0"
                                >
                                    <EditableRow
                                        label={e.title}
                                        view={
                                            <div className="px-4 py-3">
                                                <div className="font-medium">
                                                    {e.title}
                                                    {e.speciality && (
                                                        <span className="font-normal text-muted-foreground">
                                                            {' '}
                                                            · {e.speciality}
                                                        </span>
                                                    )}
                                                    {e.status !==
                                                        'published' && (
                                                        <span className="ml-2 text-xs font-normal text-muted-foreground">
                                                            (brouillon)
                                                        </span>
                                                    )}
                                                </div>
                                                <div className="text-sm text-muted-foreground">
                                                    {typeLabel(e.type)}
                                                    {e.institution &&
                                                        ` · ${e.institution}`}
                                                </div>
                                                <div className="font-mono text-xs text-muted-foreground">
                                                    {e.period_label ??
                                                        e.start_date ??
                                                        'sans date'}{' '}
                                                    · position {e.position}
                                                </div>
                                            </div>
                                        }
                                        form={(done) => (
                                            <EducationForm
                                                education={e}
                                                institutions={institutions}
                                                types={types}
                                                onDone={done}
                                            />
                                        )}
                                        deleteHref={`/admin/portfolio/formations/${e.id}`}
                                        deleteTitle={`Supprimer « ${e.title} » ?`}
                                        deleteDescription="Elle disparaît du portfolio ; les missions qui y sont rattachées restent. Cette suppression est définitive."
                                    />
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>

                <Panel id="ajout" title="Nouvelle formation">
                    <EducationForm institutions={institutions} types={types} />
                </Panel>
            </div>
        </>
    );
}

AdminEducations.layout = {
    breadcrumbs: portfolioBreadcrumbs(
        'Formations',
        '/admin/portfolio/formations',
    ),
};
