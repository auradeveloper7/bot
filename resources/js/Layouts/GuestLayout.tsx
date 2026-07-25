import AuthLayout from '@/Layouts/AuthLayout';
import { PropsWithChildren } from 'react';

/** Public guest shell — uses AuthLayout from the Public Design System. */
export default function Guest({ children }: PropsWithChildren) {
    return <AuthLayout>{children}</AuthLayout>;
}
