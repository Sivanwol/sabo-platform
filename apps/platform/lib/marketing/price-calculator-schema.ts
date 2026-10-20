import { z } from 'zod';

export const shipmentTypes = ['envelope', 'package', 'large'] as const;

export type ShipmentType = (typeof shipmentTypes)[number];

export const priceCalculatorSchema = z
    .object({
        pickupCityId: z.number().int().positive({
            error: 'pickupRequired',
        }),
        dropoffCityId: z.number().int().positive({
            error: 'dropoffRequired',
        }),
        shipmentType: z.enum(shipmentTypes, {
            error: 'shipmentRequired',
        }),
    })
    .superRefine((value, ctx) => {
        if (value.pickupCityId === value.dropoffCityId) {
            ctx.addIssue({
                code: 'custom',
                path: ['dropoffCityId'],
                message: 'citiesMustDiffer',
            });
        }
    });

export type PriceCalculatorInput = z.infer<typeof priceCalculatorSchema>;
