/** Guest marketing route map (Next paths, not platform-api). */
export type MarketingHomeRoutes = {
    home: string;
    couriers: string;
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
        board: "/esek",
        login: "/login",
        register: "/register",
        registerCourier: "/register/shaliach",
        registerBusiness: "/register/esek",
        terms: "/terms",
        privacy: "/privacy",
        cookies: "/cookies",
    };
}
