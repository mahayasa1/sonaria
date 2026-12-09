import React, { useState } from 'react';
import { Loader2, Plus, Trash2 } from 'lucide-react';
import { apiFetch, ApiError } from '@/lib/api';
import { TASK_TYPE_LABEL, TaskType } from '@/components/event/event-ui';

const INPUT =
  'mt-1 w-full rounded-lg border border-[#312E81] bg-[#020617] px-3 py-2 font-manrope text-sm text-[#EDE9FE] focus:border-[#8B5CF6]/50 focus:outline-none';

interface DraftQuestion {
  question: string;
  options: string[];
  correct_option: number;
}

const blankQuestion = (): DraftQuestion => ({ question: '', options: ['', ''], correct_option: 0 });

const HINT: Record<TaskType, string> = {
  Quiz: 'Pilihan ganda, dikerjakan sekali. XP yang didapat sebanding dengan jumlah jawaban benar.',
  Challenge: 'Peserta mengirim jawaban/bukti teks (mis. link rekaman) sekali. XP penuh saat terkirim.',
  DailyClick: 'Peserta klaim satu kali per hari selama event. XP diberikan setiap hari klaim.',
};

export function TaskForm({ eventId, onCreated }: { eventId: number; onCreated: () => void }) {
  const [type, setType] = useState<TaskType>('DailyClick');
  const [title, setTitle] = useState('');
  const [description, setDescription] = useState('');
  const [xp, setXp] = useState('50');
  const [questions, setQuestions] = useState<DraftQuestion[]>([blankQuestion()]);
  const [loading, setLoading] = useState(false);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [error, setError] = useState<string | null>(null);

  const patchQuestion = (i: number, patch: Partial<DraftQuestion>) =>
    setQuestions((qs) => qs.map((q, qi) => (qi === i ? { ...q, ...patch } : q)));

  const patchOption = (qi: number, oi: number, value: string) =>
    setQuestions((qs) =>
      qs.map((q, i) => (i === qi ? { ...q, options: q.options.map((o, j) => (j === oi ? value : o)) } : q)),
    );

  const removeOption = (qi: number, oi: number) =>
    setQuestions((qs) =>
      qs.map((q, i) => {
        if (i !== qi) return q;
        const options = q.options.filter((_, j) => j !== oi);
        const correct = q.correct_option === oi ? 0 : q.correct_option > oi ? q.correct_option - 1 : q.correct_option;
        return { ...q, options, correct_option: correct };
      }),
    );

  const quizReady =
    type !== 'Quiz' ||
    (questions.length > 0 && questions.every((q) => q.question.trim() && q.options.every((o) => o.trim())));

  const submit = async () => {
    setLoading(true);
    setError(null);
    setErrors({});
    try {
      await apiFetch(`/api/events/${eventId}/tasks`, {
        method: 'POST',
        body: JSON.stringify({
          type,
          title,
          description: description || null,
          xp_reward: Number(xp) || 0,
          ...(type === 'Quiz' ? { questions } : {}),
        }),
      });
      setTitle('');
      setDescription('');
      setQuestions([blankQuestion()]);
      onCreated();
    } catch (e) {
      if (e instanceof ApiError) {
        setErrors(e.errors ?? {});
        setError(e.errors?.event?.[0] ?? (e.errors ? 'Periksa isian yang bertanda merah.' : e.message));
      } else {
        setError('Gagal menambah misi.');
      }
    } finally {
      setLoading(false);
    }
  };

  const fieldError = (name: string) =>
    errors[name]?.[0] && <p className="mt-1 font-manrope text-xs text-[#F87171]">{errors[name][0]}</p>;

  return (
    <div className="rounded-xl border border-[#312E81] bg-[#0A1128] p-5">
      <h2 className="font-fraunces text-lg text-[#EDE9FE]">Tambah Misi</h2>

      <div className="mt-3 flex flex-wrap gap-2">
        {(Object.keys(TASK_TYPE_LABEL) as TaskType[]).map((t) => (
          <button
            key={t}
            onClick={() => setType(t)}
            className={`rounded-full border px-4 py-1.5 font-manrope text-xs ${
              type === t ? 'border-[#8B5CF6] bg-[#8B5CF6]/15 text-[#EDE9FE]' : 'border-[#312E81] text-[#8D89B0]'
            }`}
          >
            {TASK_TYPE_LABEL[t]}
          </button>
        ))}
      </div>
      <p className="mt-2 font-manrope text-xs text-[#8D89B0]">{HINT[type]}</p>

      <div className="mt-4 grid gap-3 sm:grid-cols-[1fr_8rem]">
        <div>
          <label className="font-manrope text-xs text-[#8D89B0]">Judul</label>
          <input value={title} onChange={(e) => setTitle(e.target.value)} maxLength={200} className={INPUT} />
          {fieldError('title')}
        </div>
        <div>
          <label className="font-manrope text-xs text-[#8D89B0]">{type === 'DailyClick' ? 'XP per hari' : 'XP'}</label>
          <input type="number" min={0} max={1000} value={xp} onChange={(e) => setXp(e.target.value)} className={INPUT} />
          {fieldError('xp_reward')}
        </div>
      </div>
      <div className="mt-3">
        <label className="font-manrope text-xs text-[#8D89B0]">Deskripsi / instruksi (opsional)</label>
        <textarea value={description} onChange={(e) => setDescription(e.target.value)} rows={2} className={INPUT} />
        {fieldError('description')}
      </div>

      {type === 'Quiz' && (
        <div className="mt-4 space-y-4">
          {fieldError('questions')}
          {questions.map((q, qi) => (
            <div key={qi} className="rounded-lg border border-white/10 bg-white/[0.03] p-3">
              <div className="flex items-center justify-between">
                <span className="font-manrope text-xs text-[#8D89B0]">Soal {qi + 1}</span>
                {questions.length > 1 && (
                  <button
                    onClick={() => setQuestions((qs) => qs.filter((_, i) => i !== qi))}
                    className="text-[#F87171]"
                    aria-label="Hapus soal"
                  >
                    <Trash2 size={14} />
                  </button>
                )}
              </div>
              <input
                value={q.question}
                onChange={(e) => patchQuestion(qi, { question: e.target.value })}
                placeholder="Pertanyaan"
                className={INPUT}
              />
              {fieldError(`questions.${qi}.question`)}
              <div className="mt-2 space-y-1.5">
                {q.options.map((opt, oi) => (
                  <div key={oi} className="flex items-center gap-2">
                    <input
                      type="radio"
                      name={`correct-${qi}`}
                      checked={q.correct_option === oi}
                      onChange={() => patchQuestion(qi, { correct_option: oi })}
                      title="Tandai sebagai jawaban benar"
                      className="accent-[#8B5CF6]"
                    />
                    <input
                      value={opt}
                      onChange={(e) => patchOption(qi, oi, e.target.value)}
                      placeholder={`Opsi ${oi + 1}`}
                      className="w-full rounded-lg border border-[#312E81] bg-[#020617] px-3 py-1.5 font-manrope text-sm text-[#EDE9FE] focus:border-[#8B5CF6]/50 focus:outline-none"
                    />
                    {q.options.length > 2 && (
                      <button onClick={() => removeOption(qi, oi)} className="text-[#8D89B0]" aria-label="Hapus opsi">
                        <Trash2 size={13} />
                      </button>
                    )}
                  </div>
                ))}
              </div>
              {fieldError(`questions.${qi}.correct_option`)}
              {q.options.length < 6 && (
                <button
                  onClick={() => patchQuestion(qi, { options: [...q.options, ''] })}
                  className="mt-2 font-manrope text-xs text-[#8B5CF6]"
                >
                  + Tambah opsi
                </button>
              )}
              <p className="mt-1 font-manrope text-[10px] text-[#8D89B0]">Pilih bulat di sebelah opsi yang benar.</p>
            </div>
          ))}
          {questions.length < 20 && (
            <button
              onClick={() => setQuestions((qs) => [...qs, blankQuestion()])}
              className="flex items-center gap-1.5 font-manrope text-xs text-[#8B5CF6]"
            >
              <Plus size={13} /> Tambah soal
            </button>
          )}
        </div>
      )}

      <button
        onClick={submit}
        disabled={loading || !title.trim() || !quizReady}
        className="mt-5 flex items-center gap-2 rounded-full bg-[#8B5CF6] px-6 py-2.5 font-manrope text-sm text-[#020617] disabled:opacity-40"
      >
        {loading ? <Loader2 size={14} className="animate-spin" /> : <Plus size={14} />} Tambah Misi
      </button>
      {error && <p className="mt-2 font-manrope text-xs text-[#F87171]">{error}</p>}
    </div>
  );
}
