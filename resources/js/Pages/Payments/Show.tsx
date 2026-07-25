import CardDestinationPanel, {
    CardDestination,
} from '@/Components/Payments/CardDestinationPanel';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type PaymentPayload = {
    id: number;
    public_reference: string;
    purpose: string;
    method: string;
    status: string;
    amount_minor: number;
    currency: string;
    failure_reason: string | null;
    has_receipt: boolean;
    destination?: CardDestination | null;
    evidence_meta: {
        payer_name?: string;
        transfer_reference?: string;
        transferred_at?: string;
    } | null;
};

export default function Show({
    payment,
    status,
    can_submit_evidence,
}: PageProps<{
    payment: PaymentPayload;
    status?: string;
    can_submit_evidence: boolean;
}>) {
    const form = useForm({
        payer_name: payment.evidence_meta?.payer_name ?? '',
        transfer_reference: payment.evidence_meta?.transfer_reference ?? '',
        transferred_at: payment.evidence_meta?.transferred_at
            ? payment.evidence_meta.transferred_at.slice(0, 16)
            : '',
        receipt: null as File | null,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('payments.evidence', payment.public_reference), {
            forceFormData: true,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Payment {payment.public_reference}
                </h2>
            }
        >
            <Head title={`Payment ${payment.public_reference}`} />
            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8">
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}
                    <div className="bg-white p-6 shadow sm:rounded-lg">
                        <dl className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt className="text-sm text-gray-500">Status</dt>
                                <dd className="font-medium">{payment.status}</dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">Method</dt>
                                <dd className="font-medium">{payment.method}</dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">Amount</dt>
                                <dd className="font-medium">
                                    {payment.amount_minor} {payment.currency}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">Purpose</dt>
                                <dd className="font-medium">{payment.purpose}</dd>
                            </div>
                            {payment.failure_reason && (
                                <div className="sm:col-span-2">
                                    <dt className="text-sm text-gray-500">
                                        Failure reason
                                    </dt>
                                    <dd className="font-medium text-red-700">
                                        {payment.failure_reason}
                                    </dd>
                                </div>
                            )}
                        </dl>
                    </div>

                    {payment.destination && payment.method === 'card_to_card' && (
                        <CardDestinationPanel
                            destination={payment.destination}
                            amountMinor={payment.amount_minor}
                            currency={payment.currency}
                        />
                    )}

                    {can_submit_evidence && (
                        <div className="bg-white p-6 shadow sm:rounded-lg">
                            <h3 className="mb-4 text-lg font-medium">
                                Card-to-card evidence
                            </h3>
                            <form onSubmit={submit} className="space-y-4">
                                <div>
                                    <label className="block text-sm font-medium text-gray-700">
                                        Payer name
                                    </label>
                                    <input
                                        type="text"
                                        className="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                                        value={form.data.payer_name}
                                        onChange={(e) =>
                                            form.setData(
                                                'payer_name',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-gray-700">
                                        Transfer reference
                                    </label>
                                    <input
                                        type="text"
                                        className="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                                        value={form.data.transfer_reference}
                                        onChange={(e) =>
                                            form.setData(
                                                'transfer_reference',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-gray-700">
                                        Transferred at
                                    </label>
                                    <input
                                        type="datetime-local"
                                        className="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                                        value={form.data.transferred_at}
                                        onChange={(e) =>
                                            form.setData(
                                                'transferred_at',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-gray-700">
                                        Receipt (required)
                                    </label>
                                    <input
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp,application/pdf"
                                        className="mt-1 block w-full text-sm"
                                        required
                                        onChange={(e) =>
                                            form.setData(
                                                'receipt',
                                                e.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                    {form.errors.receipt && (
                                        <p className="mt-1 text-sm text-red-600">
                                            {form.errors.receipt}
                                        </p>
                                    )}
                                </div>
                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className="rounded-md bg-gray-800 px-4 py-2 text-sm text-white"
                                >
                                    Submit for review
                                </button>
                            </form>
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
