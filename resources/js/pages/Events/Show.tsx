import React, { useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import {
  EventItem,
  EventJoinButton,
  EventTaskView,
  EventWindow,
  LeaderboardRow,
  ParticipantQuota,
  formatEventSchedule,
} from '@/components/event/event-ui';
import { EventLeaderboard, EventMissions } from '@/components/event/event-missions';
import { ArrowLeft, CalendarDays, MapPin, Users, Pencil, ListChecks } from 'lucide-react';

interface EventDetail extends EventItem {
  community: { community_name: string };
  creator?: { name: string } | null;
  attendees: { users_id: number; name: string }[];
}

/** Data misi dimuat ulang dari server setiap kali status ikut/misi berubah. */
const RELOAD_KEYS = ['tasks', 'myXp', 'leaderboard'];

export default function Show({
  event,
  canManage,
  communityRole,
  eventWindow,
  tasks,
  myXp,
  leaderboard,
}: {
  event: EventDetail;
  canManage: boolean;
  communityRole?: string | null;
  eventWindow: EventWindow;
  totalDays: number;
  tasks: EventTaskView[];
  myXp: number;
  leaderboard: LeaderboardRow[];
}) {
  const [current, setCurrent] = useState(event);
  const { auth } = usePage<{ auth: { user: { users_id: number } } }>().props;

  return (
    <AppLayout title={current.title} role="Member" communityRole={communityRole} communityName={event.community.community_name}>
      <Link href="/events" className="flex items-center gap-1.5 font-manrope text-xs text-[#8D89B0] hover:text-[#EDE9FE]">
        <ArrowLeft size={14} /> Semua Event
      </Link>

      <section className="mt-4 overflow-hidden rounded-xl border border-[#312E81] bg-[#0A1128]">
        <div className="h-24 bg-gradient-to-br from-[#8B5CF6]/30 via-[#0A1128] to-[#0A1128]" />
        <div className="p-6">
          <div className="flex flex-wrap items-start justify-between gap-4">
            <h1 className="font-fraunces text-3xl text-[#EDE9FE]">{current.title}</h1>
            <div className="flex items-center gap-2">
              {canManage && (
                <>
                  <Link
                    href={`/manage/events/${current.events_id}/tasks`}
                    className="flex items-center gap-1.5 rounded-full border border-[#8B5CF6]/40 px-3.5 py-2 font-manrope text-xs text-[#8B5CF6]"
                  >
                    <ListChecks size={12} /> Isi Event
                  </Link>
                  <Link
                    href={`/manage/events/${current.events_id}/edit`}
                    className="flex items-center gap-1.5 rounded-full border border-[#8B5CF6]/40 px-3.5 py-2 font-manrope text-xs text-[#8B5CF6]"
                  >
                    <Pencil size={12} /> Edit
                  </Link>
                </>
              )}
              <EventJoinButton
                event={current}
                onChange={(updated) => {
                  setCurrent((prev) => ({ ...prev, ...updated }));
                  router.reload({ only: RELOAD_KEYS });
                }}
              />
            </div>
          </div>

          <div className="mt-4 flex flex-wrap gap-x-5 gap-y-1.5 font-manrope text-xs text-[#8D89B0]">
            <span className="flex items-center gap-1.5">
              <CalendarDays size={13} /> {formatEventSchedule(current)}
            </span>
            {current.location && (
              <span className="flex items-center gap-1.5">
                <MapPin size={13} /> {current.location}
              </span>
            )}
            <span className="flex items-center gap-1.5">
              <Users size={13} /> <ParticipantQuota event={current} />
            </span>
          </div>

          {current.description && (
            <p className="mt-5 whitespace-pre-line font-manrope text-sm text-[#DDD6FE]">{current.description}</p>
          )}
          {event.creator && (
            <p className="mt-5 font-manrope text-xs text-[#8D89B0]">Dibuat oleh {event.creator.name}</p>
          )}
        </div>
      </section>

      <EventMissions
        tasks={tasks}
        eventWindow={eventWindow}
        joined={current.joined_by_me}
        startAt={current.start_at}
        endAt={current.end_at}
        myXp={myXp}
        onChanged={() => router.reload({ only: RELOAD_KEYS })}
      />

      {tasks.length > 0 && <EventLeaderboard rows={leaderboard} currentUserId={auth.user.users_id} />}

      <section className="mt-6 rounded-xl border border-[#312E81] bg-[#0A1128] p-6">
        <h2 className="font-manrope text-xs uppercase tracking-[0.14em] text-[#8D89B0]">
          Peserta ({current.participants_count})
        </h2>
        {current.participants_count === 0 ? (
          <p className="mt-3 font-manrope text-sm text-[#8D89B0]">Belum ada yang mendaftar.</p>
        ) : (
          <p className="mt-3 font-manrope text-sm text-[#DDD6FE]">
            {current.attendees.map((a) => a.name).join(', ')}
          </p>
        )}
      </section>
    </AppLayout>
  );
}
