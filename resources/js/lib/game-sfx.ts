/**
 * SFX 8-bit lewat Web Audio API, tanpa file audio.
 * Browser memblokir suara sebelum user pernah klik/tap di halaman,
 * jadi kalau belum ada interaksi, suara dilewati diam-diam (tidak error).
 */
export type SfxType = 'info' | 'success' | 'error' | 'achievement' | 'xp' | 'levelup';

const STORAGE_KEY = 'sonaria:sfx';

let ctx: AudioContext | null = null;

function getCtx(): AudioContext | null {
  if (typeof window === 'undefined') return null;
  const Ctor = window.AudioContext ?? (window as unknown as { webkitAudioContext?: typeof AudioContext }).webkitAudioContext;
  if (!Ctor) return null;
  if (!ctx) ctx = new Ctor();
  return ctx;
}

export function isSfxEnabled(): boolean {
  try {
    return localStorage.getItem(STORAGE_KEY) !== 'off';
  } catch {
    return true;
  }
}

export function setSfxEnabled(on: boolean) {
  try {
    localStorage.setItem(STORAGE_KEY, on ? 'on' : 'off');
  } catch {
    /* abaikan */
  }
}

type Note = { freq: number; start: number; dur: number; wave?: OscillatorType; vol?: number };

const SEQUENCES: Record<SfxType, Note[]> = {
  info: [
    { freq: 659, start: 0, dur: 0.08 },
    { freq: 880, start: 0.09, dur: 0.12 },
  ],
  success: [
    { freq: 523, start: 0, dur: 0.08 },
    { freq: 659, start: 0.08, dur: 0.08 },
    { freq: 784, start: 0.16, dur: 0.18 },
  ],
  achievement: [
    { freq: 523, start: 0, dur: 0.09 },
    { freq: 659, start: 0.09, dur: 0.09 },
    { freq: 784, start: 0.18, dur: 0.09 },
    { freq: 1047, start: 0.27, dur: 0.16 },
    { freq: 784, start: 0.44, dur: 0.06, vol: 0.5 },
    { freq: 1047, start: 0.5, dur: 0.06, vol: 0.5 },
    { freq: 1319, start: 0.56, dur: 0.3, wave: 'triangle' },
  ],
  error: [
    { freq: 220, start: 0, dur: 0.12, wave: 'sawtooth', vol: 0.12 },
    { freq: 147, start: 0.13, dur: 0.22, wave: 'sawtooth', vol: 0.12 },
  ],
  // "koin" kecil, untuk toast XP
  xp: [
    { freq: 1175, start: 0, dur: 0.05, vol: 0.1 },
    { freq: 1568, start: 0.06, dur: 0.1, vol: 0.1 },
  ],
  // fanfare panjang, untuk modal naik level
  levelup: [
    { freq: 523, start: 0, dur: 0.09 },
    { freq: 659, start: 0.09, dur: 0.09 },
    { freq: 784, start: 0.18, dur: 0.09 },
    { freq: 1047, start: 0.27, dur: 0.12 },
    { freq: 784, start: 0.42, dur: 0.09 },
    { freq: 1047, start: 0.51, dur: 0.09 },
    { freq: 1319, start: 0.6, dur: 0.09 },
    { freq: 1568, start: 0.69, dur: 0.4, wave: 'triangle' },
    { freq: 1047, start: 0.69, dur: 0.4, vol: 0.06 },
  ],
};

export function playSfx(type: SfxType = 'info') {
  if (!isSfxEnabled()) return;
  const ac = getCtx();
  if (!ac) return;

  if (ac.state === 'suspended') {
    ac.resume().catch(() => {});
    if (ac.state === 'suspended') return;
  }

  const t0 = ac.currentTime + 0.01;
  for (const n of SEQUENCES[type]) {
    const osc = ac.createOscillator();
    const gain = ac.createGain();
    const vol = n.vol ?? 0.18;
    osc.type = n.wave ?? 'square';
    osc.frequency.setValueAtTime(n.freq, t0 + n.start);
    gain.gain.setValueAtTime(0.0001, t0 + n.start);
    gain.gain.exponentialRampToValueAtTime(vol, t0 + n.start + 0.01);
    gain.gain.exponentialRampToValueAtTime(0.0001, t0 + n.start + n.dur);
    osc.connect(gain).connect(ac.destination);
    osc.start(t0 + n.start);
    osc.stop(t0 + n.start + n.dur + 0.02);
  }
}
