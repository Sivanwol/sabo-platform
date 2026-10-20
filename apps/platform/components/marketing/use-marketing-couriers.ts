"use client";

import { useEffect, useState } from "react";

import {
    fetchMarketingCouriersClient,
    type MarketingCourierPayload,
} from "@/lib/load-marketing";

type MarketingCouriersState = {
    data: MarketingCourierPayload | null;
    isLoading: boolean;
    error: string | null;
};

export function useMarketingCouriers(): MarketingCouriersState {
    const [state, setState] = useState<MarketingCouriersState>({
        data: null,
        isLoading: true,
        error: null,
    });

    useEffect(() => {
        let cancelled = false;

        void fetchMarketingCouriersClient()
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
                                : "Failed to load marketing couriers",
                    });
                }
            });

        return () => {
            cancelled = true;
        };
    }, []);

    return state;
}
