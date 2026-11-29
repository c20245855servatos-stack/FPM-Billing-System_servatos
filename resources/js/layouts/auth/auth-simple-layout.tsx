import AppLogoIcon from '@/components/app-logo-icon';
import { Link } from '@inertiajs/react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';

interface AuthLayoutProps {
    children: React.ReactNode;
    name?: string;
    title?: string;
    description?: string;
}

export default function AuthSimpleLayout({ children, title, description }: AuthLayoutProps) {
    return (
        <div className="flex min-h-svh flex-col items-center justify-center bg-background p-6 md:p-10">
            <Card className="w-full max-w-md border-border shadow-xl shadow-[#1C2541]/5">
                <CardHeader className="items-center text-center">
                    <Link href={route('home')} className="mb-3 flex flex-col items-center gap-2 font-medium">
                        <AppLogoIcon className="size-12" />
                        <span className="font-semibold">Jaesir Freelancer</span>
                    </Link>
                    <CardTitle className="text-xl">{title}</CardTitle>
                    <CardDescription>{description}</CardDescription>
                </CardHeader>
                <CardContent>
                    {children}
                </CardContent>
            </Card>
        </div>
    );
}
