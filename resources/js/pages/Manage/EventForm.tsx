import React, { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { apiFetch, ApiError } from '@/lib/api';
import {
  EventItem,
  fromDateTimeLocalValue,
  toDateTimeLocalValue,
} from '@/components/event/event-ui';
import { ArrowLeft, CalendarDays, Loader2 } from 'lucide-react';

const INPUT =
  'mt-1 w-full rounded-lg border border-[#312E81] bg-[#0A1128] px-3 py-2 font-manrope text-sm text-[#EDE9FE] focus:border-[#8B5CF6]/50 focus:outline-none';

type ExistingEvent = Omit<EventItem, 'joined_by_me'>;

/** Dipakai untuk membuat (event = null) maupun mengedit event. */
export default function EventForm({
  community,
  event,
  communityRole,
}: {
  community: { communities_id: number; community_name: string };
  event: ExistingEvent | null;
  communityRole?: string | null;
}) {
  const editing = event !== null;
  const [title, setTitle] = useState(event?.title ?? '');
  const [description, setDescription] = useState(event?.description ?? '');
  const [location, setLocation] = useState(event?.location ?? '');
  const [startAt, setStartAt] = useState(toDateTimeLocalValue(event?.start_at));
  const [endAt, setEndAt] = useState(toDateTimeLocalValue(event?.end_at));
  const [maxParticipants, setMaxParticipants] = useState(event?.max_participants?.toString() ?? '');
  const [loading, setLoading] = useState(false);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [error, setError] = useState<string | null>(null);

  const submit = async () => {
    setLoading(true);
    setError(null);
    setErrors({});
    try {
      const saved = await apiFetch<{ events_id: number }>(
        editing ? `/api/events/${event!.events_id}` : `/api/communities/${community.communities_id}/events`,
        {
          method: editing ? 'PUT' : 'POST',
          body: JSON.stringify({
            title,
            description: description || null,
            location: location || null,
            start_at: fromDateTimeLocalValue(startAt),
            end_at: fromDateTimeLocalValue(endAt),
            max_participants: maxParticipants ? Number(maxParticipants) : null,
          }),
        },
      );
      // Event baru langsung diarahkan ke halaman pengisian misi.
      router.visit(editing ? '/manage/events' : `/manage/events/${saved.events_id}/tasks`);
    } catch (e) {
      if (e instanceof ApiError) {
        setErrors(e.errors ?? {});
        setError(e.errors?.event?.[0] ?? (e.errors ? null : e.message));
      } else {
        setError('Gagal menyimpan event.');
      }
    } finally {
      setLoading(false);
    }
  };

  const fieldError = (name: string) =>
    errors[name]?.[0] && <p className="mt-1 font-manrope text-xs text-[#F87171]">{errors[name][0]}</p>;

  return (
    <AppLayout
      title={editing ? 'Edit Event' : 'Buat Event'}
      role="Member"
      communityRole={communityRole}
      communityName={community.community_name}
    >
      <Link href="/manage/events" className="flex items-center gap-1.5 font-manrope text-xs text-[#8D89B0] hover:text-[#EDE9FE]">
        <ArrowLeft size={14} /> Kembali
      </Link>

      <header className="mt-3">
        <h1 className="flex items-center gap-2 font-fraunces text-3xl text-[#EDE9FE]">
          <CalendarDays size={24} className="text-[#8B5CF6]" /> {editing ? 'Edit Event' : 'Event Baru'}
        </h1>
        {!editing && (
          <p className="mt-1 font-manrope text-sm text-[#8D89B0]">
            Semua member komunitas akan mendapat notifikasi saat event dibuat. Event berlangsung maksimal 7 hari;
            setelah dibuat kamu bisa mengisinya dengan kuis, challenge, dan klik harian.
          </p>
        )}
      </header>

      <div className="mt-6 max-w-lg space-y-4">
        <div>
          <label className="font-manrope text-xs text-[#8D89B0]">Judul</label>
          <input value={title} onChange={(e) => setTitle(e.target.value)} maxLength={200} className={INPUT} />
          {fieldError('title')}
        </div>
        <div>
          <label className="font-manrope text-xs text-[#8D89B0]">Deskripsi</label>
          <textarea value={description} onChange={(e) => setDescription(e.target.value)} rows={4} className={INPUT} />
          {fieldError('description')}
        </div>
        <div>
          <label className="font-manrope text-xs text-[#8D89B0]">Lokasi (opsional)</label>
          <input
            value={location}
            onChange={(e) => setLocation(e.target.value)}
            placeholder="Mis. Studio Utama / link Zoom"
            className={INPUT}
          />
          {fieldError('location')}
        </div>
        <div className="grid grid-cols-2 gap-3">
          <div>
            <label className="font-manrope text-xs text-[#8D89B0]">Mulai</label>
            <input type="datetime-local" value={startAt} onChange={(e) => setStartAt(e.target.value)} className={INPUT} />
            {fieldError('start_at')}
          </div>
          <div>
            <label className="font-manrope text-xs text-[#8D89B0]">Selesai (maks. 7 hari)</label>
            <input type="datetime-local" value={endAt} onChange={(e) => setEndAt(e.target.value)} className={INPUT} />
            {fieldError('end_at')}
          </div>
        </div>
        <div>
          <label className="font-manrope text-xs text-[#8D89B0]">Kuota peserta (kosongkan jika tidak dibatasi)</label>
          <input
            type="number"
            min={1}
            value={maxParticipants}
            onChange={(e) => setMaxParticipants(e.target.value)}
            className={INPUT}
          />
          {fieldError('max_participants')}
        </div>

        <button
          onClick={submit}
          disabled={loading || !title || !startAt || !endAt}
          className="flex items-center gap-2 rounded-full bg-[#8B5CF6] px-6 py-2.5 font-manrope text-sm text-[#020617] disabled:opacity-40"
        >
          {loading && <Loader2 size={14} className="animate-spin" />}
          {editing ? 'Simpan Perubahan' : 'Buat Event'}
        </button>
        {error && <p className="font-manrope text-xs text-[#F87171]">{error}</p>}
      </div>
    </AppLayout>
  );
}
