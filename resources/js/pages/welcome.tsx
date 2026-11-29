import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, CircleCheck, FolderKanban, ReceiptText, Users } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import AppLogoIcon from '@/components/app-logo-icon';

const steps = [
    { label: 'Clients', description: 'Keep customer details organized.', icon: Users },
    { label: 'Projects', description: 'Plan work around each client.', icon: FolderKanban },
    { label: 'Invoices', description: 'Turn completed work into billing.', icon: ReceiptText },
    { label: 'Payments', description: 'Track collection to completion.', icon: CircleCheck },
];

export default function Welcome() {
    const { auth } = usePage<SharedData>().props;

    return (
        <>
            <Head title="Home" />
            <main className="flex min-h-screen flex-col overflow-hidden bg-background">
                <header className="bg-[#1C2541] text-[#F5F5F0]">
                    <div className="mx-auto flex max-w-6xl items-center justify-between px-5 py-5 sm:px-8">
                    <Link href="/" className="flex items-center gap-3 font-semibold tracking-tight">
                        <AppLogoIcon className="size-10" lightOnDark />
                        Jaesir Freelancer
                    </Link>
                    <div className="flex items-center gap-2">
                        {auth.user ? (
                            <Button asChild>
                                <Link href={route('dashboard')}>Open dashboard</Link>
                            </Button>
                        ) : (
                            <>
                                <Button variant="ghost" className="text-[#F5F5F0] hover:bg-[#3A506B] hover:text-[#F5F5F0]" asChild>
                                    <Link href={route('login')}>Log in</Link>
                                </Button>
                                <Button asChild>
                                    <Link href={route('register')}>Get started</Link>
                                </Button>
                            </>
                        )}
                    </div>
                    </div>
                </header>

                <div className="mx-auto grid w-full max-w-6xl flex-1 gap-12 px-5 py-16 sm:px-8 lg:grid-cols-[1fr_0.95fr] lg:items-center lg:py-24">
                    <section>
                        <Badge variant="outline" className="mb-6 border-secondary/40 bg-card px-3 py-1 text-secondary">
                            Project and billing workflow
                        </Badge>
                        <h1 className="max-w-xl text-5xl font-semibold tracking-tight sm:text-6xl">
                            From project work to <span className="text-primary">paid invoice.</span>
                        </h1>
                        <p className="mt-6 max-w-xl text-lg leading-8 text-muted-foreground">
                            A clear workspace for managing clients, projects, milestones, invoices, and payments in one connected billing flow.
                        </p>
                        <div className="mt-8 flex flex-wrap gap-3">
                            <Button size="lg" asChild>
                                <Link href={auth.user ? route('dashboard') : route('register')}>
                                    {auth.user ? 'View dashboard' : 'Create your account'}
                                    <ArrowRight className="size-4" />
                                </Link>
                            </Button>
                            {!auth.user && (
                                <Button size="lg" variant="outline" asChild>
                                    <Link href={route('login')}>Log in</Link>
                                </Button>
                            )}
                        </div>
                    </section>

                    <Card className="relative border-border shadow-xl shadow-[#1C2541]/5">
                        <CardContent className="p-5 sm:p-7">
                            <div className="grid gap-3">
                                {steps.map(({ label, description, icon: Icon }, index) => (
                                    <div key={label}>
                                        <div className="flex items-center gap-4 rounded-xl border bg-card p-4 shadow-sm">
                                            <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-secondary/10 text-secondary">
                                                <Icon className="size-5" />
                                            </span>
                                            <div className="min-w-0 flex-1">
                                                <p className="font-semibold">{label}</p>
                                                <p className="mt-1 text-sm text-muted-foreground">{description}</p>
                                            </div>
                                            <Badge variant="outline" className="rounded-full border-secondary/30 px-2.5 text-secondary">
                                                {index + 1}
                                            </Badge>
                                        </div>
                                        {index < steps.length - 1 && (
                                            <div className="mx-auto h-3 w-px bg-secondary/30" />
                                        )}
                                    </div>
                                ))}
                            </div>
                        </CardContent>
                    </Card>
                </div>
                <footer className="bg-[#1C2541] px-5 py-4 text-center text-xs text-[#F5F5F0]/75 sm:px-8">
                    Jaesir Freelancer · Client and project billing
                </footer>
            </main>
        </>
    );
}
