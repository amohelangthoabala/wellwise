import type { ImgHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

/** The WellWise mark, cut square from the logo. */
export default function AppLogoIcon({
    className,
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src="/icons/icon-192.png"
            alt=""
            {...props}
            className={cn('aspect-square rounded-md object-cover', className)}
        />
    );
}
