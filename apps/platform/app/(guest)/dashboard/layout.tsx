import type { Metadata } from "next";

/** Logged-in dashboards must not be indexed. */
export const metadata: Metadata = {
    robots: { index: false, follow: false },
};

export default function DashboardLayout({ children }: { children: React.ReactNode }) {
    return children;
}
