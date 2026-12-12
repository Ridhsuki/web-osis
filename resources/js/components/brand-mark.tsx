import { useId } from 'react';
import type { SVGAttributes } from 'react';
import { cn } from '@/lib/utils';

type BrandMarkProps = SVGAttributes<SVGElement> & {
    decorative?: boolean;
    label?: string;
};

export default function BrandMark({
    className,
    decorative = false,
    label = "Logo Balqis Pesantren Baitul Qur'an Islamic School Yogyakarta",
    ...props
}: BrandMarkProps) {
    const id = useId();
    const ringGradientId = `${id}-ring`;
    const innerGradientId = `${id}-inner`;

    return (
        <svg
            viewBox="0 0 120 120"
            xmlns="http://www.w3.org/2000/svg"
            className={cn('shrink-0', className)}
            role={decorative ? undefined : 'img'}
            aria-label={decorative ? undefined : label}
            aria-hidden={decorative ? true : undefined}
            {...props}
        >
            <defs>
                <linearGradient
                    id={ringGradientId}
                    x1="15%"
                    y1="10%"
                    x2="85%"
                    y2="90%"
                >
                    <stop offset="0%" stopColor="#167A34" />
                    <stop offset="50%" stopColor="#6AB52F" />
                    <stop offset="100%" stopColor="#147330" />
                </linearGradient>
                <radialGradient id={innerGradientId} cx="50%" cy="45%" r="55%">
                    <stop offset="45%" stopColor="#FFFFFF" />
                    <stop offset="100%" stopColor="#E4E7EB" />
                </radialGradient>
            </defs>

            {/* Outer Green Circular Ring */}
            <circle cx="60" cy="60" r="57" fill={`url(#${ringGradientId})`} />
            {/* Inner Bevel & Radial Light Canvas */}
            <circle cx="60" cy="60" r="48.5" fill="#CBD5E1" />
            <circle cx="60" cy="60" r="47" fill={`url(#${innerGradientId})`} />

            {/* Rising Green Silhouette & Leaf */}
            <path
                d="M58 59 C56 44, 47 34, 34 30 C45 35, 53 45, 56 59 Z"
                fill="#77BC2E"
            />
            <path
                d="M59 59 C60 44, 57 32, 49 25 C56 29, 62 38, 61 59 Z"
                fill="#147632"
            />
            <path
                d="M52 24 C50 18, 53 13, 56 11 C57 16, 56 21, 52 24 Z"
                fill="#77BC2E"
            />

            {/* Open Book / Al-Qur'an Pages (Left) */}
            <path
                d="M57.5 60.5 C47 54.5, 34 51.5, 21.5 51.5"
                stroke="#187C35"
                strokeWidth="2"
                strokeLinecap="round"
                fill="none"
            />
            <path
                d="M57.5 61 C46 56.5, 34 54.5, 21.5 55"
                stroke="#55A931"
                strokeWidth="1.8"
                strokeLinecap="round"
                fill="none"
            />
            <path
                d="M57.5 61.8 C46 58.5, 34 57.5, 21.5 58.5"
                stroke="#187C35"
                strokeWidth="1.8"
                strokeLinecap="round"
                fill="none"
            />
            <path
                d="M57.5 62.5 C46 60.8, 34 60.8, 21.5 62.2"
                stroke="#55A931"
                strokeWidth="1.9"
                strokeLinecap="round"
                fill="none"
            />

            {/* Open Book / Al-Qur'an Pages (Right) */}
            <path
                d="M61.5 60.5 C72 54.5, 85 51.5, 97.5 51.5"
                stroke="#187C35"
                strokeWidth="2"
                strokeLinecap="round"
                fill="none"
            />
            <path
                d="M61.5 61 C73 56.5, 85 54.5, 97.5 55"
                stroke="#55A931"
                strokeWidth="1.8"
                strokeLinecap="round"
                fill="none"
            />
            <path
                d="M61.5 61.8 C73 58.5, 85 57.5, 97.5 58.5"
                stroke="#187C35"
                strokeWidth="1.8"
                strokeLinecap="round"
                fill="none"
            />
            <path
                d="M61.5 62.5 C73 60.8, 85 60.8, 97.5 62.2"
                stroke="#55A931"
                strokeWidth="1.9"
                strokeLinecap="round"
                fill="none"
            />

            {/* Balqis Wordmark & School Subtitle */}
            <text
                x="59.5"
                y="77.5"
                textAnchor="middle"
                fill="#147632"
                fontFamily="'Plus Jakarta Sans', 'Inter', sans-serif"
                fontWeight="800"
                fontSize="17.5"
                letterSpacing="-0.3"
            >
                balqis
            </text>
            <text
                x="59.5"
                y="85"
                textAnchor="middle"
                fill="#237D3B"
                fontFamily="'Inter', sans-serif"
                fontWeight="600"
                fontSize="4.1"
            >
                Pesantren Baitul Qur&apos;an Islamic School
            </text>
            <text
                x="59.5"
                y="90.5"
                textAnchor="middle"
                fill="#237D3B"
                fontFamily="'Inter', sans-serif"
                fontWeight="600"
                fontSize="4.2"
            >
                Yogyakarta
            </text>
        </svg>
    );
}
