import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, Check, ChevronDown, CircleCheck, FolderKanban, ListChecks, ReceiptText, Users } from 'lucide-react';

const workflowSteps = [
    { title: 'Clients', description: 'Share a project idea and the outcome you need.', icon: Users },
    { title: 'Projects', description: 'Review the scope and agree on a project price.', icon: FolderKanban },
    { title: 'Milestones', description: 'Break accepted work into clear stages.', icon: ListChecks },
    { title: 'Invoices', description: 'Bill for work and keep balances visible.', icon: ReceiptText },
    { title: 'Payments', description: 'Record payments and see what remains due.', icon: CircleCheck },
];

const features = [
    {
        title: 'Review project proposals',
        description: 'Clients can describe the work they need. Admins can review a proposed price and agree on the project before work begins.',
        icon: FolderKanban,
    },
    {
        title: 'Keep progress understandable',
        description: 'Use milestones to organize accepted work and completion updates to give clients a clear view of progress.',
        icon: ListChecks,
    },
    {
        title: 'Follow invoices and payments',
        description: 'Create invoices, track paid and remaining balances, and keep project billing details together.',
        icon: ReceiptText,
    },
];

const faqs = [
    {
        question: 'Who is Jaesir Freelancer for?',
        answer: 'It is designed for freelancers and their clients to keep project proposals, milestones, progress, invoices, and payment records in one shared workflow.',
    },
    {
        question: 'Is a client’s proposed project price final?',
        answer: 'No. A proposed price is a starting point for review. The administrator can accept or counter the proposal before the project is approved.',
    },
    {
        question: 'Does the app collect payments online?',
        answer: 'The app records payments and tracks invoice balances. Payment collection itself is handled outside the app; it does not provide an online card checkout.',
    },
    {
        question: 'How are tax settings applied?',
        answer: 'Administrators can configure the tax rate used for new invoices. Existing invoices keep the tax details saved when they were created.',
    },
];

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Freelance Project Management">
                <meta
                    name="description"
                    content="Manage freelance project proposals, milestones, progress, invoices, and payment records in one clear workflow."
                />
                <link
                    rel="canonical"
                    href="https://fpm-billing-systemservatos-production.up.railway.app/"
                />
                <meta property="og:type" content="website" />
                <meta
                    property="og:title"
                    content="Freelance Project Management - Jaesir Freelancer"
                />
                <meta
                    property="og:description"
                    content="Manage freelance project proposals, milestones, progress, invoices, and payment records in one clear workflow."
                />
                <meta
                    property="og:url"
                    content="https://fpm-billing-systemservatos-production.up.railway.app/"
                />
                <meta
                    property="og:image"
                    content="https://fpm-billing-systemservatos-production.up.railway.app/jaesir-freelancer-logo.png"
                />
                <meta name="twitter:card" content="summary_large_image" />
            </Head>
            <div className="min-h-screen bg-background text-foreground">
                <header className="border-b border-sidebar-border bg-sidebar text-sidebar-foreground">
                    <div className="mx-auto flex min-h-16 max-w-6xl items-center justify-between gap-3 px-4 py-3 sm:px-8">
                        <Link href={route('home')} className="flex min-w-0 items-center gap-2 font-semibold">
                            <AppLogoIcon className="size-8 shrink-0" themeAware />
                            <span className="truncate text-sm sm:text-base">Jaesir Freelancer</span>
                        </Link>
                        <nav aria-label="Account" className="flex shrink-0 items-center gap-1 sm:gap-3">
                            {auth.user ? (
                                <Button asChild size="sm">
                                    <Link href={route('dashboard')}>Dashboard</Link>
                                </Button>
                            ) : (
                                <>
                                    <Button asChild size="sm" variant="ghost" className="hidden sm:inline-flex">
                                        <Link href={route('login')}>Log in</Link>
                                    </Button>
                                    <Button asChild size="sm">
                                        <Link href={route('register')}>Get started</Link>
                                    </Button>
                                </>
                            )}
                        </nav>
                    </div>
                </header>

                <main>
                    <section className="mx-auto grid max-w-6xl items-center gap-10 px-4 py-12 sm:px-8 sm:py-16 lg:grid-cols-2 lg:gap-14 lg:py-20">
                        <div>
                            <p className="mb-4 text-sm font-semibold tracking-wide text-primary">A simpler freelance workflow</p>
                            <h1 className="max-w-xl text-4xl font-semibold tracking-tight text-balance sm:text-5xl lg:text-6xl">
                                From project idea to paid invoice.
                            </h1>
                            <p className="mt-5 max-w-xl text-base leading-7 text-muted-foreground sm:text-lg">
                                Keep client requests, project milestones, progress updates, invoices, and payment records connected in one place.
                            </p>
                            <div className="mt-8 flex flex-wrap items-center gap-3">
                                {auth.user ? (
                                    <Button asChild size="lg">
                                        <Link href={route('dashboard')}>
                                            Open dashboard <ArrowRight className="ml-2 size-4" />
                                        </Link>
                                    </Button>
                                ) : (
                                    <>
                                        <Button asChild size="lg">
                                            <Link href={route('register')}>
                                                Create your account <ArrowRight className="ml-2 size-4" />
                                            </Link>
                                        </Button>
                                        <Button asChild size="lg" variant="outline">
                                            <Link href={route('login')}>Log in</Link>
                                        </Button>
                                    </>
                                )}
                            </div>
                            <p className="mt-4 text-sm text-muted-foreground">
                                A shared workspace for freelancers and clients, with clear project and billing status.
                            </p>
                        </div>

                        <Card className="border-border/80 shadow-lg shadow-black/5">
                            <CardContent className="p-5 sm:p-7">
                                <div className="mb-6">
                                    <p className="text-sm font-medium text-muted-foreground">One connected workflow</p>
                                    <h2 className="mt-1 text-xl font-semibold">Keep every stage in view</h2>
                                </div>
                                <ol className="space-y-5">
                                    {workflowSteps.map((step, index) => {
                                        const Icon = step.icon;

                                        return (
                                            <li key={step.title} className="flex gap-4">
                                                <div className="relative flex w-10 shrink-0 justify-center">
                                                    {index < workflowSteps.length - 1 && (
                                                        <span aria-hidden="true" className="absolute top-10 h-8 w-px bg-border" />
                                                    )}
                                                    <span className="relative z-10 flex size-10 items-center justify-center rounded-full bg-primary/10 text-primary">
                                                        <Icon className="size-5" />
                                                    </span>
                                                </div>
                                                <div className="pt-0.5">
                                                    <h3 className="font-medium">{step.title}</h3>
                                                    <p className="mt-1 text-sm leading-6 text-muted-foreground">{step.description}</p>
                                                </div>
                                            </li>
                                        );
                                    })}
                                </ol>
                            </CardContent>
                        </Card>
                    </section>

                    <section id="features" className="border-y bg-muted/40">
                        <div className="mx-auto max-w-6xl px-4 py-14 sm:px-8 sm:py-16">
                            <div className="max-w-2xl">
                                <p className="text-sm font-semibold tracking-wide text-primary">Built around real project work</p>
                                <h2 className="mt-2 text-3xl font-semibold tracking-tight text-balance sm:text-4xl">
                                    The details freelancers and clients need to stay aligned.
                                </h2>
                            </div>
                            <div className="mt-8 grid gap-4 md:grid-cols-3">
                                {features.map((feature) => {
                                    const Icon = feature.icon;

                                    return (
                                        <Card key={feature.title} className="h-full bg-card">
                                            <CardContent className="p-5">
                                                <span className="flex size-10 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                                    <Icon className="size-5" />
                                                </span>
                                                <h3 className="mt-4 font-semibold">{feature.title}</h3>
                                                <p className="mt-2 text-sm leading-6 text-muted-foreground">{feature.description}</p>
                                            </CardContent>
                                        </Card>
                                    );
                                })}
                            </div>
                        </div>
                    </section>

                    <section id="how-it-works" className="mx-auto max-w-6xl px-4 py-14 sm:px-8 sm:py-16">
                        <div className="max-w-2xl">
                            <p className="text-sm font-semibold tracking-wide text-primary">Clear roles, shared visibility</p>
                            <h2 className="mt-2 text-3xl font-semibold tracking-tight text-balance sm:text-4xl">
                                Both sides know what happens next.
                            </h2>
                        </div>
                        <div className="mt-8 grid gap-4 md:grid-cols-2">
                            <Card>
                                <CardContent className="p-5 sm:p-6">
                                    <h3 className="flex items-center gap-2 font-semibold">
                                        <Users className="size-5 text-primary" /> For freelancers and admins
                                    </h3>
                                    <ul className="mt-4 space-y-3 text-sm leading-6 text-muted-foreground">
                                        <li className="flex gap-2"><Check className="mt-1 size-4 shrink-0 text-primary" /> Review client requests and proposed prices.</li>
                                        <li className="flex gap-2"><Check className="mt-1 size-4 shrink-0 text-primary" /> Accept projects, organize milestones, and update progress.</li>
                                        <li className="flex gap-2"><Check className="mt-1 size-4 shrink-0 text-primary" /> Issue invoices and record payments against balances.</li>
                                    </ul>
                                </CardContent>
                            </Card>
                            <Card>
                                <CardContent className="p-5 sm:p-6">
                                    <h3 className="flex items-center gap-2 font-semibold">
                                        <Users className="size-5 text-primary" /> For clients
                                    </h3>
                                    <ul className="mt-4 space-y-3 text-sm leading-6 text-muted-foreground">
                                        <li className="flex gap-2"><Check className="mt-1 size-4 shrink-0 text-primary" /> Describe a project and submit a proposed budget.</li>
                                        <li className="flex gap-2"><Check className="mt-1 size-4 shrink-0 text-primary" /> Follow accepted project progress and milestones.</li>
                                        <li className="flex gap-2"><Check className="mt-1 size-4 shrink-0 text-primary" /> Review invoices and see recorded payment status.</li>
                                    </ul>
                                </CardContent>
                            </Card>
                        </div>
                    </section>

                    <section id="faq" className="border-y bg-muted/40">
                        <div className="mx-auto max-w-3xl px-4 py-14 sm:px-8 sm:py-16">
                            <p className="text-sm font-semibold tracking-wide text-primary">Good to know</p>
                            <h2 className="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">Frequently asked questions</h2>
                            <div className="mt-6 divide-y divide-border border-y border-border">
                                {faqs.map((faq) => (
                                    <details key={faq.question} className="group py-4">
                                        <summary className="flex cursor-pointer list-none items-center justify-between gap-4 font-medium marker:hidden focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring">
                                            <span>{faq.question}</span>
                                            <ChevronDown className="size-4 shrink-0 text-muted-foreground transition-transform group-open:rotate-180" />
                                        </summary>
                                        <p className="mt-3 max-w-2xl text-sm leading-6 text-muted-foreground">{faq.answer}</p>
                                    </details>
                                ))}
                            </div>
                        </div>
                    </section>

                    <section className="mx-auto max-w-6xl px-4 py-12 sm:px-8 sm:py-16">
                        <div className="rounded-2xl bg-primary px-6 py-8 text-primary-foreground sm:px-10 sm:py-10">
                            <div className="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h2 className="text-2xl font-semibold text-balance sm:text-3xl">Ready to bring project work and billing together?</h2>
                                    <p className="mt-2 max-w-2xl text-sm leading-6 text-primary-foreground/80">
                                        Get started with a shared workflow for project requests, progress, invoices, and payment records.
                                    </p>
                                </div>
                                <Button asChild variant="secondary" className="shrink-0">
                                    <Link href={auth.user ? route('dashboard') : route('register')}>
                                        {auth.user ? 'Open dashboard' : 'Get started'} <ArrowRight className="ml-2 size-4" />
                                    </Link>
                                </Button>
                            </div>
                        </div>
                    </section>
                </main>

                <footer className="border-t bg-sidebar text-sidebar-foreground">
                    <div className="mx-auto flex max-w-6xl flex-col gap-3 px-4 py-6 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between sm:px-8">
                        <span>Jaesir Freelancer</span>
                        <nav aria-label="Footer" className="flex gap-5">
                            <a className="inline-flex min-h-6 items-center hover:text-foreground" href="#features">Features</a>
                            <a className="inline-flex min-h-6 items-center hover:text-foreground" href="#how-it-works">How it works</a>
                            <a className="inline-flex min-h-6 items-center hover:text-foreground" href="#faq">FAQ</a>
                        </nav>
                    </div>
                </footer>
            </div>
        </>
    );
}
