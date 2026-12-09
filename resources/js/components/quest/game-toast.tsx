import React, { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { Award, CircleAlert, CircleCheck, Info, X } from 'lucide-react';
import { PixelPanel } from '@/components/quest/quest-ui';
import { playSfx, type SfxType } from '@/lib/game-sfx';
import type { XpReward } from '@/lib/reward-bus';

export type GameToastType = Extract<SfxType, 'info' | 'success' | 'error' | 'achievement'>;

export interface GameToastOptions {
  type?: GameToastType;
  title: string;
  message?: string;
  /** ms, default 4500 (achievement 6000) */
  duration?: number;
  /** matikan suara untuk popup ini saja */
  silent?: boolean;
  /** default 'top-center'. Notifikasi lonceng memakai 'top-right'. */
  position?: 'top-center' | 'top-right';
}

const THEME: Record<GameToastType, { color: string; label: string; Icon: React.ElementType }> = {
  info: { color: '#38BDF8', label: 'INFO', Icon: Info },
  success: { color: '#4ADE80', label: 'BERHASIL', Icon: CircleCheck },
  error: { color: '#F87171', label: 'GAGAL', Icon: CircleAlert },
  achievement: { color: '#D9A441', label: 'PENCAPAIAN', Icon: Award },
};

const GT_STYLE = `
  @keyframes gt-drop {
    0%   { transform: translateY(-140%) scale(.96); opacity: 0; }
    55%  { transform: translateY(8%) scale(1.02); opacity: 1; }
    75%  { transform: translateY(-3%) scale(1); }
    100% { transform: translateY(0) scale(1); }
  }
  @keyframes gt-timer { from { width: 100%; } to { width: 0%; } }
  @keyframes gt-shine { from { transform: translateX(-120%); } to { transform: translateX(320%); } }
  .game-toast { animation: gt-drop .5s cubic-bezier(.22,1,.36,1) both; }
  @media (prefers-reduced-motion: reduce) {
    .game-toast { animation: none; }
    .game-toast .gt-shine { display: none; }
    .game-toast .gt-bar { transition: none !important; }
  }
`;

/* ------------------------------------------------------------------ */
/* Toast umum (notifikasi, achievement, badge, dsb)                     */
/* ------------------------------------------------------------------ */
function GameToastView({
  id,
  type,
  title,
  message,
  duration,
}: Required<Pick<GameToastOptions, 'type' | 'title'>> & {
  id: string | number;
  duration: number;
  message?: string;
}) {
  const { color, label, Icon } = THEME[type];
  const isAchievement = type === 'achievement';

  return (
    <div className="game-toast w-[340px] max-w-[calc(100vw-2rem)]" role="status" aria-live="polite">
      <style>{GT_STYLE}</style>

      <PixelPanel borderColor={color} bg="rgba(6,10,25,0.96)">
        <div className="relative overflow-hidden">
          {isAchievement && (
            <span
              className="gt-shine pointer-events-none absolute inset-y-0 left-0 w-1/4"
              style={{
                background: 'linear-gradient(90deg, transparent, rgba(217,164,65,0.28), transparent)',
                animation: 'gt-shine 1.1s .35s ease-out 1 both',
              }}
              aria-hidden
            />
          )}

          <div className="flex items-start gap-3 px-4 py-3">
            <div
              className="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center"
              style={{ backgroundColor: `${color}22`, border: `2px solid ${color}` }}
            >
              <Icon size={18} style={{ color }} />
            </div>

            <div className="min-w-0 flex-1">
              <p className="font-[var(--font-pixel)] text-[9px] tracking-wider" style={{ color }}>
                {label}
              </p>
              <p className="mt-1 font-[var(--font-pixel-mono)] text-sm text-[#F3EEE2]">{title}</p>
              {message && (
                <p className="mt-0.5 line-clamp-3 font-[var(--font-pixel-mono)] text-xs text-[#93C5FD]/70">{message}</p>
              )}
            </div>

            <button
              type="button"
              onClick={() => toast.dismiss(id)}
              className="shrink-0 text-[#93C5FD]/50 transition-colors hover:text-[#F3EEE2]"
              aria-label="Tutup notifikasi"
            >
              <X size={14} />
            </button>
          </div>

          <div className="h-1 w-full bg-white/5">
            <div
              className="h-full"
              style={{ backgroundColor: color, animation: `gt-timer ${duration}ms linear forwards` }}
            />
          </div>
        </div>
      </PixelPanel>
    </div>
  );
}

/** Popup ala game + SFX. Panggil dari mana saja. */
export function gameToast({
  type = 'info',
  title,
  message,
  duration,
  silent = false,
  position = 'top-center',
}: GameToastOptions) {
  const ms = duration ?? (type === 'achievement' ? 6000 : 4500);
  if (!silent) playSfx(type);

  return toast.custom(
    (id) => <GameToastView id={id} type={type} title={title} message={message} duration={ms} />,
    { duration: ms, position },
  );
}

/* ------------------------------------------------------------------ */
/* Toast XP: "+N XP" dan progress bar level yang bergerak               */
/* ------------------------------------------------------------------ */
function XpToastView({ id, xp }: { id: string | number; xp: XpReward }) {
  const [pct, setPct] = useState(xp.before.progress);

  useEffect(() => {
    // Bar mulai dari posisi lama, lalu bergerak. Kalau naik level, penuhi sampai 100%.
    const t = window.setTimeout(() => setPct(xp.leveled_up ? 100 : xp.after.progress), 400);
    return () => window.clearTimeout(t);
  }, [xp]);

  const source = xp.sources[0];
  const detail =
    xp.after.xp_needed === null
      ? 'Level maksimum'
      : `${xp.after.xp_into_level} / ${xp.after.xp_needed} XP`;

  return (
    <div className="game-toast w-[320px] max-w-[calc(100vw-2rem)]" role="status" aria-live="polite">
      <style>{GT_STYLE}</style>

      <PixelPanel borderColor="#38BDF8" bg="rgba(6,10,25,0.96)">
        <div className="px-4 py-3">
          <div className="flex items-center justify-between">
            <span className="font-[var(--font-pixel)] text-sm text-[#4ADE80]">+{xp.gained} XP</span>
            <span
              className="font-[var(--font-pixel)] text-[9px] tracking-wider"
              style={{ color: xp.leveled_up ? '#D9A441' : '#93C5FD' }}
            >
              {xp.leveled_up ? 'LEVEL UP!' : `LV ${xp.after.level ?? '-'}`}
            </span>
          </div>

          {source && (
            <p className="mt-1 truncate font-[var(--font-pixel-mono)] text-[11px] text-[#93C5FD]/60">{source}</p>
          )}

          <div className="mt-2 h-3 w-full overflow-hidden border border-white/20 bg-white/5">
            <div
              className="gt-bar h-full"
              style={{
                width: `${pct}%`,
                transition: 'width 900ms cubic-bezier(.22,1,.36,1)',
                background: 'linear-gradient(90deg,#38BDF8,#818CF8)',
                boxShadow: '0 0 10px rgba(56,189,248,0.6)',
              }}
            />
          </div>
          <div className="mt-1 flex justify-between font-[var(--font-pixel-mono)] text-[10px] text-[#93C5FD]/60">
            <span>{detail}</span>
            <button
              type="button"
              onClick={() => toast.dismiss(id)}
              className="hover:text-[#F3EEE2]"
              aria-label="Tutup"
            >
              <X size={11} />
            </button>
          </div>
        </div>
      </PixelPanel>
    </div>
  );
}

export function gameXpToast(xp: XpReward) {
  playSfx('xp');
  return toast.custom((id) => <XpToastView id={id} xp={xp} />, { duration: 3800, position: 'top-center' });
}
