import React, { useEffect, useRef, useState } from 'react';
import { Head, router } from '@inertiajs/react';
import {
    Check,
    ChevronLeft,
    ChevronRight,
    Loader2,
    Sparkles,
    X,
} from 'lucide-react';
import OnboardingGradientBackground from '@/components/onboarding/gradient-background';
import {
    getCategoryIcon,
    getInstrumentIcon,
} from '@/components/onboarding/instrument-icons';
import {
    getInstrumentDetail,
    starsForDifficulty,
    difficultyLabel,
} from '@/components/onboarding/instrument-data';

interface Instrument {
    intruments_id: number;
    name: string;
    description?: string;
    image?: string;
    difficulty?: string;
}

interface Category {
    music_categories_id: number;
    name: string;
    description?: string;
    instruments: Instrument[];
}

function PixelStars({ count, total = 5 }: { count: number; total?: number }) {
    return (
        <div
            className="flex items-center gap-0.5 sm:gap-1"
            aria-label={`${count} dari ${total} bintang`}
        >
            {Array.from({ length: total }).map((_, i) => (
                <Sparkles
                    key={i}
                    className={`h-3.5 w-3.5 sm:h-4 sm:w-4 ${
                        i < count
                            ? 'fill-[#FBBF24] text-[#FBBF24]'
                            : 'text-white/15'
                    }`}
                />
            ))}
        </div>
    );
}

export default function Category({
    categories,
    currentInstrumentId,
}: {
    categories: Category[];
    currentInstrumentId: number | null;
}) {
    const [activeCategoryId, setActiveCategoryId] = useState<number | null>(
        null,
    );
    const [panelMounted, setPanelMounted] = useState(false);
    const [closing, setClosing] = useState(false);
    const [instrumentIndex, setInstrumentIndex] = useState(0);
    const [selected, setSelected] = useState<number | null>(
        currentInstrumentId,
    );
    const [submitting, setSubmitting] = useState(false);
    const closeTimeout = useRef<ReturnType<typeof setTimeout> | null>(null);

    useEffect(
        () => () => {
            if (closeTimeout.current) clearTimeout(closeTimeout.current);
        },
        [],
    );

    const activeCategory =
        categories.find((c) => c.music_categories_id === activeCategoryId) ??
        null;
    const instruments = activeCategory?.instruments ?? [];
    const currentInstrument = instruments[instrumentIndex] ?? null;

    const openCategory = (id: number) => {
        if (closeTimeout.current) clearTimeout(closeTimeout.current);
        setClosing(false);
        setActiveCategoryId(id);
        setInstrumentIndex(0);
        setPanelMounted(true);
    };

    const closePanel = () => {
        setClosing(true);
        closeTimeout.current = setTimeout(() => {
            setPanelMounted(false);
            setClosing(false);
            setActiveCategoryId(null);
        }, 280);
    };

    const nextInstrument = () => {
        if (instruments.length === 0) return;
        setInstrumentIndex((i) => (i + 1) % instruments.length);
    };

    const prevInstrument = () => {
        if (instruments.length === 0) return;
        setInstrumentIndex(
            (i) => (i - 1 + instruments.length) % instruments.length,
        );
    };

    const chooseInstrument = () => {
        if (!currentInstrument) return;
        setSelected(currentInstrument.intruments_id);
        closePanel();
    };

    const submit = () => {
        if (!selected) return;
        setSubmitting(true);
        router.post(
            '/onboarding/instrument',
            { instrument_id: selected },
            { onFinish: () => setSubmitting(false) },
        );
    };

    const isEditing = currentInstrumentId !== null;
    const detail = currentInstrument
        ? getInstrumentDetail(
              currentInstrument.name,
              currentInstrument.description,
          )
        : null;
    const CurrentIcon = currentInstrument
        ? getInstrumentIcon(currentInstrument.name, activeCategory?.name)
        : null;

    return (
        <div className="relative min-h-dvh overflow-x-hidden text-[#F3EEE2]">
            <Head title="Pilih Kategori Alat Musik" />
            <OnboardingGradientBackground />

            {/* Satu wrapper saja (sebelumnya ada dua wrapper bersarang) */}
            <div className="relative z-10 mx-auto flex min-h-dvh w-full max-w-3xl flex-col items-center px-4 py-8 sm:px-6 sm:py-12">
                {/* Logo badge */}
                <div className="flex h-14 w-14 items-center justify-center sm:h-20 sm:w-20">
                    <img
                        src="/images/logo.png"
                        alt="Sonaria"
                        className="h-full w-full object-contain"
                    />
                </div>

                <p className="mt-4 text-[9px] font-[var(--font-pixel)] tracking-[0.2em] text-[#93C5FD] uppercase sm:mt-5 sm:text-[10px]">
                    {isEditing ? 'Ganti instrumen' : 'Satu langkah lagi'}
                </p>
                <h1 className="mt-3 max-w-xl text-center text-base leading-relaxed font-[var(--font-pixel)] text-white [text-shadow:0_0_18px_rgba(147,197,253,0.35)] sm:text-xl md:text-2xl">
                    Choose the Instrument Category
                </h1>
                <p className="mt-3 max-w-md text-center text-sm leading-snug font-[var(--font-pixel-mono)] text-[#C7D2FE] sm:mt-4 sm:text-base">
                    Instrumen yang kamu pilih menentukan komunitas dan materi
                    yang akan direkomendasikan untukmu. Kamu hanya bisa memilih
                    satu.
                </p>

                {/* Category tiles */}
                <div className="mt-8 grid w-full grid-cols-2 gap-3 sm:mt-10 sm:gap-4 md:grid-cols-4">
                    {categories.map((cat) => {
                        const Icon = getCategoryIcon(cat.name);
                        const isActive =
                            activeCategoryId === cat.music_categories_id;
                        const hasSelection = cat.instruments.some(
                            (i) => i.intruments_id === selected,
                        );

                        return (
                            <button
                                key={cat.music_categories_id}
                                onClick={() =>
                                    openCategory(cat.music_categories_id)
                                }
                                className={`group flex min-h-[120px] flex-col items-center justify-center gap-3 rounded-xl border-2 bg-white/[0.04] px-3 py-5 backdrop-blur-sm transition-all duration-300 sm:min-h-[150px] sm:gap-4 sm:rounded-2xl sm:py-6 md:min-h-[170px] ${
                                    isActive || hasSelection
                                        ? 'border-[#38BDF8] bg-[#38BDF8]/10 shadow-[0_0_25px_rgba(56,189,248,0.3)]'
                                        : 'border-white/15 hover:border-[#38BDF8]/50 hover:bg-white/[0.06]'
                                }`}
                            >
                                <span
                                    className={`h-9 w-9 sm:h-11 sm:w-11 md:h-12 md:w-12 ${
                                        isActive || hasSelection
                                            ? 'text-[#38BDF8]'
                                            : 'text-[#93C5FD] group-hover:text-[#38BDF8]'
                                    }`}
                                >
                                    <Icon />
                                </span>
                                <span className="text-center text-[11px] font-[var(--font-pixel)] tracking-wider text-white/90 uppercase sm:text-xs">
                                    {cat.name}
                                </span>
                                {hasSelection && (
                                    <span className="flex items-center gap-1 text-[9px] font-[var(--font-pixel)] text-[#38BDF8]">
                                        <Check size={10} /> DIPILIH
                                    </span>
                                )}
                            </button>
                        );
                    })}
                </div>

                {/* Final CTA */}
                <div className="mt-8 flex w-full justify-center sm:mt-10 sm:justify-end">
                    <button
                        onClick={submit}
                        disabled={!selected || submitting}
                        className="flex w-full items-center justify-center gap-2 rounded-full bg-gradient-to-r from-[#38BDF8] to-[#818CF8] px-6 py-2.5 text-[11px] font-[var(--font-pixel)] text-[#0B1120] shadow-[0_0_20px_rgba(56,189,248,0.35)] transition-opacity hover:opacity-90 disabled:opacity-30 sm:w-auto sm:text-xs"
                    >
                        {submitting && (
                            <Loader2 size={14} className="animate-spin" />
                        )}
                        Lanjut cari komunitas
                    </button>
                </div>
            </div>

            {/* Backdrop + detail panel */}
            {panelMounted && activeCategory && (
                <>
                    <div
                        className={`fixed inset-0 z-30 bg-[#020617]/60 backdrop-blur-sm transition-opacity duration-300 ${
                            closing ? 'opacity-0' : 'opacity-100'
                        }`}
                        onClick={closePanel}
                        aria-hidden
                    />

                    <div
                        key={activeCategory.music_categories_id}
                        className={`fixed top-1/2 left-1/2 z-40 w-[calc(100vw-2rem)] max-w-[22rem] ${
                            closing ? 'animate-panel-out' : 'animate-panel-in'
                        }`}
                    >
                        <div className="relative flex max-h-[90dvh] flex-col overflow-hidden rounded-xl border-2 border-[#38BDF8]/40 bg-[#0B1120]/95 p-4 shadow-[0_0_50px_rgba(56,189,248,0.25)]">
                            <button
                                onClick={closePanel}
                                className="absolute top-3 right-3 rounded-full border border-white/15 p-1 text-white/70 transition-colors hover:border-white/40 hover:text-white"
                                aria-label="Tutup"
                            >
                                <X size={12} />
                            </button>

                            {currentInstrument ? (
                                <>
                                    {/* Header */}
                                    <div className="shrink-0 pr-8">
                                        <h2 className="text-[clamp(12px,2dvh,15px)] font-[var(--font-pixel)] text-white">
                                            {currentInstrument.name.toUpperCase()}
                                        </h2>
                                        <div className="mt-1.5 flex flex-wrap items-center gap-2">
                                            <PixelStars
                                                count={starsForDifficulty(
                                                    currentInstrument.difficulty,
                                                )}
                                            />
                                            {currentInstrument.difficulty && (
                                                <span className="text-[8px] font-[var(--font-pixel)] tracking-widest text-[#93C5FD] uppercase">
                                                    {difficultyLabel(
                                                        currentInstrument.difficulty,
                                                    )}
                                                </span>
                                            )}
                                            {instruments.length > 1 && (
                                                <span className="ml-auto text-[9px] font-[var(--font-pixel)] text-white/40">
                                                    {instrumentIndex + 1}/
                                                    {instruments.length}
                                                </span>
                                            )}
                                        </div>
                                    </div>

                                    {/* Konten: dibatasi supaya tidak perlu scroll */}
                                    <div className="mt-2 min-h-0 flex-1 overflow-hidden">
                                        <div className="flex h-[9dvh] max-h-16 min-h-10 items-center justify-center">
                                            {CurrentIcon && (
                                                <span className="h-full max-h-14 w-14 text-[#60A5FA]">
                                                    <CurrentIcon />
                                                </span>
                                            )}
                                        </div>

                                        {detail && detail.description && (
                                            <div className="mt-2 border-t border-white/10 pt-2">
                                                <h3 className="text-[10px] font-[var(--font-pixel)] text-white">
                                                    Description
                                                </h3>
                                                <p className="mt-1 line-clamp-3 text-[clamp(11px,1.7dvh,13px)] leading-snug font-[var(--font-pixel-mono)] text-[#CBD5F5]">
                                                    {detail.description}
                                                </p>
                                            </div>
                                        )}

                                        {detail &&
                                            detail.characteristics.length >
                                                0 && (
                                                <div className="mt-2 border-t border-white/10 pt-2">
                                                    <h3 className="text-[10px] font-[var(--font-pixel)] text-white">
                                                        Karakteristik
                                                    </h3>
                                                    <ul className="mt-1 space-y-0.5 text-[clamp(11px,1.6dvh,12px)] leading-snug font-[var(--font-pixel-mono)] text-[#CBD5F5]">
                                                        {detail.characteristics
                                                            .slice(0, 3)
                                                            .map((c, i) => (
                                                                <li
                                                                    key={i}
                                                                    className="flex gap-2"
                                                                >
                                                                    <span className="text-[#38BDF8]">
                                                                        &bull;
                                                                    </span>
                                                                    <span className="line-clamp-1">
                                                                        {c}
                                                                    </span>
                                                                </li>
                                                            ))}
                                                    </ul>
                                                </div>
                                            )}

                                        {detail &&
                                            (detail.advantages.length > 0 ||
                                                detail.challenges.length >
                                                    0) && (
                                                <div className="mt-2 grid grid-cols-2 gap-3 border-t border-white/10 pt-2">
                                                    <div className="min-w-0">
                                                        <h3 className="text-[9px] font-[var(--font-pixel)] text-[#4ADE80]">
                                                            Kelebihan
                                                        </h3>
                                                        <ul className="mt-1 space-y-0.5 text-[11px] leading-snug font-[var(--font-pixel-mono)] text-[#CBD5F5]">
                                                            {detail.advantages
                                                                .slice(0, 2)
                                                                .map((a, i) => (
                                                                    <li
                                                                        key={i}
                                                                        className="flex gap-1.5"
                                                                    >
                                                                        <span className="text-[#4ADE80]">
                                                                            &bull;
                                                                        </span>
                                                                        <span className="line-clamp-2">
                                                                            {a}
                                                                        </span>
                                                                    </li>
                                                                ))}
                                                        </ul>
                                                    </div>
                                                    <div className="min-w-0">
                                                        <h3 className="text-[9px] font-[var(--font-pixel)] text-[#F87171]">
                                                            Tantangan
                                                        </h3>
                                                        <ul className="mt-1 space-y-0.5 text-[11px] leading-snug font-[var(--font-pixel-mono)] text-[#CBD5F5]">
                                                            {detail.challenges
                                                                .slice(0, 2)
                                                                .map((c, i) => (
                                                                    <li
                                                                        key={i}
                                                                        className="flex gap-1.5"
                                                                    >
                                                                        <span className="text-[#F87171]">
                                                                            &bull;
                                                                        </span>
                                                                        <span className="line-clamp-2">
                                                                            {c}
                                                                        </span>
                                                                    </li>
                                                                ))}
                                                        </ul>
                                                    </div>
                                                </div>
                                            )}
                                    </div>

                                    {/* Footer: prev | pilih | next */}
                                    <div className="mt-3 grid shrink-0 grid-cols-[auto_1fr_auto] items-center gap-2">
                                        <button
                                            onClick={prevInstrument}
                                            disabled={instruments.length <= 1}
                                            aria-label="Instrumen sebelumnya"
                                            className="flex h-9 w-9 items-center justify-center rounded-full border border-white/20 text-white/80 transition-colors hover:border-[#38BDF8]/60 hover:text-white disabled:opacity-30"
                                        >
                                            <ChevronLeft size={16} />
                                        </button>

                                        <button
                                            onClick={chooseInstrument}
                                            className="flex items-center justify-center gap-1.5 rounded-full bg-gradient-to-r from-[#38BDF8] to-[#818CF8] px-4 py-2.5 text-[10px] font-[var(--font-pixel)] text-[#0B1120] shadow-[0_0_16px_rgba(56,189,248,0.4)] transition-opacity hover:opacity-90"
                                        >
                                            {selected ===
                                                currentInstrument.intruments_id && (
                                                <Check size={12} />
                                            )}
                                            Pilih instrumen
                                        </button>

                                        <button
                                            onClick={nextInstrument}
                                            disabled={instruments.length <= 1}
                                            aria-label="Instrumen berikutnya"
                                            className="flex h-9 w-9 items-center justify-center rounded-full border border-white/20 text-white/80 transition-colors hover:border-[#38BDF8]/60 hover:text-white disabled:opacity-30"
                                        >
                                            <ChevronRight size={16} />
                                        </button>
                                    </div>
                                </>
                            ) : (
                                <p className="text-sm font-[var(--font-pixel-mono)] text-[#93C5FD]">
                                    Belum ada instrumen di kategori ini.
                                </p>
                            )}
                        </div>
                    </div>
                </>
            )}
        </div>
    );
}