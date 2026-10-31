import type { Metadata } from "next";
import { ImpersonationBanner } from "@/components/auth/impersonation-banner";
import { MotionRoot } from "@/components/motion/MotionRoot";
import "./globals.css";

export const metadata: Metadata = {
    metadataBase: new URL(
        process.env.NEXT_PUBLIC_SITE_URL ?? "http://localhost:3000",
    ),
    title: "Sabo",
    description: "לוח משלוחים",
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
    return (
        <html lang="he" dir="rtl">
            <body>
                <MotionRoot>
                    <ImpersonationBanner />
                    <main>{children}</main>
                </MotionRoot>
            </body>
        </html>
    );
}
