import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PrimaryButton from '@/Components/PrimaryButton';
import { PageProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type CartItem = {
    id: number;
    product_name: string;
    quantity: number;
    unit_price: number;
    line_total: number;
    currency: string;
};

type CartPayload = {
    currency: string | null;
    subtotal_amount: number;
    item_count: number;
    items: CartItem[];
};

type ShippingPayload = {
    required: boolean;
    skipped: boolean;
    method: string | null;
    amount_minor: number;
    currency: string;
    requires_customer_address: boolean;
    description: string | null;
};

export default function CheckoutSummary({
    store,
    cart,
    shipping,
    status,
}: PageProps<{
    store: { id: number; name: string; slug: string };
    cart: CartPayload;
    shipping: ShippingPayload;
    status?: string;
}>) {
    const form = useForm({
        notes: '',
        shipping_address: {
            line1: '',
            city: '',
            postal_code: '',
            country: 'IR',
        },
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('customer.cart.checkout', store.id));
    };

    const total =
        cart.subtotal_amount +
        (shipping.required ? shipping.amount_minor : 0);

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Checkout — {store.name}
                </h2>
            }
        >
            <Head title={`Checkout — ${store.name}`} />

            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8">
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}

                    <Link
                        href={route('customer.cart.show', store.id)}
                        className="text-sm text-indigo-600 hover:underline"
                    >
                        Back to cart
                    </Link>

                    <div className="bg-white p-6 shadow sm:rounded-lg">
                        <h3 className="mb-4 font-medium">Order summary</h3>
                        <ul className="space-y-2 text-sm">
                            {cart.items.map((item) => (
                                <li
                                    key={item.id}
                                    className="flex justify-between border-b border-gray-100 py-2"
                                >
                                    <span>
                                        {item.product_name} × {item.quantity}
                                    </span>
                                    <span>
                                        {item.line_total} {item.currency}
                                    </span>
                                </li>
                            ))}
                        </ul>
                        <div className="mt-4 space-y-1 text-sm">
                            <div className="flex justify-between">
                                <span>Subtotal</span>
                                <span>
                                    {cart.subtotal_amount} {cart.currency ?? ''}
                                </span>
                            </div>
                            <div className="flex justify-between">
                                <span>
                                    Shipping
                                    {shipping.skipped
                                        ? ' (skipped)'
                                        : shipping.method
                                          ? ` (${shipping.method})`
                                          : ''}
                                </span>
                                <span>
                                    {shipping.required
                                        ? shipping.amount_minor
                                        : 0}{' '}
                                    {shipping.currency}
                                </span>
                            </div>
                            <div className="flex justify-between font-semibold">
                                <span>Total</span>
                                <span>
                                    {total} {cart.currency ?? shipping.currency}
                                </span>
                            </div>
                        </div>
                    </div>

                    <form
                        onSubmit={submit}
                        className="space-y-4 bg-white p-6 shadow sm:rounded-lg"
                    >
                        {shipping.requires_customer_address && (
                            <div className="space-y-3">
                                <h3 className="font-medium">Shipping address</h3>
                                <input
                                    className="w-full rounded-md border-gray-300 text-sm"
                                    placeholder="Address line"
                                    value={form.data.shipping_address.line1}
                                    onChange={(e) =>
                                        form.setData('shipping_address', {
                                            ...form.data.shipping_address,
                                            line1: e.target.value,
                                        })
                                    }
                                    required
                                />
                                <input
                                    className="w-full rounded-md border-gray-300 text-sm"
                                    placeholder="City"
                                    value={form.data.shipping_address.city}
                                    onChange={(e) =>
                                        form.setData('shipping_address', {
                                            ...form.data.shipping_address,
                                            city: e.target.value,
                                        })
                                    }
                                    required
                                />
                                <input
                                    className="w-full rounded-md border-gray-300 text-sm"
                                    placeholder="Postal code"
                                    value={
                                        form.data.shipping_address.postal_code
                                    }
                                    onChange={(e) =>
                                        form.setData('shipping_address', {
                                            ...form.data.shipping_address,
                                            postal_code: e.target.value,
                                        })
                                    }
                                    required
                                />
                                <input
                                    className="w-full rounded-md border-gray-300 text-sm"
                                    placeholder="Country (IR)"
                                    maxLength={2}
                                    value={form.data.shipping_address.country}
                                    onChange={(e) =>
                                        form.setData('shipping_address', {
                                            ...form.data.shipping_address,
                                            country:
                                                e.target.value.toUpperCase(),
                                        })
                                    }
                                    required
                                />
                            </div>
                        )}
                        <div>
                            <label className="block text-sm text-gray-600">
                                Notes (optional)
                            </label>
                            <textarea
                                className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                rows={3}
                                value={form.data.notes}
                                onChange={(e) =>
                                    form.setData('notes', e.target.value)
                                }
                            />
                        </div>
                        <PrimaryButton
                            disabled={
                                form.processing || cart.items.length === 0
                            }
                        >
                            Place order
                        </PrimaryButton>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
