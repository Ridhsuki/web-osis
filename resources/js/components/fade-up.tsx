import { useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type FadeUpProps = {
    children: ReactNode;
    delay?: number;
    className?: string;
    immediate?: boolean;
};

/**
 * Scroll-triggered entrance animation. Motion is disabled through Tailwind's
 * `motion-reduce` variants and the observer is skipped when the user prefers
 * reduced motion, so content is immediately visible. Pass `immediate` for
 * above-the-fold content that must paint without waiting for hydration.
 */
export default function FadeUp({
    children,
    delay = 0,
    className,
    immediate = false,
}: FadeUpProps) {
    const elementRef = useRef<HTMLDivElement>(null);
    const [isVisible, setIsVisible] = useState(immediate);

    useEffect(() => {
        const element = elementRef.current;

        if (!element || immediate) {
            return;
        }

        if (
            typeof IntersectionObserver === 'undefined' ||
            window.matchMedia('(prefers-reduced-motion: reduce)').matches
        ) {
            setIsVisible(true);

            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        setIsVisible(true);
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.08, rootMargin: '0px 0px -24px 0px' },
        );

        observer.observe(element);

        return () => observer.disconnect();
    }, [immediate]);

    return (
        <div
            ref={elementRef}
            style={
                !immediate && delay > 0
                    ? { transitionDelay: `${delay}ms` }
                    : undefined
            }
            className={cn(
                'transition-all duration-700 ease-out motion-reduce:transition-none',
                isVisible
                    ? 'translate-y-0 opacity-100'
                    : 'translate-y-6 opacity-0 motion-reduce:translate-y-0 motion-reduce:opacity-100',
                className,
            )}
        >
            {children}
        </div>
    );
}
