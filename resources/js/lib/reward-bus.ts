import { gameToast, gameXpToast, type GameToastType } from '@/components/quest/game-toast';

/* ---------- tipe data dari backend (_rewards) ---------- */
export interface LevelInfo {
  level: number | null;
  title: string | null;
  /** 0-100, posisi bar di dalam level ini */
  progress: number;
  xp_into_level: number;
  /** null = level maksimum */
  xp_needed: number | null;
}

export interface XpReward {
  gained: number;
  sources: string[];
  before: LevelInfo;
  after: LevelInfo;
  leveled_up: boolean;
}

export interface RewardsPayload {
  xp?: XpReward;
  badges?: { name: string }[];
  achievements?: { title: string }[];
  main_quests?: { title: string }[];
}

/* ---------- antrian modal (dirender oleh RewardHost) ---------- */
export type ResultVariant = 'quiz' | 'daily' | 'practice' | 'challenge';

export type ModalItem =
  | {
      kind: 'result';
      variant: ResultVariant;
      passed: boolean;
      title: string;
      subtitle?: string;
      stats?: { label: string; value: string }[];
    }
  | { kind: 'mainQuest'; title: string }
  | { kind: 'levelUp'; from: number | null; to: number; title: string | null };

type Listener = (item: ModalItem) => void;
const listeners = new Set<Listener>();

export function subscribeModal(fn: Listener) {
  listeners.add(fn);
  return () => {
    listeners.delete(fn);
  };
}

function pushModal(item: ModalItem) {
  listeners.forEach((fn) => fn(item));
}

/* ---------- sinkronisasi lonceng ---------- */
export const NOTIFICATIONS_SYNC_EVENT = 'sonaria:notifications-sync';

/** Minta NotificationBell menandai notifikasi terbaru sebagai "sudah dilihat"
 *  (tanpa toast), supaya kejadian yang sudah dipopup instan tidak muncul dua kali. */
export function syncNotifications() {
  if (typeof window !== 'undefined') window.dispatchEvent(new Event(NOTIFICATIONS_SYNC_EVENT));
}

/* ---------- API publik ---------- */

/** Modal hasil (quiz / daily mission). Panggil dari halaman setelah apiFetch sukses. */
export function showResult(opts: Omit<Extract<ModalItem, { kind: 'result' }>, 'kind'>) {
  pushModal({ kind: 'result', ...opts });
  syncNotifications();
}

export function showLevelUp(to: number, title: string | null = null, from: number | null = null) {
  pushModal({ kind: 'levelUp', from, to, title });
}

/** Dipanggil otomatis oleh apiFetch. */
export function handleRewards(r: RewardsPayload) {
  if (r.xp) gameXpToast(r.xp);

  (r.achievements ?? []).forEach((a, i) =>
    window.setTimeout(
      () => gameToast({ type: 'achievement', title: 'Achievement terbuka!', message: a.title, position: 'top-right' }),
      700 + i * 800,
    ),
  );

  (r.badges ?? []).forEach((b, i) =>
    window.setTimeout(
      () => gameToast({ type: 'achievement', title: 'Badge baru!', message: b.name, position: 'top-right' }),
      900 + (r.achievements?.length ?? 0) * 800 + i * 800,
    ),
  );

  (r.main_quests ?? []).forEach((q) => pushModal({ kind: 'mainQuest', title: q.title }));

  if (r.xp?.leveled_up && r.xp.after.level) {
    pushModal({ kind: 'levelUp', from: r.xp.before.level, to: r.xp.after.level, title: r.xp.after.title });
  }

  syncNotifications();
}

/* ---------- notifikasi dari lonceng ---------- */
interface BellNotification {
  title: string;
  message: string;
  type: string;
}

function toastTypeFor(title: string): GameToastType {
  if (/(badge|achievement|naik level)/i.test(title)) return 'achievement';
  if (/(ditolak|belum lulus|gagal)/i.test(title)) return 'error';
  if (/(lulus|disetujui|selesai|diterima)/i.test(title)) return 'success';
  return 'info';
}

/** Dipanggil NotificationBell untuk notifikasi baru yang belum pernah dipopup. */
export function announceNotification(n: BellNotification) {
  // Naik level yang terjadi saat user tidak sedang bertindak (mis. practice di-review)
  if (n.title === 'Naik level!') {
    const m = n.message.match(/Level\s+(\d+)\s*[—–-]\s*(.+?)\.?$/);
    if (m) {
      pushModal({ kind: 'levelUp', from: null, to: Number(m[1]), title: m[2] });
      return;
    }
  }

  // Practice / Challenge disetujui = "selesai" -> modal hasil
  if ((n.type === 'Practice' || n.type === 'Challenge') && /disetujui/i.test(n.title)) {
    const isPractice = n.type === 'Practice';
    pushModal({
      kind: 'result',
      variant: isPractice ? 'practice' : 'challenge',
      passed: true,
      title: isPractice ? 'Practice selesai!' : 'Challenge selesai!',
      subtitle: n.message,
    });
    return;
  }

    // Notifikasi event: judulnya memuat nama event buatan Ketua, jadi jangan
  // ditebak lewat regex. Selalu toast info.
  if (n.type === 'Event') {
    gameToast({ type: 'info', title: n.title, message: n.message, position: 'top-right' });
    return;
  }

  gameToast({ type: toastTypeFor(n.title), title: n.title, message: n.message, position: 'top-right' });
}
