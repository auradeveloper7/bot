import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PrimaryButton from '@/Components/PrimaryButton';
import { PageProps } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type CartItem = {
    id: number;
    product_id: number;
    product_name: string;
    quantity: number;
    unit_price: number;
    line_total: number;
    currency: string;
};

type CartPayload = {
    id: number;
    store_id: number;
    currency: string | null;
    subtotal_amount: number;
    item_count: number;
    items: CartItem[];
};

export default function Show({
    store,
    cart,
    status,
}: PageProps<{
    store: { id: number; name: string; slug: string };
    cart: CartPayload;
    status?: string;
}>) {
    const addForm = useForm({
        product_id: '',
        quantity: '1',
    });

    const submitAdd = (e: FormEvent) => {
        e.preventDefault();
        addForm.post(route('customer.cart.items.store', store.id), {
            preserveScroll: true,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Cart — {store.name}
                </h2>
            }
        >
            <Head title={`Cart — ${store.name}`} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}

                    <form
                        onSubmit={submitAdd}
                        className="flex flex-wrap items-end gap-3 bg-white p-4 shadow sm:rounded-lg"
                    >
                        <div>
                            <label className="block text-sm text-gray-600">
                                Product ID
                            </label>
                            <input
                                type="number"
                                className="mt-1 rounded-md border-gray-300 text-sm"
                                value={addForm.data.product_id}
                                onChange={(e) =>
                                    addForm.setData('product_id', e.target.value)
                                }
                                required
                            />
                        </div>
                        <div>
                            <label className="block text-sm text-gray-600">
                                Qty
                            </label>
                            <input
                                type="number"
                                min={1}
                                className="mt-1 w-24 rounded-md border-gray-300 text-sm"
                                value={addForm.data.quantity}
                                onChange={(e) =>
                                    addForm.setData('quantity', e.target.value)
                                }
                                required
                            />
                        </div>
                        <PrimaryButton disabled={addForm.processing}>
                            Add item
                        </PrimaryButton>
                    </form>

                    <div className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        Product
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        Qty
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        Unit
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        Line
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200">
                                {cart.items.map((item) => (
                                    <tr key={item.id}>
                                        <td className="px-4 py-3">
                                            {item.product_name}
                                        </td>
                                        <td className="px-4 py-3">
                                            {item.quantity}
                                        </td>
                                        <td className="px-4 py-3">
                                            {item.unit_price} {item.currency}
                                        </td>
                                        <td className="px-4 py-3">
                                            {item.line_total} {item.currency}
                                        </td>
                                        <td className="px-4 py-3">
                                            <button
                                                type="button"
                                                className="text-red-600 hover:underline"
                                                onClick={() =>
                                                    router.delete(
                                                        route(
                                                            'customer.cart.items.destroy',
                                                            [store.id, item.id],
                                                        ),
                                                    )
                                                }
                                            >
                                                Remove
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {cart.items.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Cart is empty.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    <div className="flex items-center justify-between bg-white p-4 shadow sm:rounded-lg">
                        <div className="text-sm">
                            Subtotal:{' '}
                            <span className="font-semibold">
                                {cart.subtotal_amount}{' '}
                                {cart.currency ?? ''}
                            </span>
                        </div>
                        <Link href={route('customer.cart.checkout.summary', store.id)}>
                            <PrimaryButton type="button">
                                Checkout summary
                            </PrimaryButton>
                        </Link>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
