import { describe, expect, it } from "vitest";
import type { MarketingAdvertiserCourier } from "./load-marketing";
import {
    courierStats,
    filterCouriers,
    nearestCity,
    scheduleLayout,
} from "./advertiser-courier-search";

const cities = [
    { name: "תל אביב", lat: 32.0853, lng: 34.7818 },
    { name: "חיפה", lat: 32.794, lng: 34.9896 },
    { name: "אילת", lat: null, lng: null },
];

function courier(
    overrides: Partial<MarketingAdvertiserCourier>,
): MarketingAdvertiserCourier {
    return {
        id: "c",
        name: "n",
        city: "תל אביב",
        vehicles: ["private_car"],
        rating: "4.8",
        hours: [],
        delivery_times: [],
        ...overrides,
    } as MarketingAdvertiserCourier;
}

describe("advertiser courier search", () => {
    it("picks the nearest city and skips cities without coordinates", () => {
        expect(nearestCity(cities, 32.1, 34.8)?.name).toBe("תל אביב");
        expect(nearestCity(cities, 32.8, 35)?.name).toBe("חיפה");
    });

    it("returns null when every city is out of range", () => {
        expect(nearestCity(cities, 29.55, 34.95)).toBeNull();
    });

    it("filters by city and by any selected vehicle", () => {
        const pool = [
            courier({ id: "a", city: "תל אביב", vehicles: ["private_car"] }),
            courier({ id: "b", city: "חיפה", vehicles: ["motorcycle"] }),
        ];

        expect(filterCouriers(pool, { cityName: "", vehicleIds: [] })).toHaveLength(2);
        expect(
            filterCouriers(pool, { cityName: "חיפה", vehicleIds: [] }).map((c) => c.id),
        ).toEqual(["b"]);
        expect(
            filterCouriers(pool, {
                cityName: "",
                vehicleIds: ["private_car", "motorcycle"],
            }),
        ).toHaveLength(2);
        expect(filterCouriers(pool, { cityName: "אילת", vehicleIds: [] })).toEqual([]);
        expect(
            filterCouriers(pool, { cityName: "תל אביב - יפו", vehicleIds: [] }).map((c) => c.id),
        ).toEqual(["a"]);
    });

    it("chooses the schedule layout and computes stats", () => {
        const slot = { key: "k", label: "l", range: "r" };

        expect(scheduleLayout({ hours: [slot, slot, slot], delivery_times: [slot] })).toBe("hours");
        expect(scheduleLayout({ hours: [slot], delivery_times: [slot] })).toBe("delivery_times");
        expect(scheduleLayout({ hours: [slot], delivery_times: [] })).toBe("hours");
        expect(courierStats([courier({ rating: "5" }), courier({ rating: "4", city: "חיפה" })])).toEqual({
            count: 2,
            rating: "4.5",
            cities: 2,
        });
    });
});
