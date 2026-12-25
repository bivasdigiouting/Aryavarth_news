<section class="my-8 rounded-2xl border border-[#e5e5e5] bg-gradient-to-r from-[#f8fafc] via-white to-[#f8fafc] p-4 shadow-sm" aria-label="Live Cricket and Football Scores">
    <div class="mb-3.5 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#b91c1c] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-white"></span>
                Live Scores
            </span>
            <h2 class="text-xs font-bold uppercase tracking-[0.12em] text-[#444]">Cricket &amp; Football</h2>
        </div>
        <span class="text-[10px] font-semibold uppercase tracking-wider text-[#888]">Auto-updates 60s</span>
    </div>

    <div id="live-sports-grid" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="h-24 animate-pulse rounded-xl border border-[#e5e5e5] bg-white p-3.5"></div>
        <div class="h-24 animate-pulse rounded-xl border border-[#e5e5e5] bg-white p-3.5"></div>
        <div class="hidden h-24 animate-pulse rounded-xl border border-[#e5e5e5] bg-white p-3.5 lg:block"></div>
        <div class="hidden h-24 animate-pulse rounded-xl border border-[#e5e5e5] bg-white p-3.5 lg:block"></div>
    </div>
</section>

<script>
(function () {
    const FLAG_MAP = {
        IND: '🇮🇳', AUS: '🇦🇺', ENG: '🏴󠁧󠁢󠁥󠁮󠁧󠁿', PAK: '🇵🇰', SA: '🇿🇦',
        NZ: '🇳🇿', SL: '🇱🇰', BAN: '🇧🇩', WI: '🌴', AFG: '🇦🇫',
        IRE: '🇮🇪', ZIM: '🇿🇼', USA: '🇺🇸', NED: '🇳🇱', SCO: '🏴󠁧󠁢󠁳󠁣󠁴󠁿',
    };

    function teamBadge(code, logo) {
        if (logo) {
            return `<img src="${logo}" alt="${code}" class="h-5 w-5 rounded-full object-contain bg-[#f4f4f4] p-0.5" loading="lazy">`;
        }
        const flag = FLAG_MAP[code?.toUpperCase()] || '🏆';
        return `<span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-[#f4f4f4] text-xs" aria-hidden="true">${flag}</span>`;
    }

    async function loadSportsScores() {
        const grid = document.getElementById('live-sports-grid');
        if (!grid) return;
        try {
            const res = await fetch('{{ route('api.sports-scores') }}');
            const data = await res.json();
            const matches = Array.isArray(data?.matches) ? data.matches : [];
            if (!matches.length) return;

            grid.innerHTML = matches.map((m) => `
                <div class="rounded-xl border border-[#e5e5e5] bg-white p-3.5 shadow-sm transition hover:border-[#d4d4d4] hover:shadow-md">
                    <div class="mb-2.5 flex items-center justify-between text-[10px] font-bold uppercase tracking-wider">
                        <span class="rounded bg-[#f3f4f6] px-2 py-0.5 text-[#374151]">${m.sport}</span>
                        <span class="${m.live ? 'text-[#b91c1c]' : 'text-[#6b7280]'}">${m.live ? '● ' : ''}${m.status}</span>
                    </div>
                    <div class="grid gap-2 text-xs font-bold text-[#111]">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                ${teamBadge(m.team1, m.logo1)}
                                <span>${m.team1}</span>
                            </div>
                            <span class="tabular-nums text-sm">${m.score1}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                ${teamBadge(m.team2, m.logo2)}
                                <span>${m.team2}</span>
                            </div>
                            <span class="tabular-nums text-sm">${m.score2}</span>
                        </div>
                    </div>
                </div>
            `).join('');
        } catch (e) {}
    }

    loadSportsScores();
    setInterval(loadSportsScores, 60000);
})();
</script>
