import { Link, useForm } from '@inertiajs/react';
import { ShieldCheck, AlertTriangle, Mail, Clock } from 'lucide-react';
import { PublicPageHero } from '@/components/public/public-page-hero';
import { PublicSeoHead } from '@/components/public/public-seo-head';
import { ResponsiveContainer } from '@/components/shared/responsive-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { accountDeletion, privacy } from '@/routes/public';
import { confirm } from '@/routes/public/account-deletion';
import type { SeoMetadata } from '@/types';

type AccountDeletionResultProps = {
    confirmation?: { reference: string; token: string };
    message?: string;
    deletion_status?: string;
    blocking_reasons?: Array<{
        code: string;
        label: string;
        resolution: string;
        reference?: string;
    }>;
    seo?: SeoMetadata;
};

export default function AccountDeletionResult({
    confirmation,
    message = '',
    deletion_status = '',
    blocking_reasons = [],
    seo,
}: AccountDeletionResultProps) {
    const isCompleted = deletion_status === 'deleted' || deletion_status === 'anonymized';
    const isDeferred = deletion_status === 'deferred' && blocking_reasons.length > 0;
    const form = useForm({ token: confirmation?.token ?? '' });

    return (
        <>
            <PublicSeoHead seo={seo} fallbackTitle="Account Deletion Result — TIJUM" />

            <PublicPageHero
                eyebrow="Account Management"
                title={confirmation ? 'Confirm Account Deletion' : isCompleted ? 'Account Closed' : isDeferred ? 'Deletion Deferred' : 'Verification Failed'}
                description={
                    confirmation
                        ? 'Confirm that you want to close your TIJUM account.'
                        : isCompleted
                        ? 'Your TIJUM account has been closed. Personal identifiers have been removed.'
                        : isDeferred
                            ? 'Your deletion request is on hold while active obligations are resolved.'
                            : 'The account deletion link is invalid or has expired.'
                }
                breadcrumbs={[{ label: 'Account Deletion', current: true }]}
                badges={confirmation ? undefined :
                    <Badge variant={isCompleted ? 'peach' : isDeferred ? 'peach' : 'destructive'} className="gap-1.5">
                        {isCompleted ? (
                            <ShieldCheck className="size-3.5" aria-hidden="true" />
                        ) : isDeferred ? (
                            <AlertTriangle className="size-3.5" aria-hidden="true" />
                        ) : (
                            <Mail className="size-3.5" aria-hidden="true" />
                        )}
                        {isCompleted
                            ? 'Account Closed'
                            : isDeferred
                                ? 'Action Required'
                                : 'Invalid Link'}
                    </Badge>
                }
            />

            <section className="bg-tijum-cream py-12 sm:py-16">
                <ResponsiveContainer width="wide">
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                {confirmation ? 'Ready to close your account?' : isCompleted ? 'Your account has been closed.' : isDeferred ? 'Deletion is deferred.' : 'Invalid verification link.'}
                            </CardTitle>
                            <CardDescription>{message}</CardDescription>
                        </CardHeader>

                        {confirmation && (
                            <CardContent>
                                <form onSubmit={(event) => {
                                    event.preventDefault();
                                    form.post(confirm.url(confirmation.reference));
                                }}>
                                    <Button type="submit" variant="destructive" loading={form.processing}>
                                        Confirm account deletion
                                    </Button>
                                </form>
                            </CardContent>
                        )}

                        {isDeferred && blocking_reasons.length > 0 && (
                            <CardContent className="space-y-4">
                                <p className="font-heading text-sm font-medium text-tijum-plum">
                                    What you need to resolve:
                                </p>
                                <ul className="space-y-3">
                                    {blocking_reasons.map((blocker, idx) => (
                                        <li key={idx} className="rounded-xl border border-tijum-surface bg-white p-3 text-sm">
                                            <p className="font-medium text-tijum-plum mb-1">{blocker.label}</p>
                                            <p className="text-tijum-lavender/80 text-xs mb-1">{blocker.resolution}</p>
                                            {blocker.reference && (
                                                <span className="text-tijum-lavender/60 text-xs">
                                                    Reference: {blocker.reference}
                                                </span>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                                <p className="text-sm text-tijum-lavender/80">
                                    Your account remains active while these obligations are open.
                                    TIJUM processes your request once they clear.
                                </p>
                            </CardContent>
                        )}

                        <CardContent className="pt-6">
                            <div className="flex flex-col sm:flex-row gap-3">
                                <Button
                                    asChild
                                    className="flex-1"
                                >
                                    <Link href={accountDeletion()}>Back to deletion request</Link>
                                </Button>
                                <Button asChild variant="outline" className="flex-1">
                                    <Link href={privacy()}>Read Privacy Policy</Link>
                                </Button>
                            </div>
                        </CardContent>
                    </Card>

                    <div className="mt-8 rounded-xl border border-tijum-surface bg-white p-6 shadow-tijum-card">
                        <div className="flex items-start gap-3">
                            <Clock className="size-4 shrink-0 mt-0.5 text-tijum-plum" aria-hidden="true" />
                            <div>
                                <p className="font-heading text-sm font-medium text-tijum-plum">
                                    Data retention notice
                                </p>
                                <p className="text-sm text-tijum-lavender/80">
                                    TIJUM retains reservation, payment, refund, and settlement records as required by
                                    tax and consumer protection laws. Direct personal identifiers (name, email, phone)
                                    are removed or anonymized upon account closure. Marketing consent is withdrawn and
                                    marketing personal data is scrubbed.
                                </p>
                            </div>
                        </div>
                    </div>
                </ResponsiveContainer>
            </section>
        </>
    );
}
