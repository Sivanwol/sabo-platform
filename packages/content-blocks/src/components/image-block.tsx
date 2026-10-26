'use client';

import type { FC } from 'react';
import { motion } from 'motion/react';
import { useBlockMotion } from '../motion';
import { safeHref } from '../safe-href';
import type { ImageProps } from '../types';

export const ImageBlock: FC<ImageProps> = ({
    src,
    alt,
    caption,
}) => {
    const { reveal, transition } = useBlockMotion();
    const safeSrc = safeHref(src, 'image');

    if (!safeSrc) {
        return <></>;
    }

    return (
        <motion.figure
            {...reveal}
            transition={transition}
            className="px-4 py-6 md:px-8"
        >
            <img
                src={safeSrc}
                alt={alt}
                className="h-auto w-full rounded-xl object-cover"
                loading="lazy"
            />
            {caption ? (
                <figcaption className="text-sabo-gray mt-2 text-center text-sm">
                    {caption}
                </figcaption>
            ) : null}
        </motion.figure>
    );
};
