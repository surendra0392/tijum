import { Link, useForm, usePage } from '@inertiajs/react';
import { ShieldCheck, User, Mail, AlertTriangle, Info } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { PublicPageHero } from '@/components/public/public-page-hero';
import { PublicSeoHead } from '@/components/public/public-seo-head';
import { ResponsiveContainer } from '@/components/shared/responsive-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { accountDeletion } from '@/routes/public';
import type { SeoMetadata } from '@/types';

type AccountDeletionProps = {
    contact?: {
        email: string;
        partners_email: string;
        phone: string;
        hours: string;
    };
    seo?: SeoMetadata;
};

export default function AccountDeletion({ contact, seo }: AccountDeletionProps) {
    const supportEmail = contact?.email ?? 'support@tijum.com';
    const partnersEmail = contact?.partners_email ?? 'partners@tijum.com';
    const supportPhone = contact?.phone ?? '8142334033';
    const supportHours = contact?.hours ?? 'Monday – Saturday: 9:00 AM – 8:00 PM IST';

    const form = useForm<{
        account_type: 'customer' | 'partner';
        email: string;
        confirm: boolean;
    }>({
        account_type: 'customer',
        email: '',
        confirm: false,
    });

    const [submitted, setSubmitted] = useState(false);

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.post(accountDeletion.url(), {
            preserveScroll: true,
            onSuccess: () => {
                setSubmitted(true);
            },
        });
    };

    return (
        <>
            <PublicSeoHead seo={seo} fallbackTitle="Account Deletion — TIJUM" />

            <PublicPageHero
                eyebrow="Account Management"
                title="Close Your TIJUM Account"
                description="Request deletion or closure of your TIJUM customer or partner account. Historical financial and booking records are retained as required by law."
                breadcrumbs={[{ label: 'Account Deletion', current: true }]}
                badges={
                    <Badge variant="peach" className="gap-1.5">
                        <ShieldCheck className="size-3.5" aria-hidden="true" />
                        Data Protection &amp; Privacy
                    </Badge>
                }
            />

            <section aria-label="Account deletion request" className="bg-tijum-cream py-12 sm:py-16">
                <ResponsiveContainer width="wide">
                    <div className="grid gap-8 lg:grid-cols-12">
                        {/* Information panel */}
                        <div className="lg:col-span-4 space-y-6">
                            <Card>
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2.5">
                                        <User className="size-4" aria-hidden="true" />
                                        How account deletion works
                                    </CardTitle>
                                    <CardDescription>
                                        TIJUM provides a self-service account deletion path for both customers and property partners.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="space-y-4">
                                    <div className="flex items-start gap-3">
                                        <Info className="size-4 shrink-0 mt-0.5 text-tijum-plum" aria-hidden="true" />
                                        <div>
                                            <p className="font-heading text-sm font-medium text-tijum-lavender">
                                                No indefinite blocking
                                            </p>
                                            <p className="text-sm text-tijum-lavender/80">
                                                Historical booking or payment records alone do not prevent account
                                                deletion. Your personal identifiers are removed while financial ledger
                                                and settlement records are retained.
                                            </p>
                                        </div>
                                    </div>
                                    <div className="flex items-start gap-3">
                                        <Info className="size-4 shrink-0 mt-0.5 text-tijum-plum" aria-hidden="true" />
                                        <div>
                                            <p className="font-heading text-sm font-medium text-tijum-lavender">
                                                Active obligations are deferred, not denied
                                            </p>
                                            <p className="text-sm text-tijum-lavender/80">
                                                If you have an active reservation, unresolved payment, refund, dispute,
                                                or pending settlement, deletion is deferred until the obligation is
                                                resolved. You will receive an actionable resolution path.
                                            </p>
                                        </div>
                                    </div>
                                    <div className="flex items-start gap-3">
                                        <Info className="size-4 shrink-0 mt-0.5 text-tijum-plum" aria-hidden="true" />
                                        <div>
                                            <p className="font-heading text-sm font-medium text-tijum-lavender">
                                                Identity confirmation
                                            </p>
                                            <p className="text-sm text-tijum-lavender/80">
                                                App-based deletion requires your current password. Web-based deletion
                                                requires email verification through a link sent to your registered
                                                address.
                                            </p>
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2.5">
                                        <Mail className="size-4" aria-hidden="true" />
                                        Support &amp; Retention
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-4">
                                    <p className="text-sm text-tijum-lavender/80">
                                        Questions about deletion, data retention, or your rights? Contact TIJUM support.
                                    </p>
                                    <p className="text-sm font-medium text-tijum-plum">
                                        Email: {supportEmail}
                                    </p>
                                    <p className="text-sm font-medium text-tijum-plum">
                                        Partner desk: {partnersEmail}
                                    </p>
                                    <p className="text-sm font-medium text-tijum-plum">
                                        Phone: {supportPhone}
                                    </p>
                                    <p className="text-sm text-tijum-lavender/80">
                                        Hours: {supportHours}
                                    </p>
                                </CardContent>
                            </Card>
                        </div>

                        {/* Form panel */}
                        <div className="lg:col-span-8">
                            <Card>
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2.5">
                                        <AlertTriangle className="size-4 text-tijum-plum" aria-hidden="true" />
                                        Request Account Deletion
                                    </CardTitle>
                                    <CardDescription>
                                        All fields are required. You will receive a verification email before any
                                        deletion is processed.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent>
                                    <form onSubmit={handleSubmit} className="space-y-5">
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <div className="space-y-2">
                                                <p className="font-heading text-xs font-semibold tracking-wider uppercase text-tijum-lavender">
                                                    Account type
                                                </p>
                                                <Select
                                                    value={form.data.account_type}
                                                    onValueChange={(value) => form.transform((data) => ({ ...data, account_type: value as 'customer' | 'partner' }))}
                                                >
                                                    <SelectTrigger>
                                                        <SelectValue placeholder="Select account type" />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="customer">
                                                            Customer
                                                        </SelectItem>
                                                        <SelectItem value="partner">
                                                            Property Partner
                                                        </SelectItem>
                                                    </SelectContent>
                                                </Select>
                                                {form.errors.account_type && (
                                                    <InputError>{form.errors.account_type}</InputError>
                                                )}
                                            </div>
                                            <div className="col-span-full sm:col-span-2 space-y-2">
                                                <label className="font-heading text-sm font-medium text-tijum-plum">
                                                    Registered email address
                                                    <span className="ml-1 text-status-error-fg" aria-hidden="true">
                                                        *
                                                    </span>
                                                </label>
                                                <Input
                                                    id="email"
                                                    type="email"
                                                    value={form.data.email}
                                                    onChange={(e) => form.transform((data) => ({ ...data, email: e.target.value }))}
                                                    placeholder="you@example.com"
                                                />
                                                {form.errors.email && (
                                                    <InputError>{form.errors.email}</InputError>
                                                )}
                                                <p className="text-xs text-muted-foreground">
                                                    We will send a verification link to this address.
                                                </p>
                                            </div>
                                        </div>

                                        <div className="flex items-start gap-2">
                                            <input
                                                id="confirm"
                                                type="checkbox"
                                                checked={form.data.confirm}
                                                onChange={(e) => form.transform((data) => ({ ...data, confirm: e.target.checked }))}
                                                className="mt-0.5 shrink-0"
                                            />
                                            <label htmlFor="confirm" className="text-sm text-tijum-lavender/80 leading-relaxed">
                                                I understand that deleting my account will remove my personal profile
                                                data. Reservation, payment, and settlement records required for tax
                                                and consumer protection will be retained in anonymized form.
                                            </label>
                                            {form.errors.confirm && (
                                                <InputError>{form.errors.confirm}</InputError>
                                            )}
                                        </div>

                                        <Button
                                            type="submit"
                                            disabled={form.processing}
                                            className="w-full md:w-auto"
                                        >
                                            {form.processing ? 'Sending request…' : 'Request Account Deletion'}
                                        </Button>

                                        {submitted && (
                                            <div className="mt-4 rounded-xl border border-tijum-peach/40 bg-tijum-peach/15 p-4">
                                                <p className="text-sm text-tijum-plum/90">
                                                    Your deletion request has been received. Check the email address
                                                    associated with your account for a verification link. The link is
                                                    valid for 24 hours.
                                                </p>
                                            </div>
                                        )}
                                    </form>
                                </CardContent>
                            </Card>
                        </div>
                    </div>
                </ResponsiveContainer>
            </section>
        </>
    );
}
