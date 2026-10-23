'use client';

import type { FC } from 'react';
import { motion } from 'motion/react';
import { useState } from 'react';
import { useBlockMotion } from '../motion';
import type { YouTubeProps } from '../types';

export const YouTubeBlock: FC<YouTubeProps> = ({ video_id }) => {
    const { reveal, transition } = useBlockMotion();
    const [active, setActive] = useState(false);
    const thumb = `https://i.ytimg.com/vi/${video_id}/hqdefault.jpg`;

    return (
        <motion.div
            {...reveal}
            transition={transition}
            className="px-4 py-6 md:px-8"
        >
            <div className="relative aspect-video overflow-hidden rounded-xl bg-black">
                {active ? (
                    <iframe
                        title="YouTube video"
                        src={`https://www.youtube-nocookie.com/embed/${video_id}?autoplay=1`}
                        className="h-full w-full"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowFullScreen
                    />
                ) : (
                    <button
                        type="button"
                        className="group relative h-full w-full"
                        onClick={() => setActive(true)}
                        aria-label="נגן סרטון"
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
