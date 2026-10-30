import { ServiceCode } from "@sabo/ts-contracts";
import { z } from "zod";
import { correlationHeaders } from "./correlation";
import { readEnvelope, type Envelope } from "./envelope";

const billingPeriodSchema = z.enum(["monthly", "yearly"]);

const packagePricingSchema = z.object({
    price_ils: z.number().nullable(),
    period_label: z.string(),
    price_note: z.string(),
    discount_percent: z.number().nullable().optional(),
    final_price_ils: z.number().nullable().optional(),
    original_price_ils: z.number().nullable().optional(),
});

const marketingPackageSchema = z.object({
    title: z.string(),
    subtitle: z.string(),
    featured: z.boolean(),
    badge_label: z.string(),
    features: z.array(z.string()),
    cta_label: z.string(),
    details_label: z.string().optional().default(""),
    details_url: z.string().optional().default(""),
    pricing: z.record(billingPeriodSchema, packagePricingSchema),
});

const packagesSectionSchema = z.object({
    heading: z.string(),
    subheading: z.string(),
    vat_note: z.string(),
    monthly_label: z.string(),
    yearly_label: z.string(),
    default_period: billingPeriodSchema,
});

const packageRecommendationSchema = z.object({
    label: z.string(),
    min_ils: z.number().nullable(),
    max_ils: z.number().nullable(),
    disclaimer: z.string(),
});

const promoSchema = z.object({
    enabled: z.boolean(),
    title: z.string(),
    subtitle: z.string(),
    period: z.enum(["monthly", "yearly", "both"]),
});

const faqItemSchema = z.object({
    id: z.number(),
    question: z.string(),
    answer: z.string(),
    image_url: z.string().nullable().optional(),
});

const recommendationItemSchema = z.object({
    id: z.number(),
    body: z.string(),
    name: z.string(),
    type: z.string(),
    title: z.string(),
    logo_url: z.string().nullable(),
});

const deliveryItemSchema = z.object({
    id: z.string(),
    public_number: z.union([z.number(), z.string()]),
    title: z.string(),
    city: z.string().nullable(),
    pickup: z.string().nullable(),
    destination: z.string().nullable(),
    compensation_amount_minor: z.number(),
    compensation_currency: z.string(),
    weight_kg: z.union([z.number(), z.string()]).nullable(),
    deadline_label: z.string().optional(),
    offers_label: z.string().optional(),
});

const courierItemSchema = z.object({
    id: z.string(),
    name: z.string(),
    city: z.string().nullable(),
    bio: z.string(),
    profile_image_url: z.string().nullable(),
    vehicles: z.array(z.string()),
});

const citySchema = z.object({
    id: z.number(),
    name: z.string(),
    lat: z.number().nullable(),
    lng: z.number().nullable(),
});

const deliveryCitySchema = z.object({
    id: z.number(),
    name: z.string(),
});

const adPreviewOfferSchema = z.object({
    name: z.string(),
    trips: z.string(),
    eta: z.string(),
    weight: z.string(),
    price: z.string(),
    rating: z.string(),
});

const workStatSchema = z.object({
    key: z.enum(["rating", "published", "active", "price"]),
    label: z.string(),
    value: z.string(),
    note: z.string(),
    shekel: z.boolean(),
});

const workDashboardSchema = z.object({
    stats: z.array(workStatSchema),
    monthly_chart: z.object({
        title: z.string(),
        points: z.array(
            z.object({
                month_key: z.string(),
                value: z.number(),
            }),
        ),
    }),
    available_job: z.object({
        id: z.string(),
        from: z.string(),
        to: z.string(),
        deadline: z.string(),
        weight: z.string(),
        amount: z.string(),
    }),
    upcoming_jobs: z.array(
        z.object({
            badge: z.enum(["red", "dark", "gray"]),
            day: z.string(),
            time: z.string(),
            from: z.string(),
            to: z.string(),
            deadline: z.string(),
            weight: z.string(),
            price: z.string(),
        }),
    ),
});

export const marketingHomePayloadSchema = z.object({
    contact: z.object({
        email: z.string().nullable(),
        phone: z.string().nullable(),
    }),
    carousel_interval_seconds: z.number(),
    packages: z.object({
        courier: z.array(marketingPackageSchema),
        customer: z.array(marketingPackageSchema),
        section: packagesSectionSchema,
        recommendation: packageRecommendationSchema,
    }),
    promo: promoSchema.optional(),
    faqs: z.array(faqItemSchema),
    recommendations: z.array(recommendationItemSchema),
    cities: z.array(citySchema),
    deliveries: z.object({
        active_count: z.number(),
        cities: z.array(deliveryCitySchema),
        locations: z.array(z.string()),
        items: z.array(deliveryItemSchema),
    }),
    couriers: z.array(courierItemSchema),
    filters: z.object({
        city_id: z.number().nullable(),
        q: z.string().nullable(),
    }),
});

const howItWorksOptionSchema = z.object({
    label: z.string(),
    image_url: z.string().optional(),
    description: z.string().optional(),
});

const howItWorksAdSchema = z.object({
    title: z.string(),
    pickup: z.string().nullable(),
    dropoff: z.string().nullable(),
    route_note: z.string().nullable(),
    price_ils: z.number(),
    when_date: z.string(),
    when_time: z.string(),
    is_urgent: z.boolean(),
    package_count: z.number().nullable(),
});

const howItWorksProfileSchema = z.object({
    name: z.string(),
    bio: z.string(),
    rating: z.number(),
    rating_count: z.number(),
    extra_faces: z.number(),
    vehicle: z.string(),
    joined_label: z.string(),
    joined_date: z.string(),
    photo_url: z.string(),
    face_urls: z.array(z.string()),
    courier_id: z.string().optional(),
});

const howItWorksStepSchema = z.object({
    key: z.enum(["register", "offers", "earn"]),
    title: z.string(),
    body: z.string(),
    card_title: z.string().optional(),
    card_body: z.string().optional(),
    cta_label: z.string(),
    dialog_title: z.string().optional(),
    dialog_subtitle: z.string().optional(),
    offer_label: z.string().optional(),
    take_label: z.string().optional(),
    send_offer_label: z.string().optional(),
    options: z.array(howItWorksOptionSchema).optional(),
    ads: z.array(howItWorksAdSchema).optional(),
    offer_courier_ids: z.array(z.string()).optional(),
    chosen_courier_id: z.string().optional(),
    profile: howItWorksProfileSchema.optional(),
});

export const howItWorksSchema = z.object({
    steps: z.array(howItWorksStepSchema).length(3),
});

const advertiserOfferSchema = adPreviewOfferSchema.extend({
    courier_id: z.string(),
    photo_url: z.string().optional(),
    lowest_price: z.boolean().optional(),
    courier_pending: z.boolean().optional(),
});

const advertiserCourierSchema = z.object({
    id: z.string(),
    name: z.string(),
    city: z.string(),
    bio: z.string(),
    photo_url: z.string(),
    card_image_url: z.string().optional(),
    profile_image_url: z.string().optional(),
    vehicles: z.array(z.string()),
    vehicle_label: z.string(),
    trips: z.string(),
    trips_count: z.number(),
    eta: z.string(),
    weight: z.string(),
    weight_label: z.string(),
    price: z.string(),
    rating: z.string(),
    rating_count: z.number(),
    extra_faces: z.number(),
    joined_label: z.string(),
    joined_date: z.string(),
    work_area: z.string(),
    load_capacity: z.string(),
    hours: z.array(
        z.object({
            key: z.string(),
            label: z.string(),
            range: z.string(),
        }),
    ),
    delivery_times: z.array(
        z.object({
            key: z.string(),
            label: z.string(),
            range: z.string(),
        }),
    ),
    shipment_types: z.array(z.string()),
    tenure_years: z.number(),
    face_urls: z.array(z.string()),
});

const vehicleTypeSchema = z.object({
    id: z.string(),
    label: z.string(),
    icon_url: z.string(),
});

export const marketingCourierPayloadSchema = marketingHomePayloadSchema.extend({
    faq_highlights: z.array(faqItemSchema),
    how_it_works: howItWorksSchema,
    ad_preview: z.object({
        offers: z.array(adPreviewOfferSchema),
    }),
    work_dashboard: workDashboardSchema,
});

export const marketingAdvertiserPayloadSchema = marketingHomePayloadSchema.extend({
    faq_highlights: z.array(faqItemSchema),
    how_it_works: howItWorksSchema,
    ad_preview: z.object({
        offers: z.array(advertiserOfferSchema),
        closing: z.string().optional(),
    }),
    work_dashboard: workDashboardSchema,
    couriers_pool: z.array(advertiserCourierSchema),
    vehicle_types: z.array(vehicleTypeSchema),
});

export type MarketingHomePayload = z.infer<typeof marketingHomePayloadSchema>;
export type MarketingCourierPayload = z.infer<typeof marketingCourierPayloadSchema>;
export type MarketingAdvertiserPayload = z.infer<
    typeof marketingAdvertiserPayloadSchema
>;
export type MarketingHowItWorks = z.infer<typeof howItWorksSchema>;
export type MarketingHowItWorksStep = z.infer<typeof howItWorksStepSchema>;
export type MarketingHowItWorksStepKey = MarketingHowItWorksStep["key"];
export type MarketingAdvertiserCourier = z.infer<typeof advertiserCourierSchema>;
export type MarketingVehicleType = z.infer<typeof vehicleTypeSchema>;

async function fetchMarketing<T>(
    path: string,
    service: number,
    schema: z.ZodType<T>,
): Promise<T> {
    const base = process.env.PLATFORM_API_URL;

    if (!base) {
        throw new Error("PLATFORM_API_URL is not configured");
    }

    const response = await fetch(`${base}${path}`, {
        headers: correlationHeaders(),
        next: { tags: ["marketing"] },
    });

    let body: Envelope<T>;
    try {
        body = (await response.json()) as Envelope<T>;
    } catch {
        throw new Error(`marketing ${path} returned non-JSON (${response.status})`);
    }

    const data = readEnvelope(body, service);

    return schema.parse(data);
}

export async function loadMarketingHome(): Promise<MarketingHomePayload> {
    return fetchMarketing(
        "/api/marketing/home",
        ServiceCode.GUEST_MARKETING_HOME_SHOW,
        marketingHomePayloadSchema,
    );
}

export async function loadMarketingCouriers(): Promise<MarketingCourierPayload> {
    return fetchMarketing(
        "/api/marketing/couriers",
        ServiceCode.GUEST_MARKETING_COURIER_SHOW,
        marketingCourierPayloadSchema,
    );
}

export async function loadMarketingAdvertiser(): Promise<MarketingAdvertiserPayload> {
    return fetchMarketing(
        "/api/marketing/advertiser",
        ServiceCode.GUEST_MARKETING_ADVERTISER_SHOW,
        marketingAdvertiserPayloadSchema,
    );
}

/** Browser-visible fetch for /shaliach — uses the host-mapped API URL. */
export async function fetchMarketingCouriersClient(): Promise<MarketingCourierPayload> {
    const base = process.env.NEXT_PUBLIC_PLATFORM_API_URL;

    if (!base) {
        throw new Error("NEXT_PUBLIC_PLATFORM_API_URL is not configured");
    }

    const response = await fetch(`${base}/api/marketing/couriers`);
    const body = (await response.json()) as Envelope<MarketingCourierPayload>;
    const data = readEnvelope(body, ServiceCode.GUEST_MARKETING_COURIER_SHOW);

    return marketingCourierPayloadSchema.parse(data);
}

/** Browser-visible fetch for /esek — same host-mapped URL as couriers. */
export async function fetchMarketingAdvertiserClient(): Promise<MarketingAdvertiserPayload> {
    const base = process.env.NEXT_PUBLIC_PLATFORM_API_URL;

    if (!base) {
        throw new Error("NEXT_PUBLIC_PLATFORM_API_URL is not configured");
    }

    const response = await fetch(`${base}/api/marketing/advertiser`);
    let body: Envelope<MarketingAdvertiserPayload>;
    try {
        body = (await response.json()) as Envelope<MarketingAdvertiserPayload>;
    } catch {
        throw new Error(
            `marketing /api/marketing/advertiser returned non-JSON (${response.status})`,
        );
    }
    const data = readEnvelope(body, ServiceCode.GUEST_MARKETING_ADVERTISER_SHOW);

    return marketingAdvertiserPayloadSchema.parse(data);
}
