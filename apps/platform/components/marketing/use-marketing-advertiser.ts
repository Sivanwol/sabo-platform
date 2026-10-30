"use client";

import { useEffect, useState } from "react";

import {
    fetchMarketingAdvertiserClient,
    type MarketingAdvertiserPayload,
} from "@/lib/load-marketing";

type MarketingAdvertiserState = {
    data: MarketingAdvertiserPayload | null;
    isLoading: boolean;
    error: string | null;
};

export function useMarketingAdvertiser(): MarketingAdvertiserState {
    const [state, setState] = useState<MarketingAdvertiserState>({
        data: null,
        isLoading: true,
        error: null,
    });

    useEffect(() => {
        let cancelled = false;

        void fetchMarketingAdvertiserClient()
            .then((data) => {
                if (!cancelled) {
                    setState({ data, isLoading: false, error: null });
                }
            })
            .catch((error: unknown) => {
                if (!cancelled) {
                    setState({
                        data: null,
                        isLoading: false,
                        error:
                            error instanceof Error
                                ? error.message
                                : "Failed to load marketing advertiser",
                    });
                }
            });

        return () => {
            cancelled = true;
        };
    }, []);

    return state;
}
