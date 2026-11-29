import { HTMLAttributes } from 'react';

export default function AppLogoIcon({
    className = '',
    lightOnDark = false,
    ...props
}: HTMLAttributes<HTMLSpanElement> & { lightOnDark?: boolean }) {
    return (
        <span
            {...props}
            className={`inline-flex aspect-square items-center justify-center overflow-hidden rounded-md ${className}`}
        >
            <img
                src="/jaesir-freelancer-logo.png"
                alt=""
                className={`size-full scale-[2.5] object-contain ${lightOnDark ? 'brightness-0 invert' : ''}`}
            />
        </span>
    );
}
