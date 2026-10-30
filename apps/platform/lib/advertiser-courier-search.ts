import type { MarketingAdvertiserCourier } from "./load-marketing";

type CityWithCoords = {
    name: string;
    lat: number | null;
    lng: number | null;
};

/** A visitor farther than this from every active city gets "outside the service area". */
export const NEAREST_CITY_MAX_KM = 50;

const EARTH_RADIUS_KM = 6371;

function toRadians(degrees: number): number {
    return (degrees * Math.PI) / 180;
}

export function distanceKm(
    fromLat: number,
    fromLng: number,
    toLat: number,
    toLng: number,
): number {
    const dLat = toRadians(toLat - fromLat);
    const dLng = toRadians(toLng - fromLng);
    const a =
        Math.sin(dLat / 2) ** 2 +
        Math.cos(toRadians(fromLat)) *
            Math.cos(toRadians(toLat)) *
            Math.sin(dLng / 2) ** 2;

    return 2 * EARTH_RADIUS_KM * Math.asin(Math.sqrt(a));
}

/** Closest city with coordinates inside NEAREST_CITY_MAX_KM, or null. */
export function nearestCity<C extends CityWithCoords>(
    cities: C[],
    lat: number,
    lng: number,
): C | null {
    let best: C | null = null;
    let bestKm = NEAREST_CITY_MAX_KM;

    for (const city of cities) {
        if (city.lat === null || city.lng === null) {
            continue;
        }

        const km = distanceKm(lat, lng, city.lat, city.lng);

        if (km <= bestKm) {
            best = city;
            bestKm = km;
        }
    }

    return best;
}

export type CourierQuery = { cityName: string; vehicleIds: string[] };

/**
 * ponytail: mock filter over the payload pool. Upgrade to a domain query over
 * courier profiles by city and vehicle once that RPC exists.
 */
export function filterCouriers(
    pool: MarketingAdvertiserCourier[],
    { cityName, vehicleIds }: CourierQuery,
): MarketingAdvertiserCourier[] {
    return pool.filter(
        (courier) =>
            (!cityName ||
                courier.city.includes(cityName) ||
                cityName.includes(courier.city)) &&
            (vehicleIds.length === 0 ||
                courier.vehicles.some((id) => vehicleIds.includes(id))),
    );
}

/**
 * Figma shows two profile layouts. Full-day coverage reads as working hours,
 * anything shorter reads as delivery windows.
 * ponytail: derived from the pool; the domain should send an explicit schedule kind.
 */
export function scheduleLayout(
    courier: Pick<MarketingAdvertiserCourier, "hours" | "delivery_times">,
): "hours" | "delivery_times" {
    return courier.hours.length >= 3 || courier.delivery_times.length === 0
        ? "hours"
        : "delivery_times";
}

export function courierStats(couriers: MarketingAdvertiserCourier[]) {
    const ratings = couriers
        .map((courier) => Number.parseFloat(courier.rating))
        .filter((value) => Number.isFinite(value));
    const average =
        ratings.length > 0
            ? ratings.reduce((sum, value) => sum + value, 0) / ratings.length
            : null;

    return {
        count: couriers.length,
        rating: average === null ? "–" : average.toFixed(1),
        cities: new Set(couriers.map((courier) => courier.city)).size,
    };
}
