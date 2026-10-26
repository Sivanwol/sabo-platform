'use client';

import type { FC } from 'react';
import { AnimatePresence, motion } from 'motion/react';
import { useState } from 'react';
import { useBlockMotion } from '../motion';
import { safeHref } from '../safe-href';
import type { CarouselProps } from '../types';

export const CarouselBlock: FC<CarouselProps> = ({ slides }) => {
    const { reveal, transition, reduced } = useBlockMotion();
    const [index, setIndex] = useState(0);
    const safeSlides = slides.filter(
        (candidate) => safeHref(candidate.src, 'image') !== undefined,
    );
    const slide = safeSlides[index];

    if (!slide) {
        return <></>;
    }

    const go = (next: number) => {
        setIndex((next + safeSlides.length) % safeSlides.length);
    };
    const safeSrc = safeHref(slide.src, 'image');

    if (!safeSrc) {
        return <></>;
    }

    return (
        <motion.div
            {...reveal}
            transition={transition}
            className="px-4 py-6 md:px-8"
        >
            <div className="relative overflow-hidden rounded-xl bg-sabo-surface-muted">
                <AnimatePresence mode="wait">
                    <motion.div
                        key={index}
                        initial={reduced ? false : { opacity: 0, x: 40 }}
                        animate={{ opacity: 1, x: 0 }}
                        exit={reduced ? undefined : { opacity: 0, x: -40 }}
                        transition={{ duration: reduced ? 0 : 0.35 }}
                    >
                        <img
                            src={safeSrc}
                            alt={slide.alt}
                            className="aspect-[16/9] w-full object-cover"
                            loading="lazy"
                        />
                        {slide.caption ? (
                            <p className="text-sabo-gray px-4 py-3 text-center text-sm">
                                {slide.caption}
                            </p>
                        ) : null}
                    </motion.div>
                </AnimatePresence>
                {safeSlides.length > 1 ? (
                    <div className="absolute inset-y-0 flex w-full items-center justify-between px-2">
                        <button
                            type="button"
                            className="text-sabo-black rounded-full bg-white/90 px-3 py-2 shadow focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-yellow"
                            onClick={() => go(index - 1)}
                            aria-label="הקודם"
                        >
                            ‹
                        </button>
                        <button
                            type="button"
                            className="text-sabo-black rounded-full bg-white/90 px-3 py-2 shadow focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-yellow"
                            onClick={() => go(index + 1)}
                            aria-label="הבא"
                        >
                            ›
                        </button>
                    </div>
                ) : null}
            </div>
        </motion.div>
    );
};
