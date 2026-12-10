import { Head, useForm } from '@inertiajs/react';
import EditableRow, { Panel } from '@/components/admin/editable-row';
import Field, { controlClass } from '@/components/admin/field';
import PageHeader from '@/components/admin/page-header';
import PortfolioAdminNav, {
    portfolioBreadcrumbs,
} from '@/components/admin/portfolio-admin-nav';
import TagInput from '@/components/admin/tag-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';

type Skill = {
    id: number;
    skill_category_id: number;
    name: string;
    description: string | null;
    level: number | null;
    position: number;
    technologies: string[];
};

type Category = {
    id: number;
    name: string;
    description: string | null;
    position: number;
    skills: Skill[];
};

type Props = {
    categories: Category[];
    technology_suggestions: string[];
};

function CategoryForm({
    category,
    onDone,
}: {
    category?: Category;
    onDone?: () => void;
}) {
    const p = `cat-${category?.id ?? 'new'}`;
    const form = useForm({
        name: category?.name ?? '',
        description: category?.description ?? '',
        position: category ? String(category.position) : '',
    });
    const { data, setData, errors, processing } = form;

    return (
        <form
            className="grid gap-4 p-4"
            onSubmit={(event) => {
                event.preventDefault();
                const options = {
                    preserveScroll: true,
                    errorBag: 'category',
                    onSuccess: () => (category ? onDone?.() : form.reset()),
                };

                if (category) {
                    form.put(
                        `/admin/portfolio/competences/categories/${category.id}`,
                        options,
                    );
                } else {
                    form.post(
                        '/admin/portfolio/competences/categories',
                        options,
                    );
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
                <Field
                    id={`${p}-description`}
                    label="Description"
                    error={errors.description}
                >
                    <Input
                        id={`${p}-description`}
                        value={data.description}
                        onChange={(e) => setData('description', e.target.value)}
                        maxLength={1000}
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
                    {category ? 'Enregistrer' : 'Ajouter la catégorie'}
                </Button>
                {category && (
                    <Button type="button" variant="ghost" onClick={onDone}>
                        Annuler
                    </Button>
                )}
            </div>
        </form>
    );
}

function SkillForm({
    categoryId,
    skill,
    suggestions,
    onDone,
}: {
    categoryId: number;
    skill?: Skill;
    suggestions: string[];
    onDone?: () => void;
}) {
    const p = `skill-${skill?.id ?? `new-${categoryId}`}`;
    const form = useForm({
        skill_category_id: categoryId,
        name: skill?.name ?? '',
        description: skill?.description ?? '',
        level: skill?.level ? String(skill.level) : '',
        position: skill ? String(skill.position) : '',
        technologies: skill?.technologies ?? [],
    });
    const { data, setData, errors, processing } = form;
    const errorFor = (prefix: string) =>
        Object.entries(errors).find(([k]) => k.startsWith(prefix))?.[1];

    return (
        <form
            className="grid gap-4 p-4"
            onSubmit={(event) => {
                event.preventDefault();
                form.transform((values) => ({
                    ...values,
                    level: values.level === '' ? null : Number(values.level),
                }));
                const options = {
                    preserveScroll: true,
                    errorBag: `skill-${categoryId}`,
                    onSuccess: () => (skill ? onDone?.() : form.reset()),
                };

                if (skill) {
                    form.put(
                        `/admin/portfolio/competences/${skill.id}`,
                        options,
                    );
                } else {
                    form.post('/admin/portfolio/competences', options);
                }
            }}
        >
            <div className="grid items-start gap-4 md:grid-cols-3">
                <Field id={`${p}-name`} label="Compétence" error={errors.name}>
                    <Input
                        id={`${p}-name`}
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        required
                        maxLength={255}
                    />
                </Field>
                <Field
                    id={`${p}-description`}
                    className="md:col-span-2"
                    label="Description"
                    error={errors.description}
                >
                    <Input
                        id={`${p}-description`}
                        value={data.description}
                        onChange={(e) => setData('description', e.target.value)}
                        maxLength={1000}
                    />
                </Field>
            </div>
            <div className="grid items-start gap-4 md:grid-cols-3">
                <Field
                    id={`${p}-level`}
                    label="Niveau"
                    error={errors.level}
                    hint="Facultatif : rien n’est affiché sans niveau."
                >
                    <select
                        id={`${p}-level`}
                        value={data.level}
                        onChange={(e) => setData('level', e.target.value)}
                        className={controlClass}
                    >
                        <option value="">Non affiché</option>
                        {[1, 2, 3, 4, 5].map((n) => (
                            <option key={n} value={String(n)}>
                                {n} / 5
                            </option>
                        ))}
                    </select>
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
                    id={`${p}-technologies`}
                    label="Technologies"
                    error={errorFor('technologies')}
                >
                    <TagInput
                        id={`${p}-technologies`}
                        value={data.technologies}
                        onChange={(tags) => setData('technologies', tags)}
                        suggestions={suggestions}
                        invalid={Boolean(errorFor('technologies'))}
                    />
                </Field>
            </div>
            <div className="flex flex-wrap gap-2">
                <Button type="submit" disabled={processing}>
                    {processing && <Spinner />}
                    {skill ? 'Enregistrer' : 'Ajouter la compétence'}
                </Button>
                {skill && (
                    <Button type="button" variant="ghost" onClick={onDone}>
                        Annuler
                    </Button>
                )}
            </div>
        </form>
    );
}

export default function AdminSkills({
    categories,
    technology_suggestions,
}: Props) {
    return (
        <>
            <Head title="Compétences" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Portfolio"
                    description="Compétences affichées sur le portfolio, rangées par catégorie. Le référentiel du BTS SIO reste en lecture seule."
                />
                <PortfolioAdminNav />

                {categories.map((c) => (
                    <section
                        key={c.id}
                        aria-labelledby={`cat-${c.id}`}
                        className="overflow-hidden rounded-xl border border-border bg-card"
                    >
                        <div className="border-b border-separator">
                            <EditableRow
                                label={`la catégorie ${c.name}`}
                                view={
                                    <div className="px-4 py-3">
                                        <h2
                                            id={`cat-${c.id}`}
                                            className="m-0 font-sans text-sm font-medium"
                                        >
                                            {c.name}
                                            <span className="font-normal text-muted-foreground">
                                                {' '}
                                                · position {c.position}
                                            </span>
                                        </h2>
                                        {c.description && (
                                            <p className="m-0 text-sm text-muted-foreground">
                                                {c.description}
                                            </p>
                                        )}
                                    </div>
                                }
                                form={(done) => (
                                    <CategoryForm category={c} onDone={done} />
                                )}
                                deleteHref={`/admin/portfolio/competences/categories/${c.id}`}
                                deleteTitle={`Supprimer la catégorie « ${c.name} » ?`}
                                deleteDescription={
                                    c.skills.length > 0
                                        ? `Ses ${c.skills.length} compétences sont supprimées avec elle. Cette suppression est définitive.`
                                        : 'Cette suppression est définitive.'
                                }
                            />
                        </div>
                        {c.skills.length > 0 && (
                            <ul className="m-0 list-none border-b border-separator p-0">
                                {c.skills.map((s) => (
                                    <li
                                        key={s.id}
                                        className="border-b border-separator last:border-b-0"
                                    >
                                        <EditableRow
                                            label={s.name}
                                            view={
                                                <div className="px-4 py-3">
                                                    <div className="font-medium">
                                                        {s.name}
                                                        <span className="ml-2 font-mono text-xs font-normal text-muted-foreground">
                                                            {s.level
                                                                ? `niveau ${s.level}/5`
                                                                : 'sans niveau'}
                                                        </span>
                                                    </div>
                                                    {s.description && (
                                                        <div className="text-sm text-muted-foreground">
                                                            {s.description}
                                                        </div>
                                                    )}
                                                    {s.technologies.length >
                                                        0 && (
                                                        <div className="text-xs text-muted-foreground">
                                                            {s.technologies.join(
                                                                ', ',
                                                            )}
                                                        </div>
                                                    )}
                                                </div>
                                            }
                                            form={(done) => (
                                                <SkillForm
                                                    categoryId={c.id}
                                                    skill={s}
                                                    suggestions={
                                                        technology_suggestions
                                                    }
                                                    onDone={done}
                                                />
                                            )}
                                            deleteHref={`/admin/portfolio/competences/${s.id}`}
                                            deleteTitle={`Supprimer « ${s.name} » ?`}
                                            deleteDescription="Cette suppression est définitive."
                                        />
                                    </li>
                                ))}
                            </ul>
                        )}
                        <h3 className="m-0 px-4 pt-4 font-sans text-sm font-medium text-muted-foreground">
                            Ajouter une compétence à « {c.name} »
                        </h3>
                        <SkillForm
                            categoryId={c.id}
                            suggestions={technology_suggestions}
                        />
                    </section>
                ))}

                <Panel id="ajout-categorie" title="Nouvelle catégorie">
                    {categories.length === 0 && (
                        <p className="m-0 px-4 pt-4 pb-0 text-sm text-muted-foreground">
                            Aucune catégorie pour l’instant : crée-en une pour y
                            ajouter des compétences.
                        </p>
                    )}
                    <CategoryForm />
                </Panel>
            </div>
        </>
    );
}

AdminSkills.layout = {
    breadcrumbs: portfolioBreadcrumbs(
        'Compétences',
        '/admin/portfolio/competences',
    ),
};
