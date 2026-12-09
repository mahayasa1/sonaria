import React, { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { apiFetch, ApiError } from '@/lib/api';
import { TaskForm } from '@/components/event/task-form';
import {
  EventItem,
  TASK_TYPE_LABEL,
  TaskType,
  formatDateTime,
  formatEventSchedule,
  isEventFinished,
} from '@/components/event/event-ui';
import { ArrowLeft, ListChecks, Trash2, Loader2 } from 'lucide-react';

interface ManagerTask {
  event_tasks_id: number;
  type: TaskType;
  title: string;
  description?: string | null;
  xp_reward: number;
  entries_count: number;
  questions: { id: number; question: string; options: string[]; correct_option: number }[];
  submissions: { name?: string | null; submission: string; created_at: string }[];
}

function TaskRow({ task, onChanged }: { task: ManagerTask; onChanged: () => void }) {
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const remove = async () => {
    if (!confirm(`Hapus misi "${task.title}"?`)) return;
    setLoading(true);
    setError(null);
    try {
      await apiFetch(`/api/event-tasks/${task.event_tasks_id}`, { method: 'DELETE' });
      onChanged();
    } catch (e) {
      setError(e instanceof ApiError ? (e.errors?.task?.[0] ?? e.message) : 'Gagal menghapus misi.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="rounded-xl border border-[#312E81] bg-[#0A1128] p-5">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div className="min-w-0">
          <p className="font-manrope text-[10px] uppercase tracking-[0.14em] text-[#8D89B0]">
            {TASK_TYPE_LABEL[task.type]} · {task.xp_reward} XP{task.type === 'DailyClick' ? '/hari' : ''} ·{' '}
            {task.entries_count} pengerjaan
          </p>
          <h3 className="font-fraunces text-lg text-[#EDE9FE]">{task.title}</h3>
          {task.description && <p className="font-manrope text-sm text-[#DDD6FE]">{task.description}</p>}
        </div>
        <button
          onClick={remove}
          disabled={loading || task.entries_count > 0}
          title={task.entries_count > 0 ? 'Sudah dikerjakan peserta' : 'Hapus misi'}
          className="flex items-center gap-1.5 rounded-full border border-[#F87171]/40 px-3.5 py-1.5 font-manrope text-xs text-[#F87171] disabled:opacity-40"
        >
          {loading ? <Loader2 size={12} className="animate-spin" /> : <Trash2 size={12} />} Hapus
        </button>
      </div>
      {error && <p className="mt-2 font-manrope text-xs text-[#F87171]">{error}</p>}

      {task.type === 'Quiz' && (
        <ol className="mt-3 space-y-2">
          {task.questions.map((q, i) => (
            <li key={q.id} className="font-manrope text-xs text-[#DDD6FE]">
              {i + 1}. {q.question}
              <span className="ml-2 text-[#4C8C86]">✓ {q.options[q.correct_option]}</span>
            </li>
          ))}
        </ol>
      )}

      {task.type === 'Challenge' && task.submissions.length > 0 && (
        <details className="mt-3">
          <summary className="cursor-pointer font-manrope text-xs text-[#8B5CF6]">
            Lihat jawaban masuk ({task.submissions.length})
          </summary>
          <ul className="mt-2 space-y-2">
            {task.submissions.map((s, i) => (
              <li key={i} className="rounded-lg border border-white/10 bg-white/[0.03] p-3">
                <p className="font-manrope text-[10px] text-[#8D89B0]">
                  {s.name ?? '-'} · {formatDateTime(s.created_at)}
                </p>
                <p className="mt-1 whitespace-pre-line font-manrope text-sm text-[#DDD6FE]">{s.submission}</p>
              </li>
            ))}
          </ul>
        </details>
      )}
    </div>
  );
}

export default function EventTasks({
  community,
  event,
  tasks,
  maxTasks,
  communityRole,
}: {
  community: { community_name: string };
  event: EventItem;
  tasks: ManagerTask[];
  maxTasks: number;
  communityRole?: string | null;
}) {
  const refresh = () => router.reload({ only: ['tasks'] });
  const finished = isEventFinished(event);

  return (
    <AppLayout title="Isi Event" role="Member" communityRole={communityRole} communityName={community.community_name}>
      <Link href="/manage/events" className="flex items-center gap-1.5 font-manrope text-xs text-[#8D89B0] hover:text-[#EDE9FE]">
        <ArrowLeft size={14} /> Kelola Event
      </Link>

      <header className="mt-3">
        <h1 className="flex items-center gap-2 font-fraunces text-3xl text-[#EDE9FE]">
          <ListChecks size={24} className="text-[#8B5CF6]" /> Isi Event
        </h1>
        <p className="mt-1 font-manrope text-sm text-[#DDD6FE]">{event.title}</p>
        <p className="font-manrope text-xs text-[#8D89B0]">
          {formatEventSchedule(event)} · {event.participants_count} peserta
        </p>
      </header>

      <div className="mt-6 space-y-3">
        {tasks.length === 0 ? (
          <p className="rounded-xl border border-[#312E81] bg-[#0A1128] p-5 font-manrope text-sm text-[#8D89B0]">
            Belum ada misi. Tambahkan kuis, challenge, atau klik harian agar peserta punya yang dikerjakan selama event.
          </p>
        ) : (
          tasks.map((task) => <TaskRow key={task.event_tasks_id} task={task} onChanged={refresh} />)
        )}
      </div>

      <div className="mt-6 max-w-2xl">
        {finished ? (
          <p className="font-manrope text-sm text-[#8D89B0]">Event sudah selesai, misi tidak bisa ditambah lagi.</p>
        ) : tasks.length >= maxTasks ? (
          <p className="font-manrope text-sm text-[#8D89B0]">Batas {maxTasks} misi per event sudah tercapai.</p>
        ) : (
          <TaskForm eventId={event.events_id} onCreated={refresh} />
        )}
      </div>
    </AppLayout>
  );
}
