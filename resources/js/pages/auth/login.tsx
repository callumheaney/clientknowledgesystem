import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/auth-layout';
import { cn } from '@/lib/utils';
import { Head, router, useForm } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, Check, LoaderCircle, Mail, MailCheck } from 'lucide-react';
import { type FormEvent, useEffect, useLayoutEffect, useRef, useState } from 'react';

type Step = 'email' | 'code';

interface Props {
    step: Step;
    email?: string | null;
}

const SLIDE_MS = 450;

/**
 * Both sign-in steps live on one page so the card stays mounted: submitting the email slides
 * the code panel in from the right, and "Different email" slides back.
 */
export default function Login({ step, email }: Props) {
    const emailForm = useForm({ email: email ?? '' });
    const codeForm = useForm({ code: '' });

    const emailPanel = useRef<HTMLDivElement>(null);
    const codePanel = useRef<HTMLDivElement>(null);
    const emailInput = useRef<HTMLInputElement>(null);
    const codeInput = useRef<HTMLInputElement>(null);

    const [height, setHeight] = useState<number | undefined>(undefined);
    const [animate, setAnimate] = useState(false);
    const [sentCount, setSentCount] = useState(step === 'code' ? 1 : 0);
    const [shaking, setShaking] = useState(false);
    const [resent, setResent] = useState(false);

    // Size the viewport to the active panel so the card grows or shrinks smoothly.
    useLayoutEffect(() => {
        const panel = step === 'email' ? emailPanel.current : codePanel.current;
        if (!panel) return;

        const measure = () => setHeight(panel.offsetHeight);
        measure();

        const observer = new ResizeObserver(measure);
        observer.observe(panel);

        return () => observer.disconnect();
    }, [step]);

    // Only animate after the first paint, so landing on either step directly doesn't slide.
    useEffect(() => {
        const frame = requestAnimationFrame(() => setAnimate(true));
        return () => cancelAnimationFrame(frame);
    }, []);

    // Move focus into the new panel once it has slid into view.
    useEffect(() => {
        const timer = window.setTimeout(
            () => (step === 'code' ? codeInput.current : emailInput.current)?.focus({ preventScroll: true }),
            animate ? SLIDE_MS : 0,
        );
        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [step]);

    useEffect(() => {
        if (codeForm.errors.code) {
            setShaking(true);
            codeInput.current?.focus({ preventScroll: true });
        }
    }, [codeForm.errors]);

    const submitEmail = (event: FormEvent) => {
        event.preventDefault();
        emailForm.post(route('login.send'), {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                setSentCount((n) => n + 1);
                setResent(false);
                codeForm.reset();
                codeForm.clearErrors();
            },
        });
    };

    const submitCode = (event?: FormEvent) => {
        event?.preventDefault();
        if (codeForm.processing) return;
        codeForm.post(route('login.check'), {
            preserveState: true,
            preserveScroll: true,
            onError: () => codeForm.setData('code', ''),
        });
    };

    // Submit automatically once all six digits are in (typed or pasted).
    useEffect(() => {
        if (step === 'code' && codeForm.data.code.replace(/\D/g, '').length === 6 && !codeForm.processing) {
            submitCode();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [codeForm.data.code]);

    const goBack = () => {
        router.get(route('login'), {}, { preserveState: true, preserveScroll: true });
    };

    const resend = () => {
        router.post(
            route('login.send'),
            { email: email ?? emailForm.data.email },
            {
                preserveState: true,
                preserveScroll: true,
                onSuccess: () => {
                    setResent(true);
                    setSentCount((n) => n + 1);
                },
            },
        );
    };

    const atCode = step === 'code';
    const digits = codeForm.data.code.replace(/\D/g, '');
    const slide = animate ? 'duration-[450ms] ease-[cubic-bezier(0.22,1,0.36,1)] motion-reduce:transition-none' : 'transition-none';

    return (
        <AuthLayout cardClassName="overflow-hidden">
            <Head title={atCode ? 'Enter your code' : 'Sign in'} />

            <div className={cn('-mx-2 -mt-6 -mb-2 overflow-hidden transition-[height]', slide)} style={{ height }}>
                <div
                    className={cn('flex w-[200%] items-start transition-transform', slide)}
                    style={{ transform: atCode ? 'translateX(-50%)' : 'translateX(0)' }}
                >
                    {/* Step 1: email */}
                    <div
                        ref={emailPanel}
                        inert={atCode}
                        aria-hidden={atCode}
                        className={cn(
                            'w-1/2 shrink-0 px-2 pt-6 pb-2 transition-[opacity,scale]',
                            slide,
                            atCode ? 'scale-95 opacity-0' : 'scale-100 opacity-100',
                        )}
                    >
                        <div className="mb-6 space-y-1.5 text-center">
                            <h1 className="text-xl font-semibold tracking-tight">Sign in to your knowledge base</h1>
                            <p className="text-muted-foreground text-sm">Enter your email and we'll send you a login code. No password needed.</p>
                        </div>

                        <form onSubmit={submitEmail} className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="email">Email address</Label>
                                <Input
                                    ref={emailInput}
                                    id="email"
                                    type="email"
                                    autoComplete="email"
                                    autoFocus={!atCode}
                                    required
                                    value={emailForm.data.email}
                                    onChange={(e) => emailForm.setData('email', e.target.value)}
                                    placeholder="you@company.com"
                                />
                                <InputError message={emailForm.errors.email} />
                            </div>

                            <Button type="submit" className="group w-full overflow-hidden" disabled={emailForm.processing}>
                                <Mail className={emailForm.processing ? 'kb-fly' : 'transition-transform group-hover:-rotate-6'} />
                                {emailForm.processing ? 'Sending…' : 'Email me a login code'}
                                {!emailForm.processing && (
                                    <ArrowRight className="-mr-1 opacity-60 transition-transform group-hover:translate-x-0.5" />
                                )}
                            </Button>
                        </form>
                    </div>

                    {/* Step 2: code */}
                    <div
                        ref={codePanel}
                        inert={!atCode}
                        aria-hidden={!atCode}
                        className={cn(
                            'w-1/2 shrink-0 px-2 pt-6 pb-2 transition-[opacity,scale]',
                            slide,
                            atCode ? 'scale-100 opacity-100' : 'scale-95 opacity-0',
                        )}
                    >
                        <div className="mb-6 flex flex-col items-center gap-3 text-center">
                            {/* Re-keyed on every send so the pop plays again after "Resend code". */}
                            <span key={sentCount} className={cn('relative grid size-12 place-items-center', atCode && 'kb-pop')}>
                                {atCode && <span className="kb-ping-once absolute inset-0 rounded-full bg-green-500/30" />}
                                <span className="relative grid size-12 place-items-center rounded-full bg-green-100 text-green-700 dark:bg-green-950 dark:text-green-400">
                                    <MailCheck className="size-6" />
                                </span>
                            </span>
                            <div className="space-y-1.5">
                                <h2 className="text-xl font-semibold tracking-tight">Check your email</h2>
                                <p className="text-muted-foreground text-sm">
                                    If <strong className="text-foreground break-all">{email ?? emailForm.data.email}</strong> has an account, we've
                                    sent it a 6-digit code. It expires in 15 minutes.
                                </p>
                            </div>
                        </div>

                        <form onSubmit={submitCode} className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="code">Login code</Label>
                                <div className={shaking ? 'kb-shake' : undefined} onAnimationEnd={() => setShaking(false)}>
                                    <Input
                                        ref={codeInput}
                                        id="code"
                                        inputMode="numeric"
                                        autoComplete="one-time-code"
                                        required
                                        maxLength={7}
                                        value={codeForm.data.code}
                                        onChange={(e) => codeForm.setData('code', e.target.value.replace(/[^\d ]/g, ''))}
                                        placeholder="123456"
                                        aria-invalid={!!codeForm.errors.code}
                                        className="h-14 text-center font-mono text-2xl tracking-[0.5em]"
                                    />
                                </div>
                                {/* Progress dots fill in as digits are entered. */}
                                <div className="flex justify-center gap-1.5 pt-1" aria-hidden>
                                    {Array.from({ length: 6 }).map((_, i) => (
                                        <span
                                            key={i}
                                            className={cn(
                                                'size-1.5 rounded-full transition-all duration-200',
                                                i < digits.length ? 'bg-primary scale-125' : 'bg-border',
                                            )}
                                        />
                                    ))}
                                </div>
                                <InputError message={codeForm.errors.code} />
                            </div>

                            <Button type="submit" className="w-full" disabled={codeForm.processing || digits.length < 6}>
                                {codeForm.processing ? <LoaderCircle className="animate-spin" /> : <Check />}
                                {codeForm.processing ? 'Signing in…' : 'Sign in'}
                            </Button>
                        </form>

                        <div className="text-muted-foreground mt-6 flex items-center justify-between text-sm">
                            <button
                                type="button"
                                onClick={goBack}
                                className="hover:text-foreground flex items-center gap-1 underline-offset-4 hover:underline"
                            >
                                <ArrowLeft className="size-3.5" /> Different email
                            </button>
                            <button
                                type="button"
                                onClick={resend}
                                className="hover:text-foreground underline-offset-4 hover:underline"
                                disabled={resent}
                            >
                                {resent ? 'New code sent' : 'Resend code'}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </AuthLayout>
    );
}
