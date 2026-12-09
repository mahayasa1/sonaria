import React, { useState } from 'react';
import { Link } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import EmptyState from '@/components/EmptyState';
import { apiFetch, ApiError } from '@/lib/api';
import { EventItem, formatEventSchedule, isEventFinished } from '@/components/event/event-ui';
import { CalendarDays, Plus, Pencil, Trash2, Loader2, ArrowLeft, MapPin, Users, ListChecks } from 'lucide-react';

type ManagedEvent = Omit<EventItem, 'joined_by_me'>;

function EventRow({ event, onDeleted }: { event: ManagedEvent; onDeleted: (id: number) => void }) {
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const finished = isEventFinished(event);

  const remove = async () => {
    const warn = event.participants_count > 0
      ? ` ${event.participants_count} peserta yang sudah mendaftar akan diberi tahu.`
      : '';
    if (!confirm(`Hapus event "${event.title}"?${warn}`)) return;
    setLoading(true);
    setError(null);
    try {
      await apiFetch(`/api/events/${event.events_id}`, { method: 'DELETE' });
      onDeleted(event.events_id);
    } catch (e) {
      setError(e instanceof ApiError ? e.message : 'Gagal menghapus event.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="rounded-xl border border-[#312E81] bg-[#0A1128] p-5">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div className="min-w-0 flex-1">
          <span
            className={`rounded-full border px-2.5 py-0.5 font-manrope text-[10px] ${
              finished
                ? 'border-[#8D89B0]/40 bg-white/5 text-[#8D89B0]'
                : 'border-[#4C8C86]/40 bg-[#4C8C86]/12 text-[#4C8C86]'
            }`}
          >
            {finished ? 'Selesai' : 'Akan datang'}
          </span>
          <Link
            href={`/events/${event.events_id}`}
            className="mt-1.5 block font-fraunces text-lg text-[#EDE9FE] hover:text-[#8B5CF6]"
          >
            {event.title}
          </Link>
          <div className="mt-2 flex flex-wrap gap-x-5 gap-y-1.5 font-manrope text-xs text-[#8D89B0]">
            <span className="flex items-center gap-1.5">
              <CalendarDays size={13} /> {formatEventSchedule(event)}
            </span>
            {event.location && (
              <span className="flex items-center gap-1.5">
                <MapPin size={13} /> {event.location}
              </span>
            )}
            <span className="flex items-center gap-1.5">
              <Users size={13} /> {event.participants_count}
              {event.max_participants != null ? ` / ${event.max_participants}` : ''} peserta
            </span>
          </div>
          {error && <p className="mt-2 font-manrope text-xs text-[#F87171]">{error}</p>}
        </div>

        <div className="flex shrink-0 items-center gap-2">
          <Link
            href={`/manage/events/${event.events_id}/tasks`}
            className="flex items-center gap-1.5 rounded-full border border-[#8B5CF6]/40 px-3.5 py-1.5 font-manrope text-xs text-[#8B5CF6]"
          >
            <ListChecks size={12} /> Isi{event.tasks_count ? ` (${event.tasks_count})` : ''}
          </Link>
          {!finished && (
            <Link
              href={`/manage/events/${event.events_id}/edit`}
              className="flex items-center gap-1.5 rounded-full border border-[#8B5CF6]/40 px-3.5 py-1.5 font-manrope text-xs text-[#8B5CF6]"
            >
              <Pencil size={12} /> Edit
            </Link>
          )}
          <button
            onClick={remove}
            disabled={loading}
            className="flex items-center gap-1.5 rounded-full border border-[#F87171]/40 px-3.5 py-1.5 font-manrope text-xs text-[#F87171] disabled:opacity-50"
          >
            {loading ? <Loader2 size={12} className="animate-spin" /> : <Trash2 size={12} />}
            Hapus
          </button>
        </div>
      </div>
    </div>
  );
}

export default function Events({
  community,
  events,
  communityRole,
}: {
  community: { communities_id: number; community_name: string };
  events: ManagedEvent[];
  communityRole?: string | null;
}) {
  const [list, setList] = useState(events);

  return (
    <AppLayout title="Kelola Event" role="Member" communityRole={communityRole} communityName={community.community_name}>
      <Link href="/events" className="flex items-center gap-1.5 font-manrope text-xs text-[#8D89B0] hover:text-[#EDE9FE]">
        <ArrowLeft size={14} /> Lihat sebagai member
      </Link>

      <header className="mt-3 flex flex-wrap items-center justify-between gap-3">
        <div>
          <p className="font-manrope text-xs uppercase tracking-[0.14em] text-[#8D89B0]">{community.community_name}</p>
          <h1 className="flex items-center gap-2 font-fraunces text-3xl text-[#EDE9FE]">
            <CalendarDays size={24} className="text-[#8B5CF6]" /> Kelola Event
          </h1>
        </div>
        <Link
          href="/manage/events/create"
          className="flex items-center gap-1.5 rounded-full bg-[#8B5CF6] px-5 py-2.5 font-manrope text-sm text-[#020617]"
        >
          <Plus size={15} /> Event Baru
        </Link>
      </header>

      <div className="mt-6 space-y-3">
        {list.length === 0 ? (
          <EmptyState
            icon={CalendarDays}
            title="Belum ada event"
            description="Buat event pertama dan semua member komunitas bisa langsung mendaftar."
          />
        ) : (
          list.map((event) => (
            <EventRow
              key={event.events_id}
              event={event}
              onDeleted={(id) => setList((prev) => prev.filter((e) => e.events_id !== id))}
            />
          ))
        )}
      </div>
    </AppLayout>
  );
}
