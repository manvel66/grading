@php
    $defaults = [0 => 'Kosong atau salah total', 1 => 'Sebagian kecil benar, banyak miskonsepsi',
                 2 => 'Sebagian benar, kurang lengkap', 3 => 'Hampir lengkap, ada kekurangan kecil', 4 => 'Lengkap dan tepat'];
    $q = $question ?? null;
    $uid = $q->id ?? 'new';
@endphp
<div class="grid gap-5">
    <div>
        <label for="body-{{ $uid }}" class="mb-1.5 block text-sm font-semibold">Pertanyaan</label>
        <textarea id="body-{{ $uid }}" name="body" rows="2" required class="field" placeholder="Contoh: Jelaskan fungsi enzim amilase pada sistem pencernaan.">{{ old('body', $q->body ?? '') }}</textarea>
    </div>
    <div>
        <label for="ref-{{ $uid }}" class="mb-1.5 block text-sm font-semibold">Kunci jawaban <span class="font-normal text-slate-500">(opsional, tapi membuat penilaian AI lebih akurat)</span></label>
        <textarea id="ref-{{ $uid }}" name="reference_answer" rows="2" class="field" placeholder="Tulis jawaban ideal yang dijadikan acuan.">{{ old('reference_answer', $q->reference_answer ?? '') }}</textarea>
    </div>
    <fieldset>
        <legend class="mb-2 text-sm font-semibold">Rubrik penilaian</legend>
        <div class="grid gap-2">
            @foreach(range(0, 4) as $i)
                <div class="flex items-center gap-3">
                    <x-score-chip :score="$i" />
                    <input name="rubric_{{ $i }}" required aria-label="Rubrik skor {{ $i }}" class="field"
                           value="{{ old("rubric_$i", $q->{"rubric_$i"} ?? $defaults[$i]) }}">
                </div>
            @endforeach
        </div>
    </fieldset>
</div>
