import React, { useEffect, useState } from 'react';
import { CircleAlert, CircleCheck, Sparkles, Trophy } from 'lucide-react';
import { PixelButton, PixelPanel } from '@/components/quest/quest-ui';
import { playSfx } from '@/lib/game-sfx';
import { subscribeModal, type ModalItem, type ResultVariant } from '@/lib/reward-bus';

/** Urutan tampil kalau beberapa modal masuk bersamaan: hasil -> main quest -> naik level */
const PRIORITY: Record<ModalItem['kind'], number> = { result: 0, mainQuest: 1, levelUp: 2 };

const VARIANT_LABEL: Record<ResultVariant, string> = {
  quiz: 'QUIZ',
  daily: 'DAILY MISSION',
  practice: 'PRACTICE',
  challenge: 'CHALLENGE',
};

const STYLE = `
  @keyframes rh-fade { from { opacity: 0; } to { opacity: 1; } }
  @keyframes rh-pop {
    0%   { transform: scale(.6) translateY(24px); opacity: 0; }
    60%  { transform: scale(1.05) translateY(0); opacity: 1; }
    100% { transform: scale(1); opacity: 1; }
  }
  @keyframes rh-float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }
  .rh-overlay { animation: rh-fade .2s ease-out both; }
  .rh-card { animation: rh-pop .45s cubic-bezier(.22,1,.36,1) both; }
  .rh-float { animation: rh-float 1.6s ease-in-out infinite; }
  @media (prefers-reduced-motion: reduce) {
    .rh-overlay, .rh-card, .rh-float { animation: none; }
  }
`;

function ModalShell({
  color,
  label,
  onClose,
  children,
}: {
  color: string;
  label: string;
  onClose: () => void;
  children: React.ReactNode;
}) {
  useEffect(() => {
    const onKey = (e: KeyboardEvent) => e.key === 'Escape' && onClose();
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [onClose]);

  return (
    <div
      className="rh-overlay fixed inset-0 z-[100] flex items-center justify-center bg-black/70 p-4"
      role="dialog"
      aria-modal="true"
      aria-label={label}
    >
      <style>{STYLE}</style>
      <div className="rh-card w-full max-w-sm">
        <PixelPanel borderColor={color} bg="rgba(6,10,25,0.98)">
          <div className="px-6 py-7 text-center">{children}</div>
        </PixelPanel>
      </div>
    </div>
  );
}

function ResultModal({ item, onClose }: { item: Extract<ModalItem, { kind: 'result' }>; onClose: () => void }) {
  const color = item.passed ? '#4ADE80' : '#F87171';
  const Icon = item.passed ? CircleCheck : CircleAlert;

  return (
    <ModalShell color={color} label={item.title} onClose={onClose}>
      <div
        className="rh-float mx-auto flex h-16 w-16 items-center justify-center"
        style={{ backgroundColor: `${color}22`, border: `2px solid ${color}` }}
      >
        <Icon size={32} style={{ color }} />
      </div>

      <p className="mt-4 font-[var(--font-pixel)] text-[9px] tracking-wider" style={{ color }}>
        {VARIANT_LABEL[item.variant]}
      </p>
      <h2 className="mt-2 font-[var(--font-pixel)] text-base leading-relaxed text-[#F3EEE2]">{item.title}</h2>
      {item.subtitle && (
        <p className="mt-2 font-[var(--font-pixel-mono)] text-xs text-[#93C5FD]/70">{item.subtitle}</p>
      )}

      {item.stats && item.stats.length > 0 && (
        <dl className="mt-4 grid grid-cols-2 gap-2">
          {item.stats.map((s) => (
            <div key={s.label} className="border border-white/15 bg-white/[0.03] px-3 py-2">
              <dt className="font-[var(--font-pixel-mono)] text-[10px] text-[#93C5FD]/60">{s.label}</dt>
              <dd className="mt-0.5 font-[var(--font-pixel)] text-sm text-[#F3EEE2]">{s.value}</dd>
            </div>
          ))}
        </dl>
      )}

      <PixelButton onClick={onClose} className="mt-6 w-full">
        Lanjut
      </PixelButton>
    </ModalShell>
  );
}

function MainQuestModal({ item, onClose }: { item: Extract<ModalItem, { kind: 'mainQuest' }>; onClose: () => void }) {
  const color = '#D9A441';
  return (
    <ModalShell color={color} label="Main Quest selesai" onClose={onClose}>
      <div
        className="rh-float mx-auto flex h-16 w-16 items-center justify-center"
        style={{ backgroundColor: `${color}22`, border: `2px solid ${color}` }}
      >
        <Trophy size={32} style={{ color }} />
      </div>
      <p className="mt-4 font-[var(--font-pixel)] text-[9px] tracking-wider" style={{ color }}>
        MAIN QUEST SELESAI
      </p>
      <h2 className="mt-2 font-[var(--font-pixel)] text-base leading-relaxed text-[#F3EEE2]">{item.title}</h2>
      <p className="mt-2 font-[var(--font-pixel-mono)] text-xs text-[#93C5FD]/70">
        Semua materi, quiz, dan practice sudah kamu tuntaskan.
      </p>
      <PixelButton onClick={onClose} className="mt-6 w-full">
        Lanjut
      </PixelButton>
    </ModalShell>
  );
}

function LevelUpModal({ item, onClose }: { item: Extract<ModalItem, { kind: 'levelUp' }>; onClose: () => void }) {
  const color = '#D9A441';
  return (
    <ModalShell color={color} label="Naik level" onClose={onClose}>
      <Sparkles size={22} className="rh-float mx-auto" style={{ color }} />
      <p className="mt-3 font-[var(--font-pixel)] text-xs tracking-wider" style={{ color }}>
        LEVEL UP!
      </p>

      <div className="mt-4 flex items-center justify-center gap-4 font-[var(--font-pixel)]">
        {item.from !== null && (
          <>
            <span className="text-xl text-[#93C5FD]/50">{item.from}</span>
            <span className="text-sm text-[#93C5FD]/50">&gt;</span>
          </>
        )}
        <span className="text-5xl text-[#F3EEE2]" style={{ textShadow: `0 0 18px ${color}` }}>
          {item.to}
        </span>
      </div>

      {item.title && (
        <p className="mt-3 font-[var(--font-pixel-mono)] text-sm text-[#F3EEE2]">{item.title}</p>
      )}
      <p className="mt-1 font-[var(--font-pixel-mono)] text-xs text-[#93C5FD]/60">
        Terus berlatih untuk membuka level berikutnya.
      </p>

      <PixelButton onClick={onClose} className="mt-6 w-full">
        Lanjut
      </PixelButton>
    </ModalShell>
  );
}

/** Pasang SEKALI di app.tsx (di sebelah <Toaster />). */
export default function RewardHost() {
  const [queue, setQueue] = useState<ModalItem[]>([]);
  const [current, setCurrent] = useState<ModalItem | null>(null);

  useEffect(() => subscribeModal((item) => setQueue((q) => [...q, item])), []);

  // Ambil modal berikutnya setelah jeda singkat, supaya modal yang masuk
  // bersamaan bisa diurutkan berdasarkan prioritas.
  useEffect(() => {
    if (current || queue.length === 0) return;

    const t = window.setTimeout(() => {
      let best = 0;
      queue.forEach((it, i) => {
        if (PRIORITY[it.kind] < PRIORITY[queue[best].kind]) best = i;
      });
      setCurrent(queue[best]);
      setQueue(queue.filter((_, i) => i !== best));
    }, 250);

    return () => window.clearTimeout(t);
  }, [queue, current]);

  useEffect(() => {
    if (!current) return;
    if (current.kind === 'levelUp') playSfx('levelup');
    else if (current.kind === 'mainQuest') playSfx('achievement');
    else playSfx(current.passed ? 'success' : 'error');
  }, [current]);

  const close = () => setCurrent(null);

  if (!current) return null;
  if (current.kind === 'result') return <ResultModal item={current} onClose={close} />;
  if (current.kind === 'mainQuest') return <MainQuestModal item={current} onClose={close} />;
  return <LevelUpModal item={current} onClose={close} />;
}
