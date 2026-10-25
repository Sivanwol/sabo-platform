'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { useClipboard } from '@/hooks/use-clipboard';
import { fetchContentFooterClient } from '@/lib/content/footer-client';
import type { ContentFooterLink } from '@/lib/content/types';
import { t } from '@/lib/i18n/he';
import { toWhatsAppUrl } from '@/lib/marketing/whatsapp-url';
import type {
    MarketingHomePayload,
    MarketingHomeRoutes,
} from '@/types/marketing';

type MarketingFooterProps = {
    contact: MarketingHomePayload['contact'];
    routes: MarketingHomeRoutes;
    /** CMS footer links. When omitted the footer loads them in the browser. */
    cmsLinks?: ContentFooterLink[];
};

export function MarketingFooter({
    contact,
    routes,
    cmsLinks,
}: MarketingFooterProps) {
    const [, copy] = useClipboard();
    const [fetchedLinks, setFetchedLinks] = useState<ContentFooterLink[]>([]);

    useEffect(() => {
        if (cmsLinks === undefined) {
            void fetchContentFooterClient().then((footer) =>
                setFetchedLinks(footer.links),
            );
        }
    }, [cmsLinks]);

    const contentLinks = cmsLinks ?? fetchedLinks;
    const [emailCopied, setEmailCopied] = useState(false);
    const whatsappHref = toWhatsAppUrl(contact.phone);

    const columns = [
        {
            title: t('marketing.footer.columns.system'),
            links: [
                { label: t('marketing.nav.about'), href: '#about' },
                { label: t('marketing.nav.how'), href: '#how' },
                {
                    label: t('marketing.footer.links.pricesAndPlans'),
                    href: '#prices',
                },
                { label: t('marketing.nav.faq'), href: '#faq' },
            ],
        },
        {
            title: t('marketing.footer.columns.advertisers'),
            links: [
                {
                    label: t('marketing.footer.links.publishShipment'),
                    href: routes.registerBusiness,
                },
                {
                    label: t('marketing.footer.links.availableCouriers'),
                    href: '#couriers',
                },
                {
                    label: t('marketing.footer.links.firstPublishGuide'),
                    href: '#how',
                },
            ],
        },
        {
            title: t('marketing.footer.columns.couriers'),
            links: [
                {
                    label: t('marketing.footer.links.courierPage'),
                    href: routes.registerCourier,
                },
                {
                    label: t('marketing.footer.links.openJobs'),
                    href: routes.board,
                },
                {
                    label: t('marketing.footer.links.howToBid'),
                    href: '#how',
                },
            ],
        },
        {
            title: t('marketing.footer.columns.info'),
            links: [
                {
                    label: t('marketing.footer.terms'),
                    href: routes.terms,
                },
                {
                    label: t('marketing.footer.privacy'),
                    href: routes.privacy,
                },
                {
                    label: t('marketing.footer.refunds'),
                    href: routes.terms,
                },
                ...contentLinks,
            ],
        },
    ];

    async function handleCopyEmail() {
        if (!contact.email) {
            return;
        }

        const ok = await copy(contact.email);

        if (!ok) {
            return;
        }

        setEmailCopied(true);
        window.setTimeout(() => setEmailCopied(false), 2000);
    }

    return (
        <footer className="@container overflow-hidden rounded-t-sabo-panel bg-sabo-dark text-white">
            {/*
              Wide layout: full-bleed footer. Contact stack uses physical `right-0`
              so ultrawide keeps logo/email/phone flush to the viewport edge.
              Nav uses physical `pr-*` to clear that stack, then `justify-center`
              so the four columns sit in the middle of the remaining dark band.
            */}
            <div className="relative w-full pt-14 pb-14 @md:pt-16 @md:pb-16">
                {/*
                  Figma contact stack (59:95 / 59:125–130) at 1512 frame:
                  mark 140×98 in white pill 348×131; email/phone stubs 92 tall.
                  Clamp scales those px off 1512 via cqw so preview frames stay
                  smaller than the old fixed 280–300px pill.
                */}
                <div className="absolute top-14 right-0 flex w-[clamp(9.5rem,23cqw,348px)] flex-col items-start gap-3 @md:top-16 @md:gap-4">
                    <Link
                        href={routes.home}
                        className="flex h-[clamp(4.25rem,8.66cqw,131px)] w-full items-center justify-center rounded-l-full rounded-r-none bg-white px-[clamp(1rem,2cqw,2rem)] text-sabo-black shadow-sabo-card"
                        aria-label={t('marketing.nav.home')}
                    >
                        <img
                            src="/images/marketing/footer-logo-mark.png"
                            alt=""
                            width={140}
                            height={98}
                            className="h-[clamp(3rem,6.48cqw,98px)] w-auto"
                        />
                    </Link>

                    {contact.email ? (
                        <button
                            type="button"
                            onClick={handleCopyEmail}
                            className="flex h-[clamp(2.75rem,6.08cqw,92px)] items-center justify-center rounded-l-full rounded-r-none bg-sabo-red ps-[clamp(1rem,1.8cqw,1.75rem)] pe-[clamp(1.25rem,2.5cqw,2.5rem)] transition-opacity hover:opacity-90"
                            aria-label={
                                emailCopied
                                    ? t('common.actions.copied')
                                    : t('marketing.footer.copyEmail')
                            }
                        >
                            <MailIcon />
                        </button>
                    ) : null}

                    {contact.phone && whatsappHref ? (
                        <a
                            href={whatsappHref}
                            target="_blank"
                            rel="noreferrer"
                            className="flex h-[clamp(2.75rem,6.08cqw,92px)] items-center justify-center rounded-l-full rounded-r-none bg-sabo-yellow ps-[clamp(1rem,1.8cqw,1.75rem)] pe-[clamp(1.25rem,2.5cqw,2.5rem)] transition-opacity hover:opacity-90"
                            aria-label={t('marketing.footer.whatsapp')}
                        >
                            <PhoneIcon />
                        </a>
                    ) : null}
                </div>

                {/*
                  Physical pl/pr (not logical ps/pe): page is dir=rtl, but contact
                  is pinned with physical right-0 — reserve that edge explicitly.
                */}
                <div className="flex justify-center pr-[clamp(10.5rem,26cqw,380px)] pl-4 @md:pl-8">
                    <div className="grid w-fit max-w-full grid-cols-2 gap-x-6 gap-y-10 @sm:grid-cols-4 @sm:gap-[clamp(1.5rem,5.75cqw,87px)]">
                        {columns.map((column) => (
                            <div key={column.title} className="text-end">
                                <p className="text-[clamp(1rem,1.65cqw,25px)] leading-normal font-bold">
                                    {column.title}
                                </p>
                                <ul className="mt-[clamp(1.5rem,3.37cqw,51px)] flex flex-col gap-[clamp(1.25rem,2.38cqw,36px)] text-[clamp(0.875rem,1.19cqw,18px)] leading-normal font-light text-white">
                                    {column.links.map((link) => (
                                        <li key={`${link.label}-${link.href}`}>
                                            <FooterLink href={link.href}>
                                                {link.label}
                                            </FooterLink>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </footer>
    );
}

function FooterLink({ href, children }: { href: string; children: string }) {
    if (href.startsWith('#')) {
        return (
            <a href={href} className="hover:text-sabo-yellow">
                {children}
            </a>
        );
    }

    return (
        <Link href={href} className="hover:text-sabo-yellow">
            {children}
        </Link>
    );
}

function MailIcon() {
    return (
        <svg
            aria-hidden
            viewBox="0 0 24 24"
            className="size-[clamp(1.25rem,2.65cqw,40px)] shrink-0 fill-white"
        >
            <path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2Zm0 4-8 5L4 8V6l8 5 8-5v2Z" />
        </svg>
    );
}

function PhoneIcon() {
    return (
        <svg
            aria-hidden
            viewBox="0 0 24 24"
            className="size-[clamp(1.25rem,3.1cqw,47px)] shrink-0 fill-white"
        >
            <path d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1.1-.2 1.2.4 2.5.6 3.8.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.6 21 3 13.4 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.6.6 3.8.1.4 0 .8-.3 1.1L6.6 10.8Z" />
        </svg>
    );
}
