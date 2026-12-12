import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';
import { Building2, Mail } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableFooter, TableHead, TableHeader, TableRow } from '@/components/ui/table';

type Billing = {
    subtotal:  number;
    tax:       number;
    total_due: number;
    paid:      number;
    balance:   number;
};

type Client = {
    id: number;
    company_name: string;
    email: string;
    projects_count: number;
    billing: Billing;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Clients', href: '/clients' }];

const currency = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'PHP' });

export default function Clients({ clients }: { clients: Client[] }) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Clients" />
            <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 bg-background p-4 md:p-8">

                {/* ── Header ── */}
                <div>
                    <h1 className="text-3xl font-semibold tracking-tight">Clients</h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Client accounts and their current billing totals.
                    </p>
                </div>

                {/* ── Table ── */}
                <Card className="overflow-hidden">
                    <CardContent className="p-0">
                    {clients.length === 0 ? (
                        <div className="flex flex-col items-center gap-3 px-6 py-16 text-center">
                            <span className="flex size-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                <Building2 className="size-5" />
                            </span>
                            <p className="font-medium">No clients yet</p>
                            <p className="text-sm text-muted-foreground">Client accounts will appear here once created.</p>
                        </div>
                    ) : (
                        <Table className="min-w-[800px]">
                            <TableHeader>
                                <TableRow className="bg-muted/40 hover:bg-muted/40">
                                    <TableHead>Client</TableHead>
                                    <TableHead className="text-center">Projects</TableHead>
                                    <TableHead className="text-right">Subtotal</TableHead>
                                    <TableHead className="text-right">Tax</TableHead>
                                    <TableHead className="text-right">Total due</TableHead>
                                    <TableHead className="text-right">Paid</TableHead>
                                    <TableHead className="text-right">Balance</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {clients.map((client) => {
                                    const fullyPaid = client.billing.total_due > 0 && client.billing.balance <= 0;
                                    return (
                                        <TableRow key={client.id}>
                                            {/* Client info */}
                                            <TableCell className="min-w-64">
                                                <div className="flex items-center gap-2 font-medium">
                                                    <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                                        <Building2 className="size-4" />
                                                    </span>
                                                    <span>{client.company_name}</span>
                                                </div>
                                                <div className="mt-1 flex items-center gap-2 pl-10 text-xs text-muted-foreground">
                                                    <Mail className="size-3 shrink-0" />
                                                    <span>{client.email}</span>
                                                </div>
                                            </TableCell>

                                            {/* Projects */}
                                            <TableCell className="text-center">
                                                <Badge variant="outline">{client.projects_count}</Badge>
                                            </TableCell>

                                            {/* Subtotal */}
                                            <TableCell className="text-right tabular-nums text-muted-foreground">
                                                {currency.format(client.billing.subtotal)}
                                            </TableCell>

                                            {/* Tax */}
                                            <TableCell className="text-right tabular-nums text-muted-foreground">
                                                {currency.format(client.billing.tax)}
                                            </TableCell>

                                            {/* Total due */}
                                            <TableCell className="text-right font-semibold tabular-nums">
                                                {currency.format(client.billing.total_due)}
                                            </TableCell>

                                            {/* Paid */}
                                            <TableCell className="text-right tabular-nums text-secondary">
                                                {currency.format(client.billing.paid)}
                                            </TableCell>

                                            {/* Balance */}
                                            <TableCell className="text-right font-semibold tabular-nums">
                                                {client.billing.total_due === 0 ? (
                                                    <span className="text-muted-foreground">—</span>
                                                ) : fullyPaid ? (
                                                    <Badge variant="secondary">Paid</Badge>
                                                ) : (
                                                    <span>{currency.format(client.billing.balance)}</span>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    );
                                })}
                            </TableBody>

                            {/* ── Totals footer ── */}
                            {clients.length > 1 && (() => {
                                const totals = clients.reduce(
                                    (acc, c) => ({
                                        subtotal:  acc.subtotal  + c.billing.subtotal,
                                        tax:       acc.tax       + c.billing.tax,
                                        total_due: acc.total_due + c.billing.total_due,
                                        paid:      acc.paid      + c.billing.paid,
                                        balance:   acc.balance   + c.billing.balance,
                                    }),
                                    { subtotal: 0, tax: 0, total_due: 0, paid: 0, balance: 0 }
                                );
                                return (
                                    <TableFooter>
                                        <TableRow className="hover:bg-muted/50">
                                            <TableCell className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">All clients</TableCell>
                                            <TableCell className="text-center">{clients.reduce((s, c) => s + c.projects_count, 0)}</TableCell>
                                            <TableCell className="text-right tabular-nums">{currency.format(totals.subtotal)}</TableCell>
                                            <TableCell className="text-right tabular-nums">{currency.format(totals.tax)}</TableCell>
                                            <TableCell className="text-right tabular-nums">{currency.format(totals.total_due)}</TableCell>
                                            <TableCell className="text-right tabular-nums text-secondary">{currency.format(totals.paid)}</TableCell>
                                            <TableCell className="text-right tabular-nums">{currency.format(Math.max(totals.balance, 0))}</TableCell>
                                        </TableRow>
                                    </TableFooter>
                                );
                            })()}
                        </Table>
                    )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
