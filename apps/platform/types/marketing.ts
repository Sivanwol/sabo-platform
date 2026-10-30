export type MarketingAudience = 'none' | 'customer' | 'courier';

/** Homepage audience toggles may pass the clicked control for scroll anchoring. */
export type MarketingAudienceChangeHandler = (
    audience: MarketingAudience,
    source?: HTMLElement | null,
) => void;

export type MarketingBillingPeriod = 'monthly' | 'yearly';

export type MarketingPackagePricing = {
    price_ils: number | null;
    period_label: string;
    price_note: string;
    discount_percent?: number | null;
    final_price_ils?: number | null;
    original_price_ils?: number | null;
};

export type MarketingPackage = {
    title: string;
    subtitle: string;
    featured: boolean;
    badge_label: string;
    features: string[];
    cta_label: string;
    details_label?: string;
    details_url?: string;
    pricing: Record<MarketingBillingPeriod, MarketingPackagePricing>;
};

export type MarketingPackagesSection = {
    heading: string;
    subheading: string;
    vat_note: string;
    monthly_label: string;
    yearly_label: string;
    default_period: MarketingBillingPeriod;
};

export type MarketingPackageRecommendation = {
    label: string;
    min_ils: number | null;
    max_ils: number | null;
    disclaimer: string;
};

export type MarketingPromo = {
    enabled: boolean;
    title: string;
    subtitle: string;
    period: MarketingBillingPeriod | 'both';
};

export type MarketingFaqItem = {
    id: number;
    question: string;
    answer: string;
    image_url?: string | null;
};

export type MarketingRecommendationItem = {
    id: number;
    body: string;
    name: string;
    type: string;
    title: string;
    logo_url: string | null;
};

export type MarketingDeliveryItem = {
    id: string;
    public_number: number | string;
    title: string;
    city: string | null;
    pickup: string | null;
    destination: string | null;
    compensation_amount_minor: number;
    compensation_currency: string;
    weight_kg: number | string | null;
    deadline_label?: string;
    offers_label?: string;
};

export type MarketingCourierItem = {
    id: string;
    name: string;
    city: string | null;
    bio: string;
    profile_image_url: string | null;
    vehicles: string[];
};

export type MarketingAdPreviewOffer = {
    name: string;
    trips: string;
    eta: string;
    weight: string;
    price: string;
    rating: string;
};

export type MarketingWorkStat = {
    key: 'rating' | 'published' | 'active' | 'price';
    label: string;
    value: string;
    note: string;
    shekel: boolean;
};

export type MarketingWorkDashboard = {
    stats: MarketingWorkStat[];
    monthly_chart: {
        title: string;
        points: Array<{ month_key: string; value: number }>;
    };
    available_job: {
        id: string;
        from: string;
        to: string;
        deadline: string;
        weight: string;
        amount: string;
    };
    upcoming_jobs: Array<{
        badge: 'red' | 'dark' | 'gray';
        day: string;
        time: string;
        from: string;
        to: string;
        deadline: string;
        weight: string;
        price: string;
    }>;
};

export type MarketingHomePayload = {
    contact: {
        email: string | null;
        phone: string | null;
        whatsapp?: string | null;
    };
    carousel_interval_seconds: 15 | 20 | 40 | number;
    packages: {
        courier: MarketingPackage[];
        customer: MarketingPackage[];
        section: MarketingPackagesSection;
        recommendation: MarketingPackageRecommendation;
    };
    promo?: MarketingPromo;
    faqs: MarketingFaqItem[];
    recommendations: MarketingRecommendationItem[];
    cities: Array<{ id: number; name: string; lat: number | null; lng: number | null }>;
    deliveries: {
        active_count: number;
        cities: Array<{ id: number; name: string }>;
        locations: string[];
        items: MarketingDeliveryItem[];
    };
    couriers: MarketingCourierItem[];
    filters: {
        city_id: number | null;
        q: string | null;
    };
};

export type MarketingHowItWorksStepKey = "register" | "offers" | "earn";

export type MarketingHowItWorksOption = {
    label: string;
    image_url?: string;
    description?: string;
};

export type MarketingHowItWorksAd = {
    title: string;
    pickup: string | null;
    dropoff: string | null;
    route_note: string | null;
    price_ils: number;
    when_date: string;
    when_time: string;
    is_urgent: boolean;
    package_count: number | null;
};

export type MarketingHowItWorksProfile = {
    name: string;
    bio: string;
    rating: number;
    rating_count: number;
    extra_faces: number;
    vehicle: string;
    joined_label: string;
    joined_date: string;
    photo_url: string;
    face_urls: string[];
};

export type MarketingHowItWorksStep = {
    key: MarketingHowItWorksStepKey;
    title: string;
    body: string;
    card_title?: string;
    card_body?: string;
    cta_label: string;
    offer_label?: string;
    take_label?: string;
    send_offer_label?: string;
    dialog_title?: string;
    dialog_subtitle?: string;
    options?: MarketingHowItWorksOption[];
    ads?: MarketingHowItWorksAd[];
    /** Advertiser page: couriers_pool ids behind the offers step and the earn step. */
    offer_courier_ids?: string[];
    chosen_courier_id?: string;
    profile?: MarketingHowItWorksProfile;
};

export type MarketingHowItWorks = {
    steps: MarketingHowItWorksStep[];
};

export type MarketingCourierPayload = MarketingHomePayload & {
    faq_highlights: MarketingFaqItem[];
    how_it_works: MarketingHowItWorks;
    ad_preview: { offers: MarketingAdPreviewOffer[] };
    work_dashboard: MarketingWorkDashboard;
};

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

/** Resolved per-page SEO from the back office (empty fields already fall back to the site-wide values). */
export type MarketingSeo = {
    title: string;
    description: string;
    keywords: string;
    og_title: string;
    og_description: string;
    og_image_url: string;
    canonical_url: string;
    noindex: boolean;
};

export type MarketingHomePageProps = {
    home: MarketingHomePayload;
    routes: MarketingHomeRoutes;
    seo: MarketingSeo;
};

export type MarketingCourierPageProps = {
    home: MarketingCourierPayload;
    routes: MarketingHomeRoutes;
    seo: MarketingSeo;
};
