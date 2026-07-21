import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type Payable = {
    type: string;
    id: number;
    label: string | null;
    amount_minor: number;
    currency: string;
    store_id: number;
};

export default function Create({
    purpose,
    payable,
    methods,
    status,
}: PageProps<{
    purpose: string;
    payable: Payable;
    methods: string[];
    status?: string;
}>) {
    const form = useForm({
        method: methods[0] ?? 'card_to_card',
        idempotency_key: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (payable.type === 'order') {
            form.post(route('orders.pay.store', payable.id));
            return;
        }
        form.post(route('store.billing.subscription.pay.store'));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Pay {purpose === 'store_order' ? 'order' : 'subscription'}
                </h2>
            }
        >
            <Head title="Create payment" />
            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8">
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}
                    <div className="bg-white p-6 shadow sm:rounded-lg">
                        <dl className="mb-6 grid gap-3 sm:grid-cols-2">
                            <div>
                                <dt className="text-sm text-gray-500">Item</dt>
                                <dd className="font-medium">{payable.label}</dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">Amount</dt>
                                <dd className="font-medium">
                                    {payable.amount_minor} {payable.currency}
                                </dd>
                            </div>
                        </dl>
                        <form onSubmit={submit} className="space-y-4">
                            <div>
                                <label className="block text-sm font-medium text-gray-700">
                                    Method
                                </label>
                                <select
                                    className="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                                    value={form.data.method}
                                    onChange={(e) =>
                                        form.setData('method', e.target.value)
                                    }
                                >
                                    {methods.map((m) => (
                                        <option key={m} value={m}>
                                            {m}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700">
                                    Idempotency key (optional)
                                </label>
                                <input
                                    type="text"
                                    className="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                                    value={form.data.idempotency_key}
                                    onChange={(e) =>
                                        form.setData(
                                            'idempotency_key',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <button
                                type="submit"
                                disabled={form.processing}
                                className="rounded-md bg-gray-800 px-4 py-2 text-sm text-white"
                            >
                                Continue
                            </button>
                        </form>
                    </div>
                    <button
                        type="button"
                        className="text-sm text-indigo-600 hover:underline"
                        onClick={() => router.visit(route('dashboard'))}
                    >
                        Cancel
                    </button>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
