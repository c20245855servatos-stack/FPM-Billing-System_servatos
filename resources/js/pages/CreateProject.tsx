import { Head, Link, useForm, usePage } from '@inertiajs/react';
import * as React from 'react';
import { ArrowLeft, ArrowRight, Check, FolderKanban, Search, Sparkles } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { serviceIdeaCategories, type ServiceIdea } from '@/data/service-ideas';
import { type SharedData } from '@/types';

type Client = {
    id: number;
    company_name: string;
};

type ProjectForm = {
    name: string;
    description: string;
    price: string;
    deadline: string;
};

function dateInputValue(date: Date): string {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

const today = dateInputValue(new Date());
const deadlineMaximum = (() => {
    const date = new Date();
    date.setFullYear(date.getFullYear() + 2);
    return dateInputValue(date);
})();

const serviceIdeas = serviceIdeaCategories.flatMap((category) => category.ideas);

export default function CreateProject({ clients }: { clients: Client[] }) {
    const { data, setData, post, processing, errors } = useForm<ProjectForm>({
        name: '',
        description: '',
        price: '',
        deadline: '',
    });
    const [selectedIdea, setSelectedIdea] = React.useState<ServiceIdea | null>(null);
    const [ideasOpen, setIdeasOpen] = React.useState(false);
    const [ideaSearch, setIdeaSearch] = React.useState('');
    const { flash } = usePage<SharedData & { flash: { success?: string } }>().props;
    const normalizedIdeaSearch = ideaSearch.trim().toLocaleLowerCase();
    const visibleIdeaCategories = serviceIdeaCategories
        .map((category) => ({
            ...category,
            ideas: category.ideas.filter((idea) =>
                `${idea.name} ${category.label} ${idea.priceLabel}`.toLocaleLowerCase().includes(normalizedIdeaSearch),
            ),
        }))
        .filter((category) => category.ideas.length > 0);

    const chooseIdea = (idea: ServiceIdea) => {
        setSelectedIdea(idea);
        setData('name', idea.name);
        setData('price', idea.suggestedAmount === undefined ? '' : String(idea.suggestedAmount));
        setIdeaSearch('');
        setIdeasOpen(false);
    };

    const submit = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/projects', {
            onSuccess: () => {
                setData('name', '');
                setData('description', '');
                setData('price', '');
                setData('deadline', '');
                setSelectedIdea(null);
                setIdeaSearch('');
            },
        });
    };

    return (
        <>
            <Head title="Create project" />
            <main className="min-h-screen bg-background">
                <header className="border-b border-sidebar-border bg-sidebar text-sidebar-foreground">
                    <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-5 sm:px-8">
                        <Link href="/" className="flex items-center gap-2.5 font-semibold tracking-tight">
                            <AppLogoIcon className="size-9" themeAware />
                            <span>Jaesir Freelancer</span>
                        </Link>
                        <span className="hidden text-sm text-sidebar-foreground/75 sm:inline">Project workspace</span>
                    </div>
                </header>

                <div className="mx-auto grid max-w-6xl gap-10 px-5 py-10 sm:px-8 sm:py-14 lg:grid-cols-[minmax(0,1fr)_minmax(420px,0.9fr)] lg:items-start lg:gap-16 lg:py-20">
                    <section className="max-w-xl">
                        <Link
                            href="/dashboard"
                            className="mb-9 inline-flex items-center gap-2 text-sm font-medium text-muted-foreground transition-colors hover:text-foreground"
                        >
                            <ArrowLeft className="size-4" />
                            Back to dashboard
                        </Link>

                        <div className="mb-5 flex size-12 items-center justify-center rounded-2xl bg-secondary/10 text-secondary ring-8 ring-secondary/5">
                            <FolderKanban className="size-6" />
                        </div>
                        <p className="mb-3 text-sm font-semibold uppercase tracking-[0.18em] text-primary">Projects</p>
                        <h1 className="text-4xl font-semibold tracking-tight sm:text-5xl">Give your next project a home.</h1>
                        <p className="mt-5 max-w-lg text-lg leading-8 text-muted-foreground">
                            Create a project for your company and keep its billing details organized as your work grows.
                        </p>

                        <div className="mt-10 space-y-5">
                            <div className="flex gap-4">
                                <span className="flex size-9 shrink-0 items-center justify-center rounded-full border bg-background text-sm font-semibold">1</span>
                                <div>
                                    <p className="font-medium">Name the project</p>
                                    <p className="mt-1 text-sm text-muted-foreground">Choose a clear name your team will recognize.</p>
                                </div>
                            </div>
                            <div className="flex gap-4">
                                <span className="flex size-9 shrink-0 items-center justify-center rounded-full border bg-background text-sm font-semibold">2</span>
                                <div>
                                    <p className="font-medium">Set your project price</p>
                                    <p className="mt-1 text-sm text-muted-foreground">Your project will be linked to your client account.</p>
                                </div>
                            </div>
                        </div>

                        <div className="mt-10 inline-flex items-center gap-2 rounded-full border bg-background px-3.5 py-2 text-sm text-muted-foreground">
                            <Sparkles className="size-4 text-secondary" />
                            Simple setup, ready for billing
                        </div>
                    </section>

                    <Card className="w-full border-border/70 shadow-xl shadow-black/[0.04]">
                        <CardHeader className="space-y-3 pb-5">
                            <div className="flex size-11 items-center justify-center rounded-xl bg-muted">
                                <FolderKanban className="size-5" />
                            </div>
                            <div>
                                <CardTitle className="text-2xl">Create a project</CardTitle>
                                <CardDescription className="mt-2">Add the project details to get started.</CardDescription>
                            </div>
                        </CardHeader>
                        <CardContent>
                            {flash.success && (
                                <div className="mb-5 rounded-lg border border-secondary/40 bg-secondary/10 px-4 py-3 text-sm font-medium text-foreground dark:border-secondary/30 dark:bg-secondary/20">
                                    {flash.success}
                                </div>
                            )}
                            <form onSubmit={submit} className="space-y-6">
                                <div className="space-y-2">
                                    <Label htmlFor="service-idea">Need an idea?</Label>
                                    <Button
                                        id="service-idea"
                                        type="button"
                                        variant="outline"
                                        aria-haspopup="dialog"
                                        className="h-11 w-full justify-between font-normal"
                                        onClick={() => setIdeasOpen(true)}
                                    >
                                        <span className="truncate text-left">
                                            {selectedIdea
                                                ? `${selectedIdea.name} — ${selectedIdea.priceLabel}`
                                                : 'Search project and service ideas'}
                                        </span>
                                        <Search className="ml-2 size-4 shrink-0 text-muted-foreground" />
                                    </Button>
                                    <Dialog
                                        open={ideasOpen}
                                        onOpenChange={(open) => {
                                            setIdeasOpen(open);
                                            if (open) setIdeaSearch('');
                                        }}
                                    >
                                        <DialogContent className="max-w-2xl gap-0 overflow-hidden p-0">
                                            <DialogHeader className="border-b px-6 py-5 pr-12">
                                                <DialogTitle>Choose a project idea</DialogTitle>
                                                <DialogDescription>
                                                    Search the catalog or browse by category. Prices are examples, not fixed quotes.
                                                </DialogDescription>
                                            </DialogHeader>
                                            <div className="border-b px-6 py-4">
                                                <div className="relative">
                                                    <Search className="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                                                    <Input
                                                        autoFocus
                                                        value={ideaSearch}
                                                        onChange={(event) => setIdeaSearch(event.target.value)}
                                                        placeholder={`Search ${serviceIdeas.length} ideas by name, category, or price`}
                                                        className="pl-9"
                                                        aria-label="Search project ideas"
                                                    />
                                                </div>
                                            </div>
                                            <div className="max-h-[55vh] overflow-y-auto px-4 py-3">
                                                {visibleIdeaCategories.length === 0 ? (
                                                    <p className="px-2 py-10 text-center text-sm text-muted-foreground">
                                                        No ideas match that search. Try another word or describe your own project.
                                                    </p>
                                                ) : (
                                                    visibleIdeaCategories.map((category) => (
                                                        <section key={category.label} className="mb-4 last:mb-0">
                                                            <h3 className="sticky top-0 z-10 bg-background px-2 py-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                                                {category.label}
                                                            </h3>
                                                            <div className="space-y-1">
                                                                {category.ideas.map((idea) => (
                                                                    <button
                                                                        key={idea.id}
                                                                        type="button"
                                                                        aria-pressed={selectedIdea?.id === idea.id}
                                                                        onClick={() => chooseIdea(idea)}
                                                                        className="flex w-full items-center justify-between gap-4 rounded-md px-3 py-2.5 text-left text-sm transition-colors hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                                                    >
                                                                        <span className="min-w-0">
                                                                            <span className="block font-medium">{idea.name}</span>
                                                                            <span className="mt-0.5 block text-xs text-muted-foreground">
                                                                                {idea.priceLabel}
                                                                            </span>
                                                                        </span>
                                                                        {selectedIdea?.id === idea.id && (
                                                                            <Check className="size-4 shrink-0 text-primary" aria-hidden="true" />
                                                                        )}
                                                                    </button>
                                                                ))}
                                                            </div>
                                                        </section>
                                                    ))
                                                )}
                                            </div>
                                        </DialogContent>
                                    </Dialog>
                                    <p className="text-xs text-muted-foreground">
                                        Pick a starting point or leave it blank to describe something different.
                                    </p>
                                    {selectedIdea && (
                                        <div className="flex items-start justify-between gap-3 rounded-md bg-muted/50 px-3 py-2">
                                            <p className="text-xs text-muted-foreground">
                                                {selectedIdea.suggestedAmount !== undefined
                                                    ? `Suggested starting price: ${selectedIdea.priceLabel}. You can change the name and price before submitting.`
                                                    : `${selectedIdea.priceLabel} is a recurring or hourly example; enter a one-time project price below if needed.`}
                                                {' '}Final scope and pricing will be agreed with the administrator.
                                            </p>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                className="h-7 shrink-0 px-2"
                                                onClick={() => setSelectedIdea(null)}
                                            >
                                                Clear idea
                                            </Button>
                                        </div>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="name">Project name</Label>
                                    <Input
                                        id="name"
                                        value={data.name}
                                        onChange={(event) => setData('name', event.target.value)}
                                        placeholder="e.g. Website redesign"
                                        aria-invalid={Boolean(errors.name)}
                                        aria-describedby={errors.name ? 'name-error' : 'name-help'}
                                        autoComplete="off"
                                        className="h-11"
                                    />
                                    {errors.name ? (
                                        <p id="name-error" className="text-sm font-medium text-destructive">
                                            {errors.name}
                                        </p>
                                    ) : (
                                        <p id="name-help" className="text-xs text-muted-foreground">Use at least 2 characters.</p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="description">Project description</Label>
                                    <Textarea
                                        id="description"
                                        value={data.description}
                                        onChange={(event) => setData('description', event.target.value)}
                                        placeholder="Describe the project scope, goals, or deliverables."
                                        maxLength={1000}
                                        rows={4}
                                        aria-invalid={Boolean(errors.description)}
                                        aria-describedby={errors.description ? 'description-error' : 'description-help'}
                                    />
                                    {errors.description ? (
                                        <p id="description-error" className="text-sm font-medium text-destructive">
                                            {errors.description}
                                        </p>
                                    ) : (
                                        <p id="description-help" className="text-xs text-muted-foreground">
                                            Optional. Add project scope, goals, or deliverables for the administrator, up to 1000 characters.
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="price">Project price</Label>
                                    <div className="relative">
                                        <span className="absolute inset-y-0 left-3 flex items-center text-sm text-muted-foreground">₱</span>
                                        <Input
                                            id="price"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            value={data.price}
                                            onChange={(event) => {
                                                const val = event.target.value;
                                                if (val.includes('.') && val.split('.')[1].length > 2) return;
                                                setData('price', val);
                                            }}
                                            onKeyDown={(event) => {
                                                const val = data.price;
                                                if (
                                                    val.includes('.') &&
                                                    val.split('.')[1].length >= 2 &&
                                                    /^\d$/.test(event.key) &&
                                                    !event.ctrlKey && !event.metaKey &&
                                                    event.key !== 'Backspace' && event.key !== 'Delete' &&
                                                    event.key !== 'ArrowLeft' && event.key !== 'ArrowRight' &&
                                                    event.key !== 'Tab'
                                                ) {
                                                    event.preventDefault();
                                                }
                                            }}
                                            placeholder="0.00"
                                            aria-invalid={Boolean(errors.price)}
                                            className="h-11 pl-8"
                                        />
                                    </div>
                                    {errors.price && (
                                        <p className="text-sm font-medium text-destructive">{errors.price}</p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="client_account">Client account</Label>
                                    <Input id="client_account" value={clients[0]?.company_name ?? 'No client account found'} disabled className="h-11" />
                                    {clients.length === 0 && (
                                        <p className="text-sm text-destructive">Your login email is not linked to a client account. Contact your administrator to set it up.</p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="deadline">Project deadline</Label>
                                    <Input
                                        id="deadline"
                                        type="date"
                                        min={today}
                                        max={deadlineMaximum}
                                        value={data.deadline}
                                        onChange={(event) => setData('deadline', event.target.value)}
                                        aria-invalid={Boolean(errors.deadline)}
                                        className="h-11"
                                    />
                                    {errors.deadline && (
                                        <p className="text-sm font-medium text-destructive">{errors.deadline}</p>
                                    )}
                                </div>

                                <div className="rounded-lg border bg-muted/40 p-4">
                                    <div className="flex gap-3">
                                        <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-background text-secondary">
                                            <Check className="size-4" />
                                        </span>
                                        <p className="text-sm leading-6 text-muted-foreground">
                                            Your project will be linked to your client account, keeping billing details together.
                                        </p>
                                    </div>
                                </div>

                                <Button type="submit" disabled={processing || clients.length === 0} className="h-11 w-full">
                                    {processing ? 'Creating project…' : 'Create project'}
                                    {!processing && <ArrowRight className="size-4" />}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                </div>
            </main>
        </>
    );
}
