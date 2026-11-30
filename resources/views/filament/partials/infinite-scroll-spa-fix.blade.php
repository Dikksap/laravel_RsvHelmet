<script>
    if (!window.__rsvInfiniteTableSpacing) {
        window.__rsvInfiniteTableSpacing = true;

        // Jarak minimum tabel ke tepi bawah layar.
        const minBottomGap = 24;
        // Ruang kosong di ujung daftar agar baris terakhir tidak menempel ke tepi kartu.
        const listEndPadding = 12;

        let observedCard = null;

        function scheduleTableHeight() {
            // Terapkan langsung supaya tetap jalan saat tab tidak aktif (rAF ditahan),
            // lalu ulangi setelah browser selesai menata ulang layout.
            applyTableHeight();
            window.requestAnimationFrame(applyTableHeight);
        }

        // Tinggi kartu berubah saat tajuk, filter, atau bilah aksi bergeser,
        // jadi tinggi tabel dihitung ulang setiap kartu berubah ukuran. Memakai rAF
        // agar penulisan style tidak memicu peringatan "ResizeObserver loop".
        const cardResizeObserver = new ResizeObserver(() => window.requestAnimationFrame(applyTableHeight));

        function applyTableHeight() {
            // Plugin infinite scroll hanya membuat elemen ini di halaman daftar
            // yang memakai scroll tak berujung.
            const style = document.getElementById('dynamic-table-height');
            const container = document.querySelector('.fi-ta-content-ctn');

            if (!style || !container) {
                return;
            }

            const card = container.closest('.fi-ta-ctn') ?? container;

            if (card !== observedCard) {
                observedCard = card;
                cardResizeObserver.disconnect();
                cardResizeObserver.observe(card);
            }

            const page = container.closest('.fi-page-header-main-ctn');
            const pageBottomPadding = page
                ? Number.parseFloat(window.getComputedStyle(page).paddingBottom) || 0
                : 0;

            // Jarak bawah mengikuti padding halaman Filament agar tabel berhenti tepat
            // di area konten dan tidak menembus tepi layar.
            const bottomGap = Math.max(pageBottomPadding, minBottomGap);

            const top = container.getBoundingClientRect().top;
            const maxHeight = Math.max(window.innerHeight - top - bottomGap, 0);

            style.textContent = `.fi-ta-content-ctn { max-height: ${maxHeight}px !important; padding-bottom: ${listEndPadding}px; }`;
        }

        document.addEventListener('livewire:navigating', () => {
            document.getElementById('dynamic-table-height')?.remove();
        });

        document.addEventListener('livewire:navigated', scheduleTableHeight);
        window.addEventListener('load', scheduleTableHeight);
        window.addEventListener('resize', scheduleTableHeight);

        // Plugin memasang <style> sendiri saat tabel diinisialisasi; begitu elemennya
        // muncul, tinggi tabel dihitung ulang dengan jarak bawah yang lebih lega.
        new MutationObserver(scheduleTableHeight).observe(document.head, { childList: true });

        scheduleTableHeight();
    }
</script>
