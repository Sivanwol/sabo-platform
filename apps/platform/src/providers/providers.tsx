import { PostHogProvider } from "./postHogProvider";

export const Providers = ({ children }: { children: React.ReactNode }) => {
    return (
        <PostHogProvider>
            {children}
        </PostHogProvider>
    )
}