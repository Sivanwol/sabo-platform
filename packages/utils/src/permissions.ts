import { createAccessControl } from "better-auth/plugins/access";
import { defaultStatements, adminAc } from "better-auth/plugins/admin/access";

const statement = {
    ...defaultStatements,
    project: [
        "backoffice:access",
        "backoffice:billing",
        "backoffice:support",
        "backoffice:users:impersonate",
        "backoffice:users",
        "backoffice:platform",
        "platform:access",
        "platform:business",
        "platform:delivery",
        "platform:deliveryBusiness",
        "platform:users",
        "platform:guest",
    ],
} as const;

export const ac = createAccessControl(statement);

export const adminUser = ac.newRole({
    project: [
        "backoffice:access",
        "backoffice:billing",
        "backoffice:support",
        "backoffice:users:impersonate",
        "backoffice:users",
        "backoffice:platform",
    ],
    ...adminAc.statements,
});

export const supportUser = ac.newRole({
    project: [
        "backoffice:support",
        "backoffice:users",
    ],
    ...adminAc.statements,
});
export const deliveryUser = ac.newRole({
    project: [
        "platform:delivery"
    ],
});

export const guestDeliveryUser = ac.newRole({
    project: ["platform:guest", "platform:delivery"],
});

export const deliveryBusinessUser = ac.newRole({
    project: [
        "platform:deliveryBusiness"
    ],
});

export const guestDeliveryBusinessUser = ac.newRole({
    project: ["platform:guest", "platform:deliveryBusiness"],
});
export const businessUser = ac.newRole({
    project: ["platform:business"],
});
export const guestBusinessUser = ac.newRole({
    project: ["platform:guest", "platform:business"],
});
export const normalUser = ac.newRole({
    project: ["platform:users"],
});
export const guestNormalUser = ac.newRole({
    project: ["platform:guest", "platform:users"],
});