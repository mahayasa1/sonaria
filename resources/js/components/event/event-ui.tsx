import React, { useState } from 'react';
import { Loader2 } from 'lucide-react';
import { apiFetch, ApiError } from '@/lib/api';

export interface EventItem {
  events_id: number;
  title: string;
  description?: string | null;
  location?: string | null;
  start_at: string;
  end_at?: string | null;
  max_participants?: number | null;
  participants_count: number;
  tasks_count?: number;
  joined_by_me: boolean;
}

const dateFormat = new Intl.DateTimeFormat('id-ID', {
  weekday: 'long',
  day: 'numeric',
  month: 'long',
  year: 'numeric',
});
const timeFormat = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' });

/** Event dianggap selesai setelah end_at (atau start_at kalau end_at kosong). */
export function isEventFinished(event: Pick<EventItem, 'start_at' | 'end_at'>): boolean {
  return new Date(event.end_at ?? event.start_at).getTime() < Date.now();
}

export function isEventFull(event: Pick<EventItem, 'max_participants' | 'participants_count'>): boolean {
  return event.max_participants != null && event.participants_count >= event.max_participants;
}

/** "Sabtu, 14 November 2026 · 19.00 – 21.00" dalam zona waktu browser. */
export function formatEventSchedule(event: Pick<EventItem, 'start_at' | 'end_at'>): string {
  const start = new Date(event.start_at);
  const range = event.end_at
    ? `${timeFormat.format(start)} – ${timeFormat.format(new Date(event.end_at))}`
    : timeFormat.format(start);
  return `${dateFormat.format(start)} · ${range}`;
}

/** ISO dari server -> nilai <input type="datetime-local"> (zona waktu browser). */
export function toDateTimeLocalValue(iso?: string | null): string {
  if (!iso) return '';
  const d = new Date(iso);
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

/** Nilai <input type="datetime-local"> -> ISO (UTC) supaya jadwal tidak bergeser antar zona waktu. */
export function fromDateTimeLocalValue(value: string): string | null {
  return value ? new Date(value).toISOString() : null;
}

export function ParticipantQuota({ event }: { event: Pick<EventItem, 'max_participants' | 'participants_count'> }) {
  return (
    <span>
      {event.participants_count}
      {event.max_participants != null ? ` / ${event.max_participants}` : ''} peserta
    </span>
  );
}

/**
 * Tombol ikut / batal ikut. Memanggil /api/events/{id}/join|leave dan
 * mengembalikan event terbaru lewat onChange supaya halaman bisa
 * memperbarui jumlah peserta tanpa reload.
 */
export function EventJoinButton({
  event,
  onChange,
}: {
  event: EventItem;
  onChange: (updated: EventItem) => void;
}) {
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const finished = isEventFinished(event);
  const full = isEventFull(event);

  const toggle = async () => {
    setLoading(true);
    setError(null);
    try {
      const updated = await apiFetch<EventItem>(
        `/api/events/${event.events_id}/${event.joined_by_me ? 'leave' : 'join'}`,
        { method: 'POST' },
      );
      onChange(updated);
    } catch (e) {
      setError(
        e instanceof ApiError
          ? (e.errors?.event?.[0] ?? e.message)
          : 'Gagal memproses permintaan.',
      );
    } finally {
      setLoading(false);
    }
  };

  if (finished) {
    return (
      <span className="rounded-full border border-[#8D89B0]/40 bg-white/5 px-4 py-2 font-manrope text-xs text-[#8D89B0]">
        {event.joined_by_me ? 'Kamu ikut' : 'Selesai'}
      </span>
    );
  }

  const blocked = !event.joined_by_me && full;

  return (
    <div className="flex flex-col items-end gap-1">
      <button
        onClick={toggle}
        disabled={loading || blocked}
        className={`flex items-center gap-2 rounded-full px-5 py-2 font-manrope text-sm disabled:opacity-40 ${
          event.joined_by_me
            ? 'border border-[#F87171]/40 text-[#F87171]'
            : 'bg-[#8B5CF6] text-[#020617]'
        }`}
      >
        {loading && <Loader2 size={14} className="animate-spin" />}
        {event.joined_by_me ? 'Batal Ikut' : blocked ? 'Kuota Penuh' : 'Ikuti Event'}
      </button>
      {error && <p className="font-manrope text-xs text-[#F87171]">{error}</p>}
    </div>
  );
}

// ---------------------------------------------------------------- misi event

export type EventWindow = 'upcoming' | 'open' | 'closed';
export type TaskType = 'Quiz' | 'Challenge' | 'DailyClick';

export const TASK_TYPE_LABEL: Record<TaskType, string> = {
  Quiz: 'Kuis',
  Challenge: 'Challenge',
  DailyClick: 'Klik Harian',
};

export interface QuizReviewItem {
  question: string;
  options: string[];
  chosen: number | null;
  correct: number;
}

/** Misi seperti yang dilihat peserta (kunci jawaban baru ikut setelah kuis selesai). */
export interface EventTaskView {
  event_tasks_id: number;
  type: TaskType;
  title: string;
  description?: string | null;
  xp_reward: number;
  xp_earned: number;
  completed: boolean;
  // Kuis
  question_count?: number;
  questions?: { id: number; question: string; options: string[] }[];
  result?: { score: number; total: number; review: QuizReviewItem[] } | null;
  // Challenge
  submission?: string | null;
  // Klik Harian
  days_claimed?: number;
  total_days?: number;
  claimed_today?: boolean;
  next_claim_at?: string | null;
}

export interface LeaderboardRow {
  rank: number;
  user_id: number;
  name: string;
  total_xp: number;
}

const dateTimeFormat = new Intl.DateTimeFormat('id-ID', {
  day: 'numeric',
  month: 'short',
  hour: '2-digit',
  minute: '2-digit',
});

export function formatDateTime(iso: string): string {
  return dateTimeFormat.format(new Date(iso));
}
