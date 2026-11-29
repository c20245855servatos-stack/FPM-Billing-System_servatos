import { Head, Link, useForm, usePage } from '@inertiajs/react';
import * as React from 'react';
import { ArrowLeft, ArrowRight, Check, FolderKanban, Sparkles } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type SharedData } from '@/types';

type Client = {
    id: number;
    company_name: string;
};

type ProjectForm = {
    name: string;
    price: string;
    deadline: string;
    default_tax_rate: string;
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

export default function CreateProject({ clients }: { clients: Client[] }) {
    const { data, setData, post, processing, errors } = useForm<ProjectForm>({
        name: '',
        price: '',
        deadline: '',
        default_tax_rate: '12',
    });
    const { flash } = usePage<SharedData & { flash: { success?: string } }>().props;

    const submit = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/projects', {
            onSuccess: () => {
                setData('name', '');
                setData('price', '');
                setData('deadline', '');
                setData('default_tax_rate', '12');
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
                            <AppLogoIcon className="size-9" lightOnDark />
                            <span>Jaesir Freelancer</span>
                        </Link>
                        <span className="hidden text-sm text-sidebar-foreground/75 sm:inline">Project workspace</span>
                    </div>
                </header>

                <div className="mx-auto grid max-w-6xl gap-10 px-5 py-10 sm:px-8 sm:py-14 lg:grid-cols-[minmax(0,1fr)_minmax(420px,0.9fr)] lg:items-center lg:gap-16 lg:py-20">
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
                                    {!errors.deadline && (
                                        <p className="text-xs text-muted-foreground"></p>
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
