import type { ImgHTMLAttributes } from 'react';

export default function AppLogoIcon({
    alt = '',
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return <img src="/images/app-logo.png" alt={alt} {...props} />;
}
