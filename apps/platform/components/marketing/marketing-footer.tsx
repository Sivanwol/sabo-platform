'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { HiOutlineEnvelope, HiOutlinePhone } from 'react-icons/hi2';
import { FaWhatsapp } from 'react-icons/fa';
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

const DEVCO_URL = 'http://www.devco-solution.online/';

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
    const whatsappHref = toWhatsAppUrl(contact.whatsapp ?? contact.phone);
    const phoneHref = contact.phone
        ? `tel:${contact.phone.replace(/[^\d+]/g, '')}`
        : null;

    const columns = [
        {
            title: t('marketing.footer.columns.system'),
            links: [
                { label: t('marketing.nav.about'), href: '/#about' },
                { label: t('marketing.nav.how'), href: '/#how' },
                {
                    label: t('marketing.footer.links.pricesAndPlans'),
                    href: '/#prices',
                },
                { label: t('marketing.nav.faq'), href: '/#faq' },
            ],
        },
        {
            title: t('marketing.footer.columns.advertisers'),
            links: [
                {
                    label: t('marketing.footer.links.advertiserPage'),
                    href: routes.advertisers,
                },
                {
                    label: t('marketing.footer.links.publishShipment'),
                    href: routes.registerBusiness,
                },
                {
                    label: t('marketing.footer.links.availableCouriers'),
                    href: `${routes.advertisers}#couriers`,
                },
                {
                    label: t('marketing.footer.links.firstPublishGuide'),
                    href: `${routes.advertisers}#how`,
                },
            ],
        },
        {
            title: t('marketing.footer.columns.couriers'),
            links: [
                {
                    label: t('marketing.footer.links.courierPage'),
                    href: routes.couriers,
                },
                {
                    label: t('marketing.footer.links.openJobs'),
                    href: routes.board,
                },
                {
                    label: t('marketing.footer.links.howToBid'),
                    href: `${routes.couriers}#how`,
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
        <footer className="overflow-hidden rounded-t-sabo-panel bg-sabo-dark text-white">
            {/*
              Wide layout: full-bleed footer. Contact stack uses physical `right-0`
              so ultrawide keeps logo/email/phone flush to the viewport edge.
              Nav uses physical `pr-*` to clear that stack, then `justify-center`
              so the four columns sit in the middle of the remaining dark band.
            */}
            <div className="relative w-full pt-10 pb-10 md:pt-12 md:pb-12">
                {/*
                  Figma contact stack (59:95 / 59:125–130) at 1512 frame:
                  mark 140×98 in white pill 348×131; email/phone stubs 92 tall.
                  Clamp scales those px off 1512 so mid-width viewports stay
                  smaller than the old fixed 280–300px pill.
                */}
                <div className="absolute top-10 right-0 flex w-[clamp(9.5rem,23vw,348px)] flex-col items-start gap-3 md:top-12 md:gap-4">
                    <Link
                        href={routes.home}
                        className="flex h-[clamp(4.25rem,8.66vw,131px)] w-full items-center justify-center rounded-l-full rounded-r-none bg-white px-[clamp(1rem,2vw,2rem)] text-sabo-black shadow-sabo-card"
                        aria-label={t('marketing.nav.home')}
                    >
                        <img
                            src="/images/marketing/footer-logo-mark.png"
                            alt=""
                            width={140}
                            height={98}
                            className="h-[clamp(3rem,6.48vw,98px)] w-auto"
                        />
                    </Link>

                    {contact.email ? (
                        <button
                            type="button"
                            onClick={handleCopyEmail}
                            className="flex h-[clamp(2.75rem,6.08vw,92px)] items-center justify-center rounded-l-full rounded-r-none bg-sabo-red ps-[clamp(1rem,1.8vw,1.75rem)] pe-[clamp(1.25rem,2.5vw,2.5rem)] transition-opacity hover:opacity-90"
                            aria-label={
                                emailCopied
                                    ? t('common.actions.copied')
                                    : t('marketing.footer.copyEmail')
                            }
                        >
                            <HiOutlineEnvelope
                                aria-hidden
                                className="size-[clamp(1.25rem,2.65vw,40px)] shrink-0 text-white"
                            />
                        </button>
                    ) : null}

                    {contact.phone && phoneHref ? (
                        <a
                            href={phoneHref}
                            className="flex h-[clamp(2.75rem,6.08vw,92px)] items-center justify-center rounded-l-full rounded-r-none bg-sabo-black ps-[clamp(1rem,1.8vw,1.75rem)] pe-[clamp(1.25rem,2.5vw,2.5rem)] transition-opacity hover:opacity-90"
                            aria-label={t('marketing.footer.phone')}
                        >
                            <HiOutlinePhone
                                aria-hidden
                                className="size-[clamp(1.25rem,3.1vw,47px)] shrink-0 text-white"
                            />
                        </a>
                    ) : null}

                    {whatsappHref ? (
                        <a
                            href={whatsappHref}
                            target="_blank"
                            rel="noreferrer"
                            className="flex h-[clamp(2.75rem,6.08vw,92px)] items-center justify-center rounded-l-full rounded-r-none bg-sabo-yellow ps-[clamp(1rem,1.8vw,1.75rem)] pe-[clamp(1.25rem,2.5vw,2.5rem)] transition-opacity hover:opacity-90"
                            aria-label={t('marketing.footer.whatsapp')}
                        >
                            <FaWhatsapp
                                aria-hidden
                                className="size-[clamp(1.25rem,3.1vw,47px)] shrink-0 text-sabo-black"
                            />
                        </a>
                    ) : null}
                </div>

                {/*
                  Physical pl/pr (not logical ps/pe): page is dir=rtl, but contact
                  is pinned with physical right-0 — reserve that edge explicitly.
                */}
                <div className="flex justify-center pr-[clamp(10.5rem,26vw,380px)] pl-4 md:pl-8">
                    <div className="grid w-fit max-w-full grid-cols-2 gap-x-6 gap-y-10 sm:grid-cols-4 sm:gap-[clamp(1.5rem,5.75vw,87px)]">
                        {columns.map((column) => (
                            <div key={column.title} className="text-end">
                                <p className="text-[clamp(1rem,1.65vw,25px)] leading-normal font-bold">
                                    {column.title}
                                </p>
                                <ul className="mt-[clamp(1.5rem,3.37vw,51px)] flex flex-col gap-[clamp(1.25rem,2.38vw,36px)] text-[clamp(0.875rem,1.19vw,18px)] leading-normal font-light text-white">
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

            <MarketingFooterCredit />
        </footer>
    );
}

export function MarketingFooterCredit({
    tone = 'onDark',
}: {
    tone?: 'onDark' | 'onLight';
}) {
    const isLight = tone === 'onLight';

    return (
        <p
            className={
                isLight
                    ? 'pb-4 text-center text-sm font-light text-sabo-dark/80'
                    : 'pb-4 text-center text-sm font-light text-white/80'
            }
        >
            Built by{' '}
            <a
                href={DEVCO_URL}
                target="_blank"
                rel="noreferrer"
                className={
                    isLight
                        ? 'underline decoration-sabo-dark/40 underline-offset-2 hover:text-sabo-dark hover:decoration-sabo-dark'
                        : 'underline decoration-white/40 underline-offset-2 hover:text-sabo-yellow hover:decoration-sabo-yellow'
                }
            >
                Devco
            </a>
        </p>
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
