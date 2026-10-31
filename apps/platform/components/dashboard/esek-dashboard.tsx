"use client";

import {
    BottomBar,
    BTN_OUTLINE,
    BTN_PRIMARY,
    CARD,
    DashboardSlider,
    InfoGrid,
    SectionTitle,
    Soon,
    StatsCard,
    WelcomeHeader,
} from "@/components/dashboard/dashboard-parts";
import {
    BY_COURIER,
    BY_TYPE,
    ESEK_META,
    ESEK_PROFILE,
    POSTS,
    SLIDES_ESEK,
    type PostCard,
} from "@/components/dashboard/dashboard-mocks";
import { t } from "@/lib/i18n/he";
import { cn } from "@/lib/utils";

const CHIP: Record<PostCard["chipTone"], string> = {
    open: "bg-sabo-yellow text-sabo-dark",
    active: "bg-sabo-dark text-white",
    none: "bg-[#fde3e1] text-[#b3261e]",
    done: "bg-[#e3f3e6] text-[#1e7a34]",
};

function PostCardView({ post }: { post: PostCard }) {
    const rows: Array<[string, string]> = [
        [t("dashboard.posts.offersReceived"), post.offers],
        [t("dashboard.posts.contactExposures"), post.exposures],
        [t("dashboard.posts.averagePrice"), post.price],
    ];

    return (
        <article className="flex flex-col gap-3 rounded-[20px] bg-[#f8f8f8] p-5">
            <div className="flex items-center justify-between gap-2">
                <span className={cn("rounded-full px-3 py-1 text-[12px] font-medium", CHIP[post.chipTone])}>{post.chip}</span>
                {post.cancellable ? (
                    <Soon className="text-[12px] text-[#b3261e] underline">{t("dashboard.posts.cancelPost")}</Soon>
                ) : null}
            </div>
            <div>
                <h3 className="text-lg font-bold text-sabo-dark">{post.title}</h3>
                <p className="text-[12px] text-[#7c7878]">{post.ref}</p>
            </div>
            <dl className="flex flex-col gap-1.5 text-[13px]">
                {rows.map(([label, value]) => (
                    <div key={label} className="flex justify-between gap-2">
                        <dt className="text-[#7c7878]">{label}</dt>
                        <dd className="font-medium text-sabo-dark">{value}</dd>
                    </div>
                ))}
            </dl>
            <Soon className={cn(post.primary ? BTN_PRIMARY : "rounded-full border border-sabo-dark px-5 py-2.5 text-sm font-medium text-sabo-dark", "mt-1")}>
                {t("dashboard.posts.goToPostOffers")}
            </Soon>
        </article>
    );
}

function Highlights() {
    const raters = [1, 2, 3];

    return (
        <div className="grid w-full gap-3 md:grid-cols-2">
            <div className="flex flex-col items-start gap-2 rounded-[20px] bg-sabo-dark p-5 text-white">
                <span className="text-[13px] text-white/70">{t("dashboard.welcome.creditTitle")}</span>
                <p className="text-[32px] font-bold leading-none">
                    {ESEK_META.credit} <span className="text-lg font-medium">{t("dashboard.welcome.creditUnit")}</span>
                </p>
                <Soon className={cn(BTN_PRIMARY, "mt-1")}>{t("dashboard.welcome.topUpCredit")}</Soon>
            </div>
            <div className="flex flex-col items-start gap-2 rounded-[20px] bg-[#f3f4f5] p-5">
                <p className="text-[32px] font-bold leading-none text-sabo-dark">★ {ESEK_META.rating}</p>
                <p className="text-[13px] text-[#7c7878]">
                    {t("dashboard.welcome.ratingCount", { count: ESEK_META.ratingCount })}
                </p>
                <div className="flex items-center" aria-hidden>
                    {raters.map((n) => (
                        <img
                            key={n}
                            src={`/images/dashboard/rater-${n}.png`}
                            alt=""
                            className="-ms-2 size-9 rounded-full border-2 border-[#f3f4f5] object-cover first:ms-0"
                        />
                    ))}
                    <span className="-ms-2 flex size-9 items-center justify-center rounded-full border-2 border-[#f3f4f5] bg-sabo-yellow text-[12px] font-bold">
                        +{ESEK_META.raterExtra}
                    </span>
                </div>
            </div>
        </div>
    );
}

export function EsekDashboard({ name }: { name: string }) {
    return (
        <>
            <DashboardSlider slides={SLIDES_ESEK} cartSrc="/images/dashboard/cart.png" />
            <section className={cn(CARD, "flex flex-col items-start gap-4 px-[30px] py-7")}>
                <WelcomeHeader name={name} />
                <InfoGrid cells={ESEK_PROFILE} cols="grid-cols-2 md:grid-cols-4" />
                <Highlights />
                <Soon className="text-[15px] text-sabo-dark underline">{t("dashboard.welcome.editBusiness")}</Soon>
            </section>
            <StatsCard
                primary={{ title: t("dashboard.stats.byCourier"), slices: BY_COURIER }}
                secondary={{ title: t("dashboard.stats.byType"), slices: BY_TYPE }}
                filterLabel={t("dashboard.stats.filterCourier")}
            />
            <section className={cn(CARD, "flex flex-col gap-4 px-[30px] py-7")}>
                <SectionTitle>{t("dashboard.posts.title")}</SectionTitle>
                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {POSTS.map((post) => (
                        <PostCardView key={post.ref} post={post} />
                    ))}
                </div>
            </section>
            <BottomBar label={t("dashboard.bar.openPosts")} count={2}>
                <Soon className={BTN_PRIMARY}>{t("dashboard.bar.publishPost")}</Soon>
                <Soon className={BTN_OUTLINE}>{t("dashboard.bar.allMyPosts")}</Soon>
            </BottomBar>
        </>
    );
}
