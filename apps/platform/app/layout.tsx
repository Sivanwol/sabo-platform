import type { Metadata } from "next";
import { MotionRoot } from "@/components/motion/MotionRoot";
import "./globals.css";

export const metadata: Metadata = {
    title: "Sabo",
    description: "לוח משלוחים",
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
    return (
        <html lang="he" dir="rtl">
            <body>
                <MotionRoot>
                    <main>{children}</main>
                </MotionRoot>
            </body>
        </html>
    );
}
