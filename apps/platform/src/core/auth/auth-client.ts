import { betterAuth } from "better-auth";
import { adminClient, emailOTPClient, multiSessionClient, organizationClient, twoFactorClient } from "better-auth/client/plugins";
import { nextCookies } from "better-auth/next-js";
import { passkeyClient } from "better-auth/plugins/passkey";

export const auth = betterAuth({
    //...your config
    plugins: [
        passkeyClient(),
        emailOTPClient(),
        twoFactorClient(),
        adminClient(),
        organizationClient(),
        multiSessionClient(),
        nextCookies(),
    ] // make sure this is the last plugin in the array
})