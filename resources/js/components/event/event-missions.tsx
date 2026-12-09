import React, { useState } from 'react';
import { Brain, Swords, MousePointerClick, Check, Lock, Loader2, Trophy } from 'lucide-react';
import { apiFetch, ApiError } from '@/lib/api';
import {
  EventTaskView,
  EventWindow,
  LeaderboardRow,
  TASK_TYPE_LABEL,
  formatDateTime,
} from '@/components/event/event-ui';

const ICON = { Quiz: Brain, Challenge: Swords, DailyClick: MousePointerClick } as const;

type Runner = (task: EventTaskView, body?: Record<string, unknown>) => Promise<boolean>;

/** Satu pintu untuk mengerjakan misi: memanggil API, menampilkan hasil/galat, lalu minta halaman dimuat ulang. */
function useTaskRunner(onDone: () => void) {
  const [busyId, setBusyId] = useState<number | null>(null);
  const [feedback, setFeedback] = useState<{ id: number; ok: boolean; text: string } | null>(null);

  const run: Runner = async (task, body = {}) => {
    setBusyId(task.event_tasks_id);
    setFeedback(null);
    try {
      const res = await apiFetch<{ message: string; xp_awarded: number }>(
        `/api/event-tasks/${task.event_tasks_id}/complete`,
        { method: 'POST', body: JSON.stringify(body) },
      );
      setFeedback({ id: task.event_tasks_id, ok: true, text: `${res.message} +${res.xp_awarded} XP` });
      onDone();
      return true;
    } catch (e) {
      const first = e instanceof ApiError ? Object.values(e.errors ?? {})[0]?.[0] : undefined;
      setFeedback({
        id: task.event_tasks_id,
        ok: false,
        text: first ?? (e instanceof ApiError ? e.message : 'Gagal memproses misi.'),
      });
      return false;
    } finally {
      setBusyId(null);
    }
  };

  return { run, busyId, feedback };
}

function TaskShell({
  task,
  children,
  feedback,
}: {
  task: EventTaskView;
  children: React.ReactNode;
  feedback: { ok: boolean; text: string } | null;
}) {
  const Icon = ICON[task.type];
  return (
    <div className="rounded-xl border border-[#312E81] bg-[#0A1128] p-5">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div className="flex min-w-0 items-start gap-3">
          <span className="mt-0.5 rounded-lg bg-[#8B5CF6]/15 p-2 text-[#8B5CF6]">
            <Icon size={16} />
          </span>
          <div className="min-w-0">
            <p className="font-manrope text-[10px] uppercase tracking-[0.14em] text-[#8D89B0]">
              {TASK_TYPE_LABEL[task.type]}
            </p>
            <h3 className="font-fraunces text-lg text-[#EDE9FE]">{task.title}</h3>
            {task.description && <p className="mt-0.5 font-manrope text-sm text-[#DDD6FE]">{task.description}</p>}
          </div>
        </div>
        <div className="flex items-center gap-2">
          {task.completed && (
            <span className="flex items-center gap-1 rounded-full border border-[#4C8C86]/40 bg-[#4C8C86]/12 px-2.5 py-0.5 font-manrope text-[10px] text-[#4C8C86]">
              <Check size={11} /> Selesai
            </span>
          )}
          <span className="rounded-full border border-[#FBBF24]/40 px-2.5 py-0.5 font-manrope text-[11px] text-[#FBBF24]">
            {task.type === 'DailyClick' ? `+${task.xp_reward} XP/hari` : `+${task.xp_reward} XP`}
          </span>
        </div>
      </div>
      <div className="mt-4">{children}</div>
      {feedback && (
        <p className={`mt-3 font-manrope text-xs ${feedback.ok ? 'text-[#4C8C86]' : 'text-[#F87171]'}`}>{feedback.text}</p>
      )}
    </div>
  );
}

function LockedNote({ reason }: { reason: string }) {
  return (
    <p className="flex items-center gap-1.5 font-manrope text-xs text-[#8D89B0]">
      <Lock size={12} /> {reason}
    </p>
  );
}

function DailyClickBody({ task, lockReason, run, busy }: { task: EventTaskView; lockReason: string | null; run: Runner; busy: boolean }) {
  const total = task.total_days ?? 1;
  const claimed = task.days_claimed ?? 0;

  return (
    <div>
      <div className="flex items-center gap-1.5">
        {Array.from({ length: total }, (_, i) => (
          <span
            key={i}
            className={`h-2.5 flex-1 rounded-full ${i < claimed ? 'bg-[#8B5CF6]' : 'bg-white/10'}`}
          />
        ))}
      </div>
      <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
        <span className="font-manrope text-xs text-[#8D89B0]">
          {claimed} / {total} hari · {task.xp_earned} XP terkumpul
        </span>
        {task.completed ? null : lockReason ? (
          <LockedNote reason={lockReason} />
        ) : task.claimed_today ? (
          <span className="font-manrope text-xs text-[#8D89B0]">
            Sudah diklaim{task.next_claim_at ? ` · berikutnya ${formatDateTime(task.next_claim_at)}` : ''}
          </span>
        ) : (
          <button
            onClick={() => run(task)}
            disabled={busy}
            className="flex items-center gap-2 rounded-full bg-[#8B5CF6] px-5 py-2 font-manrope text-sm text-[#020617] disabled:opacity-50"
          >
            {busy && <Loader2 size={14} className="animate-spin" />} Klaim Hari Ini
          </button>
        )}
      </div>
    </div>
  );
}

function ChallengeBody({ task, lockReason, run, busy }: { task: EventTaskView; lockReason: string | null; run: Runner; busy: boolean }) {
  const [text, setText] = useState('');

  if (task.completed) {
    return (
      <div className="rounded-lg border border-white/10 bg-white/[0.03] p-3">
        <p className="font-manrope text-[10px] uppercase tracking-[0.14em] text-[#8D89B0]">Jawabanmu</p>
        <p className="mt-1 whitespace-pre-line font-manrope text-sm text-[#DDD6FE]">{task.submission}</p>
      </div>
    );
  }
  if (lockReason) return <LockedNote reason={lockReason} />;

  return (
    <div>
      <textarea
        value={text}
        onChange={(e) => setText(e.target.value)}
        rows={3}
        maxLength={2000}
        placeholder="Tulis jawaban, ceritakan hasilmu, atau tempel link rekamanmu"
        className="w-full rounded-lg border border-[#312E81] bg-[#020617] px-3 py-2 font-manrope text-sm text-[#EDE9FE] focus:border-[#8B5CF6]/50 focus:outline-none"
      />
      <button
        onClick={() => run(task, { submission: text })}
        disabled={busy || text.trim().length < 3}
        className="mt-2 flex items-center gap-2 rounded-full bg-[#8B5CF6] px-5 py-2 font-manrope text-sm text-[#020617] disabled:opacity-40"
      >
        {busy && <Loader2 size={14} className="animate-spin" />} Kirim
      </button>
    </div>
  );
}

function QuizBody({ task, lockReason, run, busy }: { task: EventTaskView; lockReason: string | null; run: Runner; busy: boolean }) {
  const [started, setStarted] = useState(false);
  const [answers, setAnswers] = useState<Record<number, number>>({});
  const questions = task.questions ?? [];

  if (task.completed && task.result) {
    return (
      <div className="space-y-3">
        <p className="font-manrope text-sm text-[#EDE9FE]">
          Skor: <strong>{task.result.score}</strong> / {task.result.total} · {task.xp_earned} XP
        </p>
        {task.result.review.map((item, i) => (
          <div key={i} className="rounded-lg border border-white/10 bg-white/[0.03] p-3">
            <p className="font-manrope text-sm text-[#EDE9FE]">
              {i + 1}. {item.question}
            </p>
            <ul className="mt-2 space-y-1">
              {item.options.map((opt, oi) => {
                const isCorrect = oi === item.correct;
                const isWrongChoice = oi === item.chosen && !isCorrect;
                return (
                  <li
                    key={oi}
                    className={`font-manrope text-xs ${
                      isCorrect ? 'text-[#4C8C86]' : isWrongChoice ? 'text-[#F87171]' : 'text-[#8D89B0]'
                    }`}
                  >
                    {isCorrect ? '✓' : isWrongChoice ? '✗' : '·'} {opt}
                    {oi === item.chosen ? ' (jawabanmu)' : ''}
                  </li>
                );
              })}
            </ul>
          </div>
        ))}
      </div>
    );
  }
  if (lockReason) return <LockedNote reason={lockReason} />;

  if (!started) {
    return (
      <div className="flex flex-wrap items-center justify-between gap-3">
        <span className="font-manrope text-xs text-[#8D89B0]">
          {task.question_count ?? questions.length} soal · hanya bisa dikerjakan sekali
        </span>
        <button
          onClick={() => setStarted(true)}
          className="rounded-full bg-[#8B5CF6] px-5 py-2 font-manrope text-sm text-[#020617]"
        >
          Mulai Kuis
        </button>
      </div>
    );
  }

  const allAnswered = questions.length > 0 && questions.every((q) => answers[q.id] !== undefined);

  return (
    <div className="space-y-4">
      {questions.map((q, i) => (
        <div key={q.id}>
          <p className="font-manrope text-sm text-[#EDE9FE]">
            {i + 1}. {q.question}
          </p>
          <div className="mt-2 grid gap-1.5">
            {q.options.map((opt, oi) => (
              <button
                key={oi}
                onClick={() => setAnswers((prev) => ({ ...prev, [q.id]: oi }))}
                className={`rounded-lg border px-3 py-2 text-left font-manrope text-sm ${
                  answers[q.id] === oi
                    ? 'border-[#8B5CF6] bg-[#8B5CF6]/15 text-[#EDE9FE]'
                    : 'border-[#312E81] text-[#DDD6FE] hover:border-[#8B5CF6]/40'
                }`}
              >
                {opt}
              </button>
            ))}
          </div>
        </div>
      ))}
      <button
        onClick={() => run(task, { answers })}
        disabled={busy || !allAnswered}
        className="flex items-center gap-2 rounded-full bg-[#8B5CF6] px-5 py-2 font-manrope text-sm text-[#020617] disabled:opacity-40"
      >
        {busy && <Loader2 size={14} className="animate-spin" />} Kirim Jawaban
      </button>
    </div>
  );
}

export function EventMissions({
  tasks,
  eventWindow,
  joined,
  startAt,
  endAt,
  myXp,
  onChanged,
}: {
  tasks: EventTaskView[];
  eventWindow: EventWindow;
  joined: boolean;
  startAt: string;
  endAt?: string | null;
  myXp: number;
  onChanged: () => void;
}) {
  const { run, busyId, feedback } = useTaskRunner(onChanged);

  const lockReason =
    eventWindow === 'closed'
      ? 'Event sudah berakhir.'
      : eventWindow === 'upcoming'
        ? `Misi dibuka ${formatDateTime(startAt)}.`
        : !joined
          ? 'Ikuti event ini untuk mengerjakan misi.'
          : null;

  return (
    <section className="mt-6">
      <div className="flex flex-wrap items-end justify-between gap-2">
        <h2 className="font-manrope text-xs uppercase tracking-[0.14em] text-[#8D89B0]">Misi Event</h2>
        <div className="font-manrope text-xs text-[#8D89B0]">
          {eventWindow === 'open' && endAt && <>Berakhir {formatDateTime(endAt)} · </>}
          XP kamu di event ini: <span className="text-[#FBBF24]">{myXp}</span>
        </div>
      </div>

      {tasks.length === 0 ? (
        <p className="mt-3 rounded-xl border border-[#312E81] bg-[#0A1128] p-5 font-manrope text-sm text-[#8D89B0]">
          Pengelola belum menambahkan misi untuk event ini.
        </p>
      ) : (
        <div className="mt-3 space-y-3">
          {tasks.map((task) => {
            const busy = busyId === task.event_tasks_id;
            const fb = feedback?.id === task.event_tasks_id ? feedback : null;
            const props = { task, lockReason, run, busy };
            return (
              <TaskShell key={task.event_tasks_id} task={task} feedback={fb}>
                {task.type === 'DailyClick' && <DailyClickBody {...props} />}
                {task.type === 'Challenge' && <ChallengeBody {...props} />}
                {task.type === 'Quiz' && <QuizBody {...props} />}
              </TaskShell>
            );
          })}
        </div>
      )}
    </section>
  );
}

export function EventLeaderboard({ rows, currentUserId }: { rows: LeaderboardRow[]; currentUserId?: number }) {
  return (
    <section className="mt-6 rounded-xl border border-[#312E81] bg-[#0A1128] p-6">
      <h2 className="flex items-center gap-2 font-manrope text-xs uppercase tracking-[0.14em] text-[#8D89B0]">
        <Trophy size={13} className="text-[#FBBF24]" /> Peringkat Event
      </h2>
      {rows.length === 0 ? (
        <p className="mt-3 font-manrope text-sm text-[#8D89B0]">Belum ada yang mengerjakan misi.</p>
      ) : (
        <ol className="mt-3 space-y-1.5">
          {rows.map((row) => (
            <li
              key={row.user_id}
              className={`flex items-center justify-between rounded-lg px-3 py-2 font-manrope text-sm ${
                row.user_id === currentUserId ? 'bg-[#8B5CF6]/15 text-[#EDE9FE]' : 'text-[#DDD6FE]'
              }`}
            >
              <span>
                <span className="mr-3 inline-block w-5 text-[#8D89B0]">{row.rank}</span>
                {row.name}
              </span>
              <span className="text-[#FBBF24]">{row.total_xp} XP</span>
            </li>
          ))}
        </ol>
      )}
    </section>
  );
}
