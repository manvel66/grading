@php($statusUrl = route('teacher.ai.status'))
<div class="mb-4 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg border px-3 py-2 text-sm"
     id="ai-status-box"
     style="border-color:#DDE3DC;background:#fff">
    <span id="ai-status-dot" class="inline-block h-2.5 w-2.5 shrink-0 rounded-full bg-slate-400"></span>
    <span id="ai-status-text" class="font-medium text-slate-600">Mengecek kondisi layanan AI…</span>
    <span id="ai-status-detail" class="text-xs text-slate-500"></span>
    <button type="button" id="ai-status-refresh"
            class="ml-auto rounded-md border px-2 py-0.5 text-xs font-medium text-slate-600 hover:bg-paper disabled:opacity-50"
            style="border-color:#DDE3DC">Cek ulang</button>
</div>

<script>
(function () {
    const url = @json($statusUrl);
    const $ = id => document.getElementById(id);
    const box = $('ai-status-box');
    const dot = $('ai-status-dot');
    const teks = $('ai-status-text');
    const detail = $('ai-status-detail');
    const tombol = $('ai-status-refresh');

    function tampilkan(data) {
        const normal = data.ok === true;
        dot.className = 'inline-block h-2.5 w-2.5 shrink-0 rounded-full '
            + (normal ? 'bg-green-600' : 'bg-red-600');
        teks.textContent = normal
            ? 'Layanan AI sedang normal — siap digunakan untuk penilaian.'
            : 'Layanan AI sedang bermasalah: ' + data.message;
        teks.className = 'font-medium ' + (normal ? 'text-green-800' : 'text-red-800');
        detail.textContent = normal
            ? 'Respons ' + data.latency_ms + ' ms · dicek pukul ' + data.checked_at
            : 'Kode ' + data.code + ' · dicek pukul ' + data.checked_at;
        box.style.borderColor = normal ? '#b7e1c1' : '#f3c7c1';
        box.style.background = normal ? '#f2fbf4' : '#fdf1ef';
    }

    async function cek(fresh) {
        tombol.disabled = true;
        teks.textContent = 'Mengecek kondisi layanan AI…';
        try {
            const res = await fetch(url + (fresh ? '?fresh=1' : ''), {
                headers: { 'Accept': 'application/json' },
                cache: 'no-store',
            });
            tampilkan(await res.json());
        } catch (e) {
            dot.className = 'inline-block h-2.5 w-2.5 shrink-0 rounded-full bg-red-600';
            teks.textContent = 'Gagal mengecek status layanan AI.';
            teks.className = 'font-medium text-red-800';
            detail.textContent = e.message || '';
        } finally {
            tombol.disabled = false;
        }
    }

    tombol.addEventListener('click', () => cek(true));
    cek(false);
    setInterval(() => cek(false), 60000);
})();
</script>
