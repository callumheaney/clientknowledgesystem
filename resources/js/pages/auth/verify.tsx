import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/auth-layout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEvent, useState } from 'react';

export default function Verify({ email }: { email: string }) {
    const { data, setData, post, processing, errors } = useForm({ code: '' });
    const [resent, setResent] = useState(false);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        post(route('login.check'));
    };

    const resend = () => {
        router.post(route('login.send'), { email }, { onSuccess: () => setResent(true) });
    };

    return (
        <AuthLayout
            title="Check your email"
            description={
                <>
                    If <strong className="text-foreground">{email}</strong> has an account, we've sent it a 6-digit code. It expires in 15 minutes.
                </>
            }
        >
            <Head title="Enter your code" />

            <form onSubmit={submit} className="space-y-4">
                <div className="space-y-1.5">
                    <Label htmlFor="code">Login code</Label>
                    <Input
                        id="code"
                        inputMode="numeric"
                        autoComplete="one-time-code"
                        autoFocus
                        required
                        maxLength={7}
                        value={data.code}
                        onChange={(e) => setData('code', e.target.value.replace(/[^\d ]/g, ''))}
                        placeholder="123456"
                        className="h-14 text-center font-mono text-2xl tracking-[0.5em]"
                    />
                    <InputError message={errors.code} />
                </div>

                <Button type="submit" className="w-full" disabled={processing || data.code.replace(/\D/g, '').length < 6}>
                    {processing && <LoaderCircle className="animate-spin" />}
                    Sign in
                </Button>
            </form>

            <div className="text-muted-foreground mt-6 flex items-center justify-between text-sm">
                <Link href={route('login')} className="hover:text-foreground underline-offset-4 hover:underline">
                    Use a different email
                </Link>
                <button type="button" onClick={resend} className="hover:text-foreground underline-offset-4 hover:underline" disabled={resent}>
                    {resent ? 'New code sent' : 'Resend code'}
                </button>
            </div>
        </AuthLayout>
    );
}
