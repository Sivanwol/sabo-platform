/** Guest marketing route map (Next paths, not platform-api). */
export type MarketingHomeRoutes = {
    home: string;
    couriers: string;
    advertisers: string;
    /** Until a real board page exists, point at the deliveries showcase. */
    board: string;
    login: string;
    register: string;
    registerCourier: string;
    registerBusiness: string;
    terms: string;
    privacy: string;
    cookies: string;
};

export function marketingRoutes(): MarketingHomeRoutes {
    return {
        home: "/",
        couriers: "/shaliach",
        advertisers: "/esek",
        board: "/#deliveries",
        login: "/login",
        register: "/register",
        registerCourier: "/register/shaliach",
        registerBusiness: "/register/esek",
        terms: "/terms",
        privacy: "/privacy",
        cookies: "/cookies",
    };
}
