import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { FormEventHandler } from 'react';

import HeadingSmall from '@/components/heading-small';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Tax settings',
        href: '/settings/tax',
    },
];

export default function TaxSettings({ taxPercent }: { taxPercent: number }) {
    const { data, setData, patch, errors, processing } = useForm({
        tax_percent: taxPercent.toFixed(2),
    });
    const { flash } = usePage<SharedData & { flash: { success?: string } }>().props;

    const submit: FormEventHandler = event => {
        event.preventDefault();
        patch(route('settings.tax.update'));
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Tax settings" />

            <SettingsLayout>
                <div className="space-y-6">
                    <HeadingSmall
                        title="Tax rate"
                        description="Set the default tax rate used when new invoices are created."
                    />

                    <form onSubmit={submit} className="space-y-6">
                        <div className="grid gap-2">
                            <Label htmlFor="tax_percent">Default tax rate</Label>
                            <div className="flex items-center gap-2">
                                <Input
                                    id="tax_percent"
                                    type="number"
                                    min="0.01"
                                    max="100"
                                    step="0.01"
                                    value={data.tax_percent}
                                    onChange={event => setData('tax_percent', event.target.value)}
                                    required
                                    aria-invalid={Boolean(errors.tax_percent)}
                                    className="max-w-40"
                                />
                                <span className="text-sm text-muted-foreground">%</span>
                            </div>
                            <InputError message={errors.tax_percent} />
                            <p className="text-sm text-muted-foreground">
                                Must be greater than 0% and no more than 100%. Existing invoices keep their original tax rate.
                            </p>
                        </div>

                        <div className="flex items-center gap-4">
                            <Button type="submit" disabled={processing}>
                                {processing ? 'Saving…' : 'Save tax rate'}
                            </Button>
                            {flash.success && <p role="status" className="text-sm text-muted-foreground">{flash.success}</p>}
                        </div>
                    </form>
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
