import { HTMLAttributes } from 'react';

export default function AppLogoIcon({
    className = '',
    lightOnDark = false,
    themeAware = false,
    ...props
}: HTMLAttributes<HTMLSpanElement> & { lightOnDark?: boolean; themeAware?: boolean }) {
    return (
        <span
            {...props}
            className={`inline-flex aspect-square items-center justify-center overflow-hidden rounded-md ${className}`}
        >
            <img
                src="/jaesir-freelancer-logo.png"
                alt=""
                className={`size-full scale-[2.5] object-contain ${
                    lightOnDark ? 'brightness-0 invert' : themeAware ? 'dark:brightness-0 dark:invert' : ''
                }`}
            />
        </span>
    );
}
