import React, { useEffect, useRef, useState } from 'react';
import { Link } from '@inertiajs/react';
import GuestLayout from '@/layouts/GuestLayout';
import {
  Swords,
  Flame,
  Trophy,
  MessageSquare,
  ChevronDown,
  Check,
  Play,
  Lock,
  Users,
  Sparkles,
} from 'lucide-react';
import { getCategoryIcon } from '@/components/onboarding/instrument-icons';

/** Potongan sudut "patah" ala 8-bit untuk panel/tombol */
const PIXEL_CLIP =
  'polygon(0 6px, 6px 6px, 6px 0, calc(100% - 6px) 0, calc(100% - 6px) 6px, 100% 6px, 100% calc(100% - 6px), calc(100% - 6px) calc(100% - 6px), calc(100% - 6px) 100%, 6px 100%, 6px calc(100% - 6px), 0 calc(100% - 6px))';

/** Panel dengan "border" pixel 2 lapis (bukan CSS border biasa, karena border
 *  biasa nggak ikut kepotong rapi sama clip-path patah di atas) */
function PixelPanel({
  children,
  className = '',
  borderColor = 'rgba(255,255,255,0.18)',
  bg = 'rgba(6,10,25,0.55)',
}: {
  children: React.ReactNode;
  className?: string;
  borderColor?: string;
  bg?: string;
}) {
  return (
    <div
      className={className}
      style={{ clipPath: PIXEL_CLIP, backgroundColor: borderColor, padding: 2 }}
    >
      <div className="h-full w-full" style={{ clipPath: PIXEL_CLIP, backgroundColor: bg }}>
        {children}
      </div>
    </div>
  );
}

/** Bracket sudut ala "cursor seleksi" di menu game, muncul saat hover */
function CornerBrackets({ color = '#38BDF8' }: { color?: string }) {
  const base =
    'pointer-events-none absolute h-4 w-4 opacity-0 transition-opacity duration-300 group-hover:opacity-100';
  return (
    <>
      <span className={`${base} -left-1 -top-1 border-l-2 border-t-2`} style={{ borderColor: color }} />
      <span className={`${base} -right-1 -top-1 border-r-2 border-t-2`} style={{ borderColor: color }} />
      <span className={`${base} -left-1 -bottom-1 border-b-2 border-l-2`} style={{ borderColor: color }} />
      <span className={`${base} -right-1 -bottom-1 border-b-2 border-r-2`} style={{ borderColor: color }} />
    </>
  );
}

const STATS = [
  { icon: Users, label: 'Pemain aktif', value: '12.000+' },
  { icon: Trophy, label: 'Komunitas', value: '80+' },
  { icon: Sparkles, label: 'Quest selesai', value: '45.000+' },
];

const CATEGORIES = [
  { name: 'Percussion', desc: 'Drum, kendang, marimba.' },
  { name: 'Woodwind', desc: 'Seruling, klarinet, saksofon.' },
  { name: 'Brass', desc: 'Trompet, trombon, French horn.' },
  { name: 'String', desc: 'Gitar, biola, cello.' },
];

const QUEST_MAP: { label: string; status: 'done' | 'current' | 'locked' }[] = [
  { label: 'Materi Dasar', status: 'done' },
  { label: 'Quiz Nada', status: 'done' },
  { label: 'Video Etude I', status: 'done' },
  { label: 'Materi Ritme', status: 'current' },
  { label: 'Quiz Interval', status: 'locked' },
  { label: 'Video Etude II', status: 'locked' },
  { label: 'Ujian Akhir', status: 'locked' },
];

const FEATURES = [
  {
    icon: Swords,
    accent: '#38BDF8',
    tag: 'MAIN QUEST',
    reward: '+120 XP',
    title: '7 Birama Pembelajaran',
    desc: 'Level berjenjang: materi, quiz, lalu unggah video latihanmu. Reward XP naik setiap birama yang kamu tamatkan.',
  },
  {
    icon: Flame,
    accent: '#F87171',
    tag: 'DAILY QUEST',
    reward: '+40 XP/hari',
    title: 'Misi Harian',
    desc: 'Enam kuis ringan dari komunitasmu. Cepat dikerjakan, XP kejutan menanti di setiap penyelesaian.',
  },
  {
    icon: Trophy,
    accent: '#FBBF24',
    tag: 'EVENT QUEST',
    reward: '+500 XP',
    title: 'Challenge Komunitas',
    desc: 'Satu misi video unjuk kemampuan yang sedang berlangsung, dengan reward XP terbesar di komunitas.',
  },
  {
    icon: MessageSquare,
    accent: '#4ADE80',
    tag: 'GUILD HALL',
    reward: 'Sosial',
    title: 'Forum Diskusi',
    desc: 'Tempat bertukar teknik, bertanya, dan merayakan progres bersama sesama anggota komunitas.',
  },
];

const MENU = [
  { href: '/login', label: 'Lanjutkan', hint: 'Masuk dengan akun yang sudah ada' },
  { href: '/register', label: 'Game Baru', hint: 'Daftar dan buat karaktermu' },
];

const nodeStyles: Record<
  'done' | 'current' | 'locked',
  { ring: string; bg: string; text: string; icon: React.ReactNode }
> = {
  done: {
    ring: 'border-[#4ADE80]',
    bg: 'bg-[#4ADE80]/15',
    text: 'text-[#4ADE80]',
    icon: <Check size={16} />,
  },
  current: {
    ring: 'border-[#38BDF8]',
    bg: 'bg-gradient-to-br from-[#38BDF8] to-[#818CF8]',
    text: 'text-[#0B1120]',
    icon: <Play size={16} />,
  },
  locked: {
    ring: 'border-white/15',
    bg: 'bg-white/[0.03]',
    text: 'text-white/30',
    icon: <Lock size={14} />,
  },
};

/** Keyframes untuk efek berkedip ala arcade + muncul bertahap untuk menu */
const LOCAL_CSS = `
@media (prefers-reduced-motion: no-preference) {
  @keyframes sonaria-blink { 0%, 49% { opacity: 1 } 50%, 100% { opacity: 0 } }
  @keyframes sonaria-pop { from { opacity: 0; transform: translateY(8px) } to { opacity: 1; transform: none } }
  .sonaria-blink { animation: sonaria-blink 1.1s steps(1, end) infinite; }
  .sonaria-pop { animation: sonaria-pop .28s steps(4, end) both; }
}
`;

function TitleScreen() {
  const [started, setStarted] = useState(false);
  const [active, setActive] = useState(0);
  const startRef = useRef<HTMLButtonElement>(null);
  const itemRefs = useRef<Array<HTMLAnchorElement | null>>([]);

  const begin = () => {
    setStarted(true);
    setActive(0);
  };

  const back = () => {
    setStarted(false);
    // fokus dikembalikan setelah tombol START dirender lagi
    requestAnimationFrame(() => startRef.current?.focus());
  };

  // Pindah fokus ke menu pertama begitu START ditekan
  useEffect(() => {
    if (started) itemRefs.current[0]?.focus();
  }, [started]);

  // Navigasi keyboard: ↑ ↓ untuk memilih, Esc untuk kembali.
  // (Enter sudah ditangani native oleh link/tombol yang sedang fokus.)
  useEffect(() => {
    const onKey = (e: KeyboardEvent) => {
      if (!started) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        const next =
          e.key === 'ArrowDown'
            ? (active + 1) % MENU.length
            : (active - 1 + MENU.length) % MENU.length;
        setActive(next);
        itemRefs.current[next]?.focus();
      } else if (e.key === 'Escape') {
        back();
      }
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [started, active]);

  const scrollToInfo = () =>
    document.getElementById('info')?.scrollIntoView({ behavior: 'smooth' });

  return (
    <section className="relative flex min-h-screen flex-col items-center justify-center px-6 py-16 text-center">
      <img
        src="/images/logo.png"
        alt=""
        className="h-24 w-24 object-contain sm:h-28 sm:w-28"
        style={{ imageRendering: 'pixelated' }}
      />

      <h1
        className="mt-6 text-5xl font-[var(--font-pixel)] tracking-[0.12em] text-white sm:text-7xl md:text-8xl"
        style={{
          textShadow:
            '4px 4px 0 #818CF8, 8px 8px 0 rgba(56,189,248,0.35), 0 0 40px rgba(147,197,253,0.45)',
        }}
      >
        SONARIA
      </h1>

      <p className="mt-8 max-w-sm text-sm font-[var(--font-pixel-mono)] text-[#C7D2FE] sm:text-base">
        Belajar musik jadi petualangan. Naik level setiap kali kamu berlatih.
      </p>

      {/* Area tombol: tinggi dikunci supaya layout nggak loncat saat START berubah jadi menu */}
      <div className="mt-12 flex min-h-[200px] w-full max-w-xs flex-col items-center">
        {!started ? (
          <div className="flex flex-col items-center gap-5">
            <button
              ref={startRef}
              type="button"
              onClick={begin}
              autoFocus
              className="px-12 py-4 text-base font-[var(--font-pixel)] tracking-[0.2em] text-[#0B1120] transition-transform hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-white/70"
              style={{
                clipPath: PIXEL_CLIP,
                background: 'linear-gradient(90deg,#38BDF8,#818CF8)',
                boxShadow: '0 0 30px rgba(56,189,248,0.45)',
              }}
            >
              START
            </button>
            <span className="sonaria-blink text-[10px] font-[var(--font-pixel-mono)] text-[#93C5FD]/80">
              tekan START atau Enter untuk memulai
            </span>
          </div>
        ) : (
          <div className="sonaria-pop flex w-full flex-col items-stretch gap-3" role="menu">
            {MENU.map((item, i) => {
              const isActive = active === i;
              return (
                <Link
                  key={item.href}
                  ref={(el) => {
                    itemRefs.current[i] = el as HTMLAnchorElement | null;
                  }}
                  href={item.href}
                  role="menuitem"
                  onMouseEnter={() => setActive(i)}
                  onFocus={() => setActive(i)}
                  className="relative flex flex-col items-center px-6 py-3 text-center transition-colors focus-visible:outline-none"
                  style={{
                    clipPath: PIXEL_CLIP,
                    background: isActive
                      ? 'linear-gradient(90deg,#38BDF8,#818CF8)'
                      : 'rgba(255,255,255,0.08)',
                    color: isActive ? '#0B1120' : '#FFFFFF',
                    boxShadow: isActive ? '0 0 25px rgba(56,189,248,0.4)' : 'none',
                  }}
                >
                  <span
                    aria-hidden
                    className={`absolute left-4 top-1/2 -translate-y-1/2 text-xs font-[var(--font-pixel)] ${
                      isActive ? 'sonaria-blink' : 'invisible'
                    }`}
                  >
                    ▶
                  </span>
                  <span className="text-sm font-[var(--font-pixel)] tracking-widest">
                    {item.label}
                  </span>
                  <span
                    className="mt-1 text-[10px] font-[var(--font-pixel-mono)]"
                    style={{ opacity: isActive ? 0.8 : 0.6 }}
                  >
                    {item.hint}
                  </span>
                </Link>
              );
            })}
          </div>
        )}
      </div>

      <button
        type="button"
        onClick={scrollToInfo}
        className="absolute bottom-16 flex flex-col items-center gap-1 text-[10px] font-[var(--font-pixel-mono)] text-[#93C5FD]/70 hover:text-white focus-visible:outline-none focus-visible:text-white"
      >
        Lihat isi game
        <ChevronDown size={16} className="motion-safe:animate-bounce" />
      </button>

      <p className="absolute bottom-5 text-[9px] font-[var(--font-pixel)] tracking-widest text-white/35">
        © SONARIA &nbsp; 1 PLAYER
      </p>
    </section>
  );
}

function Landing() {
  return (
    <GuestLayout title="Sonaria — Komunitas Belajar Musik">
      <style>{LOCAL_CSS}</style>
      <div className="relative min-h-screen overflow-x-hidden text-[#F3EEE2]">
        {/* background gradasi diagonal: ungu di kiri atas -> biru tua -> hitam kebiruan di kanan bawah */}
        <div
          className="fixed inset-0 z-0"
          aria-hidden
          style={{
            background:
              'linear-gradient(to top left, #020617 0%, #0A1128 15%, #111827 30%, #172554 50%, #1E3A8A 65%, #312E81 80%, #4C1D95 92%, #581C87 100%)',
          }}
        />

        {/* tekstur scanline tipis biar berasa layar game retro */}
        <div
          className="pointer-events-none fixed inset-0 z-20 opacity-[0.04]"
          style={{
            backgroundImage:
              'repeating-linear-gradient(0deg, #fff 0px, #fff 1px, transparent 1px, transparent 3px)',
          }}
          aria-hidden
        />

        <div className="relative z-10">
          {/* TITLE SCREEN */}
          <TitleScreen />

          {/* TENTANG SONARIA */}
          <section id="info" className="border-t border-white/10 px-6 py-20">
            <div className="mx-auto max-w-6xl">
              <div className="grid gap-12 md:grid-cols-2 md:items-center">
                <div>
                  <p className="text-[10px] font-[var(--font-pixel)] tracking-[0.25em] text-[#93C5FD] uppercase">
                    Tentang game
                  </p>
                  <h2 className="mt-3 text-xl font-[var(--font-pixel)] leading-relaxed text-white sm:text-2xl">
                    Belajar alat musik, rasa RPG.
                  </h2>
                  <p className="mt-5 max-w-md text-base leading-relaxed font-[var(--font-pixel-mono)] text-[#C7D2FE]">
                    Sonaria mengubah proses belajar alat musik jadi RPG berjenjang: pilih kelas
                    instrumenmu, gabung guild komunitas, dan kumpulkan XP dari materi, quiz,
                    sampai video latihan yang dinilai langsung oleh sesama pemain.
                  </p>

                  {/* stat chips ala HUD */}
                  <div className="mt-8 flex flex-wrap gap-3">
                    {STATS.map(({ icon: Icon, label, value }) => (
                      <div
                        key={label}
                        className="flex items-center gap-2 rounded-full border border-white/15 bg-white/[0.04] px-3 py-1.5"
                      >
                        <Icon size={14} className="text-[#38BDF8]" />
                        <span className="text-xs font-[var(--font-pixel)] text-white">{value}</span>
                        <span className="text-[10px] font-[var(--font-pixel-mono)] text-[#93C5FD]/70">
                          {label}
                        </span>
                      </div>
                    ))}
                  </div>
                </div>

                {/* Kartu progres = "character sheet" */}
                <PixelPanel className="mx-auto w-full max-w-sm">
                  <div className="p-6">
                    <div className="mb-4 flex items-center justify-between">
                      <span className="text-[9px] font-[var(--font-pixel)] tracking-[0.2em] text-[#93C5FD] uppercase">
                        Character sheet
                      </span>
                      <span className="text-[10px] font-[var(--font-pixel)] text-[#38BDF8]">
                        LV 4 / 7
                      </span>
                    </div>

                    <div className="mb-5 h-3 w-full overflow-hidden rounded-full border border-white/15 bg-white/[0.03]">
                      <div
                        className="h-full rounded-full bg-gradient-to-r from-[#38BDF8] to-[#818CF8]"
                        style={{ width: '57%', boxShadow: '0 0 10px rgba(56,189,248,0.6)' }}
                      />
                    </div>

                    <div className="space-y-3">
                      {['Materi Fingering Dasar', 'Quiz Tangga Nada', 'Video Latihan Etude I'].map(
                        (t, idx) => (
                          <div
                            key={t}
                            className="flex items-center gap-3 rounded-lg border border-white/10 bg-white/[0.03] px-3 py-2.5"
                          >
                            <span
                              className="flex h-5 w-5 shrink-0 items-center justify-center rounded-full"
                              style={{
                                backgroundColor: idx < 2 ? '#4ADE80' : '#38BDF8',
                                boxShadow: `0 0 8px ${idx < 2 ? '#4ADE80' : '#38BDF8'}`,
                              }}
                            >
                              <Check size={12} className="text-[#0B1120]" />
                            </span>
                            <span className="font-[var(--font-pixel-mono)] text-sm text-[#CBD5F5]">
                              {t}
                            </span>
                          </div>
                        ),
                      )}
                    </div>
                  </div>
                </PixelPanel>
              </div>
            </div>
          </section>

          {/* CHARACTER SELECT — kategori alat musik */}
          <section className="border-y border-white/10 px-6 py-16">
            <div className="mx-auto max-w-6xl">
              <p className="text-[10px] font-[var(--font-pixel)] tracking-[0.25em] text-[#93C5FD] uppercase">
                Character select
              </p>
              <h2 className="mt-3 text-xl font-[var(--font-pixel)] text-white sm:text-2xl">
                Pilih kelasmu
              </h2>
              <p className="mt-3 max-w-lg font-[var(--font-pixel-mono)] text-sm text-[#93C5FD]">
                Setiap kelas instrumen punya jalur quest dan guild komunitasnya sendiri.
              </p>

              <div className="mt-10 grid grid-cols-2 gap-4 sm:gap-6 md:grid-cols-4">
                {CATEGORIES.map((c) => {
                  const Icon = getCategoryIcon(c.name);
                  return (
                    <div key={c.name} className="group relative">
                      <CornerBrackets />
                      <PixelPanel className="h-full">
                        <div className="flex min-h-[220px] flex-col items-center justify-center gap-4 px-4 py-8 text-center transition-colors duration-300 group-hover:bg-white/[0.03] sm:min-h-[250px]">
                          <span className="h-14 w-14 text-[#93C5FD] transition-colors group-hover:text-[#38BDF8] sm:h-16 sm:w-16">
                            <Icon />
                          </span>
                          <span className="text-sm font-[var(--font-pixel)] tracking-widest text-white/90 uppercase sm:text-base">
                            {c.name}
                          </span>
                          <span className="font-[var(--font-pixel-mono)] text-xs text-[#93C5FD]/80">
                            {c.desc}
                          </span>
                        </div>
                      </PixelPanel>
                    </div>
                  );
                })}
              </div>
            </div>
          </section>

          {/* PETA QUEST — 7 birama */}
          <section className="px-6 py-16">
            <div className="mx-auto max-w-6xl">
              <p className="text-[10px] font-[var(--font-pixel)] tracking-[0.25em] text-[#93C5FD] uppercase">
                Quest map
              </p>
              <h2 className="mt-3 text-xl font-[var(--font-pixel)] text-white sm:text-2xl">
                7 birama menuju naik level
              </h2>
              <p className="mt-3 max-w-lg font-[var(--font-pixel-mono)] text-sm text-[#93C5FD]">
                Setiap komunitas punya main quest berjenjang tujuh langkah. Selesaikan satu,
                buka jalan ke berikutnya.
              </p>

              <div className="relative mt-14">
                <div className="absolute left-0 right-0 top-7 hidden h-0 border-t-2 border-dashed border-white/15 sm:block" />
                <div className="flex gap-8 overflow-x-auto pb-4 sm:justify-between sm:gap-2">
                  {QUEST_MAP.map((q, i) => {
                    const s = nodeStyles[q.status];
                    return (
                      <div
                        key={q.label}
                        className={`relative z-10 flex w-24 shrink-0 flex-col items-center gap-2 text-center ${
                          i % 2 === 1 ? 'sm:translate-y-6' : ''
                        }`}
                      >
                        <div
                          className={`relative flex h-14 w-14 items-center justify-center rounded-full border-2 ${s.ring} ${s.bg} ${s.text}`}
                        >
                          {q.status === 'current' && (
                            <span className="absolute inset-0 rounded-full border-2 border-[#38BDF8] opacity-40 motion-safe:animate-ping" />
                          )}
                          {s.icon}
                        </div>
                        <span className="text-[9px] font-[var(--font-pixel)] tracking-wide text-white/40">
                          B{i + 1}
                        </span>
                        <span className="font-[var(--font-pixel-mono)] text-[11px] leading-tight text-[#CBD5F5]">
                          {q.label}
                        </span>
                      </div>
                    );
                  })}
                </div>
              </div>
            </div>
          </section>

          {/* QUEST BOARD — fitur */}
          <section className="border-t border-white/10 px-6 py-16">
            <div className="mx-auto max-w-6xl">
              <p className="text-[10px] font-[var(--font-pixel)] tracking-[0.25em] text-[#93C5FD] uppercase">
                Quest board
              </p>
              <h2 className="mt-3 text-xl font-[var(--font-pixel)] text-white sm:text-2xl">
                Di dalam setiap guild
              </h2>
              <p className="mt-3 max-w-lg font-[var(--font-pixel-mono)] text-sm text-[#93C5FD]">
                Empat papan quest yang selalu ada di setiap komunitas Sonaria.
              </p>

              <div className="mt-10 grid gap-5 sm:grid-cols-2">
                {FEATURES.map(({ icon: Icon, accent, tag, reward, title, desc }) => (
                  <PixelPanel key={title}>
                    <div className="p-6">
                      <div className="flex items-center justify-between">
                        <span
                          className="rounded-full border px-2.5 py-1 text-[9px] font-[var(--font-pixel)] tracking-wider uppercase"
                          style={{ borderColor: `${accent}55`, color: accent }}
                        >
                          {tag}
                        </span>
                        <span className="text-[10px] font-[var(--font-pixel-mono)] text-[#FBBF24]">
                          {reward}
                        </span>
                      </div>
                      <Icon size={22} className="mt-4" style={{ color: accent }} />
                      <h3 className="mt-3 text-base font-[var(--font-pixel)] text-white">{title}</h3>
                      <p className="mt-2 font-[var(--font-pixel-mono)] text-sm leading-relaxed text-[#CBD5F5]">
                        {desc}
                      </p>
                    </div>
                  </PixelPanel>
                ))}
              </div>
            </div>
          </section>

          {/* PENUTUP — kembali ke title screen */}
          <section className="px-6 pb-24">
            <div className="mx-auto max-w-6xl">
              <PixelPanel borderColor="rgba(56,189,248,0.45)" bg="rgba(11,17,32,0.85)">
                <div
                  className="px-8 py-14 text-center"
                  style={{ boxShadow: '0 0 60px rgba(56,189,248,0.12) inset' }}
                >
                  <h2 className="text-2xl font-[var(--font-pixel)] text-white sm:text-3xl">
                    Birama pertamamu menanti.
                  </h2>
                  <p className="mx-auto mt-4 max-w-md font-[var(--font-pixel-mono)] text-sm text-[#C7D2FE]">
                    Buat karaktermu, pilih instrumen, dan gabung dengan guild yang tepat untukmu.
                  </p>
                  <div className="mt-7 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <Link
                      href="/register"
                      className="px-7 py-3 text-xs font-[var(--font-pixel)] text-[#0B1120] transition-transform hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-white/70"
                      style={{
                        clipPath: PIXEL_CLIP,
                        background: 'linear-gradient(90deg,#38BDF8,#818CF8)',
                        boxShadow: '0 0 25px rgba(56,189,248,0.35)',
                      }}
                    >
                      Game Baru
                    </Link>
                    <Link
                      href="/login"
                      className="px-7 py-3 text-xs font-[var(--font-pixel)] text-white transition-transform hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-white/70"
                      style={{ clipPath: PIXEL_CLIP, background: 'rgba(255,255,255,0.1)' }}
                    >
                      Lanjutkan
                    </Link>
                  </div>
                </div>
              </PixelPanel>
            </div>
          </section>
        </div>
      </div>
    </GuestLayout>
  );
}

// Halaman ini sudah membungkus dirinya sendiri dengan GuestLayout (tanpa
// Sidebar). Baris di bawah ini WAJIB ada supaya default persistent layout
// di app.tsx (yang membungkus semua halaman dengan AppLayout/Sidebar)
// tidak ikut menimpa Landing page.
Landing.layout = (page: React.ReactNode) => page;

export default Landing;