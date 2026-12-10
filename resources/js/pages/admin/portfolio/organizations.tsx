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

type Row = {
    id: number;
    name: string;
    slug: string | null;
    city: string | null;
    url: string | null;
    description: string | null;
    usage_count: number;
};

type Kind = 'organisations' | 'etablissements';

type Props = {
    organizations: Row[];
    institutions: Row[];
};

function OrganismForm({
    kind,
    row,
    onDone,
}: {
    kind: Kind;
    row?: Row;
    onDone?: () => void;
}) {
    const isOrg = kind === 'organisations';
    const p = `${kind}-${row?.id ?? 'new'}`;
    const form = useForm({
        name: row?.name ?? '',
        city: row?.city ?? '',
        url: row?.url ?? '',
        slug: row?.slug ?? '',
        description: row?.description ?? '',
    });
    const { data, setData, errors, processing } = form;
    const base = `/admin/portfolio/organismes/${kind}`;

    return (
        <form
            className="grid gap-4 p-4"
            onSubmit={(event) => {
                event.preventDefault();
                form.transform((values) =>
                    isOrg
                        ? values
                        : {
                              name: values.name,
                              city: values.city,
                              url: values.url,
                          },
                );
                const options = {
                    preserveScroll: true,
                    errorBag: kind,
                    onSuccess: () => (row ? onDone?.() : form.reset()),
                };

                if (row) {
                    form.put(`${base}/${row.id}`, options);
                } else {
                    form.post(base, options);
                }
            }}
        >
            <div className="grid items-start gap-4 md:grid-cols-3">
                <Field id={`${p}-name`} label="Nom" error={errors.name}>
                    <Input
                        id={`${p}-name`}
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        required
                        maxLength={255}
                    />
                </Field>
                <Field id={`${p}-city`} label="Ville" error={errors.city}>
                    <Input
                        id={`${p}-city`}
                        value={data.city}
                        onChange={(e) => setData('city', e.target.value)}
                        maxLength={255}
                    />
                </Field>
                <Field id={`${p}-url`} label="Site web" error={errors.url}>
                    <Input
                        id={`${p}-url`}
                        type="url"
                        placeholder="https://"
                        value={data.url}
                        onChange={(e) => setData('url', e.target.value)}
                        maxLength={255}
                    />
                </Field>
            </div>
            {isOrg && (
                <div className="grid items-start gap-4 md:grid-cols-3">
                    <Field
                        id={`${p}-description`}
                        className="md:col-span-2"
                        label="Description"
                        error={errors.description}
                        hint="Reprise sur les expériences qui n’ont pas leur propre description."
                    >
                        <textarea
                            id={`${p}-description`}
                            rows={3}
                            maxLength={5000}
                            value={data.description}
                            onChange={(e) =>
                                setData('description', e.target.value)
                            }
                            className={controlClass}
                        />
                    </Field>
                    <Field
                        id={`${p}-slug`}
                        label="Identifiant"
                        error={errors.slug}
                        hint={
                            row ? undefined : 'Vide : calculé à partir du nom.'
                        }
                    >
                        <Input
                            id={`${p}-slug`}
                            value={data.slug}
                            onChange={(e) => setData('slug', e.target.value)}
                            className="font-mono"
                        />
                    </Field>
                </div>
            )}
            <div className="flex flex-wrap gap-2">
                <Button type="submit" disabled={processing}>
                    {processing && <Spinner />}
                    {row
                        ? 'Enregistrer'
                        : isOrg
                          ? 'Ajouter l’organisation'
                          : 'Ajouter l’établissement'}
                </Button>
                {row && (
                    <Button type="button" variant="ghost" onClick={onDone}>
                        Annuler
                    </Button>
                )}
            </div>
        </form>
    );
}

function OrganismList({
    kind,
    rows,
    title,
    usage,
}: {
    kind: Kind;
    rows: Row[];
    title: string;
    usage: (count: number) => string;
}) {
    const isOrg = kind === 'organisations';

    return (
        <Panel id={`liste-${kind}`} title={`${title} (${rows.length})`}>
            {rows.length > 0 && (
                <ul className="m-0 list-none border-b border-separator p-0">
                    {rows.map((r) => (
                        <li
                            key={r.id}
                            className="border-b border-separator last:border-b-0"
                        >
                            <EditableRow
                                label={r.name}
                                view={
                                    <div className="px-4 py-3">
                                        <div className="font-medium">
                                            {r.name}
                                        </div>
                                        <div className="text-sm text-muted-foreground">
                                            {[r.city, r.url]
                                                .filter(Boolean)
                                                .join(' · ') ||
                                                'Sans ville ni site'}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {usage(r.usage_count)}
                                        </div>
                                    </div>
                                }
                                form={(done) => (
                                    <OrganismForm
                                        kind={kind}
                                        row={r}
                                        onDone={done}
                                    />
                                )}
                                deleteHref={`/admin/portfolio/organismes/${kind}/${r.id}`}
                                deleteTitle={`Supprimer « ${r.name} » ?`}
                                deleteDescription={
                                    isOrg
                                        ? r.usage_count > 0
                                            ? 'Elle est liée à une expérience : la suppression sera refusée tant que ce lien existe.'
                                            : 'Cette suppression est définitive.'
                                        : r.usage_count > 0
                                          ? 'Ses formations restent, sans établissement. Cette suppression est définitive.'
                                          : 'Cette suppression est définitive.'
                                }
                            />
                        </li>
                    ))}
                </ul>
            )}
            <h3 className="m-0 px-4 pt-4 font-sans text-sm font-medium text-muted-foreground">
                {isOrg
                    ? 'Ajouter une organisation'
                    : 'Ajouter un établissement'}
            </h3>
            <OrganismForm kind={kind} />
        </Panel>
    );
}

export default function AdminOrganizations({
    organizations,
    institutions,
}: Props) {
    const plural = (n: number, word: string) =>
        `${n} ${word}${n > 1 ? 's' : ''}`;

    return (
        <>
            <Head title="Organismes" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Portfolio"
                    description="Structures d’accueil des expériences et établissements de formation."
                />
                <PortfolioAdminNav />

                <OrganismList
                    kind="organisations"
                    rows={organizations}
                    title="Organisations"
                    usage={(n) => plural(n, 'expérience')}
                />
                <OrganismList
                    kind="etablissements"
                    rows={institutions}
                    title="Établissements de formation"
                    usage={(n) => plural(n, 'formation')}
                />
            </div>
        </>
    );
}

AdminOrganizations.layout = {
    breadcrumbs: portfolioBreadcrumbs(
        'Organismes',
        '/admin/portfolio/organismes',
    ),
};
