import React, { useState } from 'react';
import { Link } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import EmptyState from '@/components/EmptyState';
import {
  EventItem,
  EventJoinButton,
  ParticipantQuota,
  formatEventSchedule,
} from '@/components/event/event-ui';
import { CalendarDays, MapPin, Users, Settings2, ListChecks } from 'lucide-react';

function EventCard({ event, onChange }: { event: EventItem; onChange: (e: EventItem) => void }) {
  return (
    <div className="rounded-xl border border-[#312E81] bg-[#0A1128] p-5">
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div className="min-w-0 flex-1">
          <Link
            href={`/events/${event.events_id}`}
            className="font-fraunces text-xl text-[#EDE9FE] hover:text-[#8B5CF6]"
          >
            {event.title}
          </Link>
          {event.description && (
            <p className="mt-1 line-clamp-2 font-manrope text-sm text-[#DDD6FE]">{event.description}</p>
          )}
          <div className="mt-3 flex flex-wrap gap-x-5 gap-y-1.5 font-manrope text-xs text-[#8D89B0]">
            <span className="flex items-center gap-1.5">
              <CalendarDays size={13} /> {formatEventSchedule(event)}
            </span>
            {event.location && (
              <span className="flex items-center gap-1.5">
                <MapPin size={13} /> {event.location}
              </span>
            )}
            <span className="flex items-center gap-1.5">
              <Users size={13} /> <ParticipantQuota event={event} />
            </span>
            {(event.tasks_count ?? 0) > 0 && (
              <span className="flex items-center gap-1.5 text-[#8B5CF6]">
                <ListChecks size={13} /> {event.tasks_count} misi
              </span>
            )}
          </div>
        </div>
        <EventJoinButton event={event} onChange={onChange} />
      </div>
    </div>
  );
}

export default function Index({
  community,
  upcomingEvents,
  pastEvents,
  canManage,
  communityRole,
}: {
  community: { community_name: string };
  upcomingEvents: EventItem[];
  pastEvents: EventItem[];
  canManage: boolean;
  communityRole?: string | null;
}) {
  const [upcoming, setUpcoming] = useState(upcomingEvents);
  const [past, setPast] = useState(pastEvents);

  const replace = (updated: EventItem) => {
    const swap = (list: EventItem[]) => list.map((e) => (e.events_id === updated.events_id ? { ...e, ...updated } : e));
    setUpcoming(swap);
    setPast(swap);
  };

  return (
    <AppLayout title="Event" role="Member" communityRole={communityRole} communityName={community.community_name}>
      <header className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <p className="font-manrope text-xs uppercase tracking-[0.14em] text-[#8D89B0]">
            {community.community_name}
          </p>
          <h1 className="flex items-center gap-2 font-fraunces text-3xl text-[#EDE9FE]">
            <CalendarDays size={24} className="text-[#8B5CF6]" /> Event
          </h1>
        </div>
        {canManage && (
          <Link
            href="/manage/events"
            className="flex items-center gap-1.5 rounded-full border border-[#8B5CF6]/40 px-4 py-2.5 font-manrope text-sm text-[#8B5CF6]"
          >
            <Settings2 size={15} /> Kelola Event
          </Link>
        )}
      </header>

      <section className="mt-8">
        <h2 className="font-manrope text-xs uppercase tracking-[0.14em] text-[#8D89B0]">Akan Datang</h2>
        {upcoming.length === 0 ? (
          <div className="mt-3">
            <EmptyState
              icon={CalendarDays}
              title="Belum ada event"
              description="Pengelola komunitas belum menjadwalkan event. Cek lagi nanti."
            />
          </div>
        ) : (
          <div className="mt-3 space-y-3">
            {upcoming.map((event) => (
              <EventCard key={event.events_id} event={event} onChange={replace} />
            ))}
          </div>
        )}
      </section>

      {past.length > 0 && (
        <section className="mt-10">
          <h2 className="font-manrope text-xs uppercase tracking-[0.14em] text-[#8D89B0]">Sudah Selesai</h2>
          <div className="mt-3 space-y-3 opacity-80">
            {past.map((event) => (
              <EventCard key={event.events_id} event={event} onChange={replace} />
            ))}
          </div>
        </section>
      )}
    </AppLayout>
  );
}
