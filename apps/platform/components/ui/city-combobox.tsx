"use client";

import { useEffect, useId, useMemo, useRef, useState } from "react";
import type React from "react";

import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { cn } from "@/lib/utils";

export type CityComboboxOption = {
    id: number;
    name: string;
};

type CityComboboxProps = {
    cities: CityComboboxOption[];
    value: string;
    onChange: (value: string) => void;
    placeholder?: string;
    disabled?: boolean;
    error?: string;
    /** Marks the input as the initial focus target inside a modal (see useModalA11y). */
    autoFocus?: boolean;
    /** Fired when a city is chosen with the Enter key (the "run the search" gesture). */
    onCommit?: (cityId: string) => void;
};

const minimumSearchLength = 2;
const pageSize = 10;

export function CityCombobox({
    cities,
    value,
    onChange,
    placeholder = "בחרו עיר",
    disabled = false,
    error,
    autoFocus = false,
    onCommit,
}: CityComboboxProps) {
    const listboxId = useId();
    const [activeIndex, setActiveIndex] = useState(0);
    const [open, setOpen] = useState(false);
    // null = show the selected city's name; string = the user is typing a search.
    const [draftQuery, setDraftQuery] = useState<string | null>(null);
    const [debouncedQuery, setDebouncedQuery] = useState("");
    const [visibleCount, setVisibleCount] = useState(pageSize);
    const [touched, setTouched] = useState(false);
    const containerRef = useRef<HTMLDivElement>(null);

    const selectedCity = useMemo(
        () => cities.find((city) => String(city.id) === value),
        [cities, value],
    );
    const query = draftQuery ?? selectedCity?.name ?? "";
    const searchIsReady = debouncedQuery.trim().length >= minimumSearchLength;

    const filteredCities = useMemo(() => {
        if (!searchIsReady) {
            return [];
        }

        const normalizedQuery = normalizeCitySearch(debouncedQuery);

        return cities
            .map((city) => ({
                city,
                normalizedName: normalizeCitySearch(city.name),
            }))
            .filter(({ normalizedName }) => normalizedName.includes(normalizedQuery))
            .sort((first, second) => {
                const firstStartsWith = first.normalizedName.startsWith(normalizedQuery);
                const secondStartsWith = second.normalizedName.startsWith(normalizedQuery);

                if (firstStartsWith !== secondStartsWith) {
                    return firstStartsWith ? -1 : 1;
                }

                return first.city.name.localeCompare(second.city.name, "he");
            })
            .map(({ city }) => city);
    }, [cities, debouncedQuery, searchIsReady]);

    const visibleCities = filteredCities.slice(0, visibleCount);
    const hasMore = filteredCities.length > visibleCities.length;
    const optionId = (index: number) => `${listboxId}-option-${index}`;
    const activeOption = open ? visibleCities[activeIndex] : undefined;
    const showInvalidSelection = touched && value === "" && query.trim() !== "" && !open;

    useEffect(() => {
        const timeout = window.setTimeout(() => {
            setDebouncedQuery(query);
            setVisibleCount(pageSize);
            setActiveIndex(0);
        }, 250);

        return () => window.clearTimeout(timeout);
    }, [query]);

    useEffect(() => {
        if (!open) {
            return;
        }

        const handlePointerDown = (event: PointerEvent) => {
            if (event.target instanceof Node && !containerRef.current?.contains(event.target)) {
                setOpen(false);
            }
        };

        document.addEventListener("pointerdown", handlePointerDown);

        return () => document.removeEventListener("pointerdown", handlePointerDown);
    }, [open]);

    useEffect(() => {
        if (activeOption) {
            document
                .getElementById(`${listboxId}-option-${activeIndex}`)
                ?.scrollIntoView({ block: "nearest" });
        }
    }, [activeIndex, activeOption, listboxId]);

    const choose = (city: CityComboboxOption, commit = false) => {
        onChange(String(city.id));
        setDraftQuery(null);
        setTouched(true);
        setOpen(false);

        if (commit) {
            onCommit?.(String(city.id));
        }
    };

    const handleKeyDown = (event: React.KeyboardEvent<HTMLInputElement>) => {
        if (event.key === "ArrowDown" || event.key === "ArrowUp") {
            event.preventDefault();
            setOpen(true);

            if (visibleCities.length > 0) {
                const step = event.key === "ArrowDown" ? 1 : -1;

                setActiveIndex(
                    (current) =>
                        (current + step + visibleCities.length) % visibleCities.length,
                );
            }
        } else if (event.key === "Enter") {
            if (activeOption) {
                event.preventDefault();
                choose(activeOption, true);
            } else if (selectedCity && onCommit) {
                event.preventDefault();
                onCommit(String(selectedCity.id));
            }
        } else if (event.key === "Escape" && open) {
            setOpen(false);
        }
    };

    const handleBlur = () => {
        setTouched(true);
        setOpen(false);
        setDraftQuery(null);
    };

    return (
        <div ref={containerRef} className="relative grid gap-1">
            <div className="relative">
                <SearchIcon className="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-slate-400" />
                <Input
                    value={query}
                    data-autofocus={autoFocus || undefined}
                    role="combobox"
                    aria-expanded={open}
                    aria-controls={listboxId}
                    aria-autocomplete="list"
                    aria-activedescendant={activeOption ? optionId(activeIndex) : undefined}
                    onFocus={() => setOpen(true)}
                    onBlur={handleBlur}
                    onKeyDown={handleKeyDown}
                    onChange={(event) => {
                        onChange("");
                        setTouched(true);
                        setOpen(true);
                        setDraftQuery(event.target.value);
                    }}
                    placeholder={placeholder}
                    className={cn(
                        "h-10 bg-white pr-9",
                        (error || showInvalidSelection) && "border-destructive ring-destructive/20",
                    )}
                    disabled={disabled}
                    aria-invalid={Boolean(error || showInvalidSelection)}
                />
            </div>

            {open && (
                <div className="absolute top-full right-0 left-0 z-50 mt-2 rounded-md border border-slate-200 bg-white p-2 shadow-lg">
                    <div
                        id={listboxId}
                        role="listbox"
                        className="max-h-72 overflow-y-auto"
                        onScroll={(event) => {
                            const target = event.currentTarget;
                            const isNearBottom =
                                target.scrollTop + target.clientHeight >= target.scrollHeight - 24;

                            if (isNearBottom && hasMore) {
                                setVisibleCount((current) =>
                                    Math.min(current + pageSize, filteredCities.length),
                                );
                            }
                        }}
                    >
                        {!searchIsReady && (
                            <CityComboboxNotice>
                                התחילו להקליד כדי למצוא עיר מתוך רשימת הערים הרשמית.
                            </CityComboboxNotice>
                        )}

                        {searchIsReady && visibleCities.length === 0 && (
                            <CityComboboxNotice>לא נמצאו ערים מתאימות.</CityComboboxNotice>
                        )}

                        {visibleCities.map((city, index) => {
                            const selected = String(city.id) === value;

                            return (
                                <button
                                    key={city.id}
                                    id={optionId(index)}
                                    type="button"
                                    role="option"
                                    aria-selected={selected}
                                    tabIndex={-1}
                                    className={cn(
                                        "flex w-full items-center justify-between rounded-md px-3 py-2 text-right text-sm hover:bg-slate-100",
                                        index === activeIndex && "bg-slate-100",
                                    )}
                                    onMouseDown={(event) => event.preventDefault()}
                                    onClick={() => choose(city)}
                                >
                                    <span>{city.name}</span>
                                    {selected ? <CheckIcon className="size-4 text-emerald-600" /> : null}
                                </button>
                            );
                        })}

                        {hasMore ? (
                            <Button
                                type="button"
                                variant="ghost"
                                className="mt-1 w-full"
                                onMouseDown={(event) => event.preventDefault()}
                                onClick={() =>
                                    setVisibleCount((current) =>
                                        Math.min(current + pageSize, filteredCities.length),
                                    )
                                }
                            >
                                הצג עוד תוצאות
                            </Button>
                        ) : null}
                    </div>
                </div>
            )}

            {showInvalidSelection ? (
                <p className="text-destructive text-xs">יש לבחור עיר מתוך הרשימה הרשמית.</p>
            ) : null}
            {error ? <p className="text-destructive text-xs">{error}</p> : null}
        </div>
    );
}

function CityComboboxNotice({ children }: { children: React.ReactNode }) {
    return <div className="px-3 py-4 text-center text-sm text-slate-500">{children}</div>;
}

function normalizeCitySearch(value: string): string {
    return value
        .trim()
        .toLocaleLowerCase("he")
        .replace(/[״׳'"]/g, "")
        .replace(/[-–־]/g, " ")
        .replace(/\s+/g, " ");
}

function SearchIcon({ className }: { className?: string }) {
    return (
        <svg aria-hidden viewBox="0 0 24 24" className={className} fill="none" stroke="currentColor">
            <circle cx="11" cy="11" r="7" strokeWidth="2" />
            <path d="M20 20l-3-3" strokeWidth="2" strokeLinecap="round" />
        </svg>
    );
}

function CheckIcon({ className }: { className?: string }) {
    return (
        <svg aria-hidden viewBox="0 0 24 24" className={className} fill="none" stroke="currentColor">
            <path d="M5 12l4 4L19 6" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
    );
}
