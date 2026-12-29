// Copies each column heading onto its cells as `data-label`, which app.css prints
// beside the value when a list table is stacked into cards on a phone.
const label = () => {
    document.querySelectorAll('body.admin-panel table.divide-y').forEach((table) => {
        const headings = [...(table.tHead?.rows[0]?.cells ?? [])].map((th) => th.textContent.trim().replace(/\s+/g, ' '));

        [...table.tBodies].forEach((body) => [...body.rows].forEach((row) => {
            [...row.cells].forEach((cell, i) => {
                const text = cell.colSpan > 1 ? '' : headings[i];

                if (text && cell.dataset.label !== text) {
                    cell.dataset.label = text;
                }
            });
        }));
    });
};

let queued = false;
const queue = () => {
    if (queued) {
        return;
    }

    queued = true;
    requestAnimationFrame(() => {
        queued = false;
        label();
    });
};

// Livewire morphs rows in and strips attributes the server did not send, and
// wire:navigate swaps the whole body, so watch the document rather than events.
new MutationObserver(queue).observe(document.documentElement, {
    childList: true,
    subtree: true,
    attributeFilter: ['data-label'],
});
queue();
