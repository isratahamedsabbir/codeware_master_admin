{{-- Turns every "…/export" link into "queue it and stay on this page": the
     filters and selection stay as they are, and the transfer tray downloads the
     file when it is ready. Import templates (?template=1) download directly. --}}
<script>
    if (!window.cwExportLinks) {
        window.cwExportLinks = true;

        document.addEventListener('click', async (event) => {
            const link = event.target.closest('a[href]');

            if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey) return;

            const url = new URL(link.href, window.location.href);

            if (url.origin !== window.location.origin || !url.pathname.endsWith('/export') || url.searchParams.has('template')) return;

            event.preventDefault();

            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });

                if (!response.ok) throw new Error(response.status);

                const data = await response.json();

                toastr.success(data.message);
                Livewire.dispatch('transfer-started', { id: data.id });
            } catch (error) {
                toastr.error('The export could not be started.');
            }
        }, true);

        window.addEventListener('download-file', (event) => window.location.assign(event.detail.url));
    }
</script>
