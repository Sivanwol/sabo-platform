import { betterAuth } from "better-auth"
import { prismaAdapter } from "better-auth/adapters/prisma"
import { emailOTP, jwt, multiSession, organization } from "better-auth/plugins"
import { admin } from "better-auth/plugins/admin"
import { passkey } from "better-auth/plugins/passkey"
import { twoFactor } from "better-auth/plugins/two-factor"
import { prisma } from "../db"
import { expo } from "@better-auth/expo"

export const auth = betterAuth({
    appName: "Freelance Sync", // provide your app name. It'll be used as an issuer.

    database: prismaAdapter(prisma, {
        provider: "postgresql"
    }),
    plugins: [
        admin(),
        organization(),
        jwt(),
        expo(),
        emailOTP({
            async sendVerificationOTP({ email, otp, type }) {
                // Implement the sendVerificationOTP method to send the OTP to the user's email address
            },
        }),
        multiSession({
            maximumSessions: 3
        }),
        passkey(),
        twoFactor()
    ],
    emailAndPassword: {
        enabled: true,
    },
    rateLimit: {
        window: 10, // time window in seconds
        max: 100, // max requests in the window
    },
    session: {
        expiresIn: 60 * 60 * 24 * 7, // 7 days
        updateAge: 60 * 60 * 24 // 1 day (every 1 day the session expiration is updated)
    },
    socialProviders: {
        google: {
            clientId: process.env.GOOGLE_CLIENT_ID as string,
            clientSecret: process.env.GOOGLE_CLIENT_SECRET as string,
        },
        facebook: {
            clientId: process.env.FACEBOOK_CLIENT_ID as string,
            clientSecret: process.env.FACEBOOK_CLIENT_SECRET as string,
        },
    },
})