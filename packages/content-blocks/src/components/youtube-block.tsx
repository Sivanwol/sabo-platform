'use client';

import type { FC } from 'react';
import { motion } from 'motion/react';
import { useState } from 'react';
import { useBlockMotion } from '../motion';
import type { YouTubeProps } from '../types';

export const YouTubeBlock: FC<YouTubeProps> = ({
    video_id,
    title = 'סרטון יוטיוב',
}) => {
    const { reveal, transition } = useBlockMotion();
    const [active, setActive] = useState(false);
    const thumb = `https://i.ytimg.com/vi/${video_id}/hqdefault.jpg`;
    const label = title.trim() === '' ? 'סרטון יוטיוב' : title.trim();

    return (
        <motion.div
            {...reveal}
            transition={transition}
            className="px-4 py-6 md:px-8"
        >
            <div className="relative aspect-video overflow-hidden rounded-xl bg-black">
                {active ? (
                    <iframe
                        title={label}
                        src={`https://www.youtube-nocookie.com/embed/${video_id}?autoplay=1`}
                        className="h-full w-full"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowFullScreen
                    />
                ) : (
                    <button
                        type="button"
                        className="group relative h-full w-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-yellow"
                        onClick={() => setActive(true)}
                        aria-label={`נגן: ${label}`}
                    >
                        <img
                            src={thumb}
                            alt=""
                            className="h-full w-full object-cover opacity-90 transition group-hover:opacity-100"
                        />
                        <span className="absolute inset-0 m-auto flex h-16 w-16 items-center justify-center rounded-full bg-sabo-red text-white shadow-lg transition group-hover:scale-105">
                            ▶
                        </span>
                    </button>
                )}
            </div>
        </motion.div>
    );
};
