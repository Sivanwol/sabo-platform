import { describe, expect, it } from "vitest";
import { ServiceCode } from "@sabo/ts-contracts";
import { readEnvelope } from "./envelope";
import { marketingHomePayloadSchema } from "./load-marketing";

describe("load-marketing", () => {
    it("parses a minimal home payload from the envelope data", () => {
        const data = readEnvelope(
            {
                status: true,
                service: ServiceCode.GUEST_MARKETING_HOME_SHOW,
                data: {
                    contact: { email: null, phone: null },
                    carousel_interval_seconds: 40,
                    packages: {
                        courier: [],
                        customer: [],
                        section: {
                            heading: "מחירים",
                            subheading: "",
                            vat_note: "",
                            monthly_label: "חודשי",
                            yearly_label: "שנתי",
                            default_period: "monthly",
                        },
                        recommendation: {
                            label: "",
                            min_ils: null,
                            max_ils: null,
                            disclaimer: "",
                        },
                    },
                    faqs: [],
                    recommendations: [],
                    cities: [],
                    deliveries: {
                        active_count: 0,
                        cities: [],
                        locations: [],
                        items: [],
                    },
                    couriers: [],
                    filters: { city_id: null, q: null },
                },
                errors: [],
            },
            ServiceCode.GUEST_MARKETING_HOME_SHOW,
        );

        const parsed = marketingHomePayloadSchema.parse(data);
        expect(parsed.carousel_interval_seconds).toBe(40);
    });
});
