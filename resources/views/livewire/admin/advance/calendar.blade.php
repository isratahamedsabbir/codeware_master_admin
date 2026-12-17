<div class="w-full" wire:key="admin-calendar" x-data="{
        today: new Date(),
        year: 0,
        month: 0,
        selected: '',
        events: @js($initialEvents),
        badges: Object.assign({}, @js($initialBadges)),
        badgeCustom: '',
        badgeColor: 'blue',
        badgePresets: [
            { emoji: '🎉', label: 'Holiday', color: 'rose' },
            { emoji: '🎂', label: 'Birthday', color: 'violet' },
            { emoji: '💼', label: 'Meeting', color: 'blue' },
            { emoji: '⏰', label: 'Deadline', color: 'amber' },
            { emoji: '⭐', label: 'Important', color: 'emerald' },
        ],
        editing: null,
        saving: false,
        pickerOpen: false,
        pickYear: 0,
        title: '',
        time: '',
        notes: '',
        lead: 0,
        date: '',
        color: 'emerald',
        presets: [['9:00 AM', '09:00'], ['12:00 PM', '12:00'], ['3:00 PM', '15:00'], ['6:00 PM', '18:00']],
        leads: [[0, 'On time'], [5, '5 min'], [15, '15 min'], [30, '30 min'], [60, '1 hour']],
        toasts: [],
        notifyState: 'default',
        timer: null,
        palette: {
            emerald: { dot: 'bg-emerald-500', chip: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' },
            blue: { dot: 'bg-blue-500', chip: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200' },
            amber: { dot: 'bg-amber-500', chip: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200' },
            rose: { dot: 'bg-rose-500', chip: 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-200' },
            violet: { dot: 'bg-violet-500', chip: 'bg-violet-100 text-violet-800 dark:bg-violet-900/40 dark:text-violet-200' },
        },
        weekdays: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
        months: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        boxH: 0,
        init() {
            this.fitBox();
            window.addEventListener('resize', () => this.fitBox());
            this.year = this.today.getFullYear();
            this.month = this.today.getMonth();
            this.selected = this.key(this.today);
            this.importLegacy();
            if ('Notification' in window) this.notifyState = Notification.permission;
            this.check();
            this.timer = setInterval(() => { this.today = new Date(); this.check(); }, 30000);
        },
        destroy() { clearInterval(this.timer); },
        // On wide screens the calendar + the admin footer fill exactly one screen, so
        // the page itself never scrolls (rows share the height; a crowded day scrolls
        // inside its cell). Narrow screens keep the natural, scrolling layout.
        fitBox() {
            if (window.innerWidth < 1024) { this.boxH = 0; return; }
            const top = this.$refs.card.getBoundingClientRect().top + window.scrollY;
            const footer = document.querySelector('body footer')?.offsetHeight ?? 0;
            this.boxH = Math.max(560, Math.floor(window.innerHeight - top - footer - 16));
        },
        key(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); },
        // Reminders an older version kept in this browser move to the account once.
        importLegacy() {
            let legacy = [];
            try { legacy = JSON.parse(localStorage.getItem('admin-calendar-events') || '[]'); } catch (e) {}
            if (!Array.isArray(legacy) || !legacy.length) return;
            this.$wire.importLegacy(legacy).then(list => {
                this.events = list;
                try { localStorage.removeItem('admin-calendar-events'); } catch (e) {}
            }).catch(() => {});
        },
        fmtTime(t) { if (!t) return 'All day'; const [h, m] = t.split(':').map(Number); return ((h % 12) || 12) + ':' + String(m).padStart(2, '0') + ' ' + (h < 12 ? 'AM' : 'PM'); },
        fmtDate(k) { return new Date(k + 'T00:00:00').toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' }); },
        get selectedLabel() { return this.selected ? new Date(this.selected + 'T00:00:00').toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) : ''; },
        setBadge(b) {
            const date = this.selected, prev = this.badges[date];
            const next = { ...this.badges };
            if (b) next[date] = b; else delete next[date];
            this.badges = next;
            this.$wire.setBadge(date, b).then(saved => {
                const n = { ...this.badges };
                if (saved) n[date] = saved; else delete n[date];
                this.badges = n;
            }).catch(() => {
                const n = { ...this.badges };
                if (prev) n[date] = prev; else delete n[date];
                this.badges = n;
            });
        },
        toggleBadge(p) {
            const cur = this.badges[this.selected];
            this.setBadge(cur && cur.label === p.label ? null : { emoji: p.emoji, label: p.label, color: p.color });
            this.closeBadge();
        },
        addCustomBadge() {
            const label = this.badgeCustom.trim();
            if (!label) return;
            this.setBadge({ emoji: '', label, color: this.badgeColor });
            this.badgeCustom = '';
            this.closeBadge();
        },
        hasEvents(y, m) { const p = y + '-' + String(m + 1).padStart(2, '0'); return this.events.some(e => e.date.startsWith(p)); },
        get monthCount() { const p = this.year + '-' + String(this.month + 1).padStart(2, '0'); return this.events.filter(e => e.date.startsWith(p)).length; },
        get upcoming() {
            const now = this.key(this.today);
            return this.events.filter(e => e.date >= now && !e.done)
                .sort((a, b) => (a.date + (a.time || '00:00')).localeCompare(b.date + (b.time || '00:00'))).slice(0, 6);
        },
        get cells() {
            const first = new Date(this.year, this.month, 1);
            const start = new Date(this.year, this.month, 1 - first.getDay());
            const todayKey = this.key(this.today);
            return Array.from({ length: 42 }, (_, i) => {
                const d = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
                const k = this.key(d);
                return { k, day: d.getDate(), other: d.getMonth() !== this.month, weekend: d.getDay() === 0 || d.getDay() === 6, isToday: k === todayKey };
            });
        },
        eventsOn(k) { return this.events.filter(e => e.date === k).sort((a, b) => (a.time || '').localeCompare(b.time || '')); },
        shift(n) { const d = new Date(this.year, this.month + n, 1); this.year = d.getFullYear(); this.month = d.getMonth(); },
        goToday() { this.year = this.today.getFullYear(); this.month = this.today.getMonth(); this.selected = this.key(this.today); },
        open(k) {
            this.selected = k;
            this.resetForm();
            const d = new Date(k + 'T00:00:00');
            this.year = d.getFullYear(); this.month = d.getMonth();
            this.$nextTick(() => { this.$flux.modal('calendar-day').show(); setTimeout(() => this.$refs.title && this.$refs.title.focus(), 150); });
        },
        openBadge(k) {
            this.selected = k;
            // Reopening a day shows what is already set: a custom label goes back
            // into the input (presets show as selected chips instead).
            const cur = this.badges[k];
            const isPreset = cur && this.badgePresets.some(p => p.label === cur.label);
            this.badgeCustom = cur && !isPreset ? cur.label : '';
            this.badgeColor = cur ? cur.color : this.badgeColor;
            const d = new Date(k + 'T00:00:00');
            this.year = d.getFullYear(); this.month = d.getMonth();
            this.$nextTick(() => { this.$flux.modal('calendar-badge').show(); });
        },
        closeBadge() { this.$flux.modal('calendar-badge').close(); },
        stepDay(n) { const d = new Date(this.selected + 'T00:00:00'); d.setDate(d.getDate() + n); this.selected = this.key(d); this.date = this.selected; this.year = d.getFullYear(); this.month = d.getMonth(); },
        resetForm() { this.editing = null; this.title = ''; this.time = ''; this.notes = ''; this.lead = 0; this.color = 'emerald'; this.date = this.selected; },
        save() {
            if (!this.title.trim() || this.saving) return;
            const date = this.date || this.selected;
            const payload = { title: this.title.trim(), notes: this.notes.trim(), date, time: this.time || '', color: this.color, lead: this.time ? this.lead : 0 };
            const id = this.editing;
            this.saving = true;
            this.$wire.saveEvent(payload, id).then(saved => {
                if (!saved) return;
                if (id) { this.events = this.events.map(x => x.id === id ? saved : x); }
                else {
                    this.events.push(saved);
                    if (saved.time && this.notifyState === 'default') this.askNotify();
                }
                this.selected = saved.date;
                this.resetForm();
            }).finally(() => this.saving = false);
        },
        edit(e) { this.editing = e.id; this.title = e.title; this.time = e.time; this.notes = e.notes || ''; this.lead = e.lead || 0; this.color = e.color; this.date = e.date; this.$refs.title && this.$refs.title.focus(); },
        toggle(e) { e.done = !e.done; this.$wire.toggleDone(e.id, e.done); },
        remove(id) { this.events = this.events.filter(e => e.id !== id); if (this.editing === id) this.resetForm(); this.$wire.deleteEvent(id); },
        askNotify() {
            if (!('Notification' in window)) return;
            Notification.requestPermission().then(p => this.notifyState = p);
        },
        check() {
            const now = new Date();
            const fired = [];
            this.events.forEach(e => {
                if (!e.time || e.done || e.notified) return;
                const due = new Date(e.date + 'T' + e.time + ':00').getTime() - (e.lead || 0) * 60000;
                if (due <= now.getTime()) {
                    e.notified = true; fired.push(e.id);
                    this.toasts.push({ id: e.id, title: e.title, when: this.fmtDate(e.date) + ' · ' + this.fmtTime(e.time) });
                    if ('Notification' in window && Notification.permission === 'granted') { try { new Notification(e.title, { body: this.fmtTime(e.time) + (e.notes ? ' — ' + e.notes : '') }); } catch (x) {} }
                }
            });
            if (fired.length) this.$wire.markNotified(fired);
        },
    }">
    {{-- In-page alerts for reminders that are due --}}
    <div class="mb-4 space-y-2" x-show="toasts.length" x-cloak>
        <template x-for="t in toasts" :key="t.id">
            <div class="flex items-center gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-sm text-amber-900 shadow-sm dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-200">
                <flux:icon.bell-alert variant="mini" class="size-5 shrink-0" />
                <div class="min-w-0 flex-1"><span class="font-semibold" x-text="t.title"></span> <span class="text-xs opacity-75" x-text="t.when"></span></div>
                <button type="button" class="text-xs font-medium hover:underline" x-on:click="toasts = toasts.filter(x => x.id !== t.id)">Dismiss</button>
            </div>
        </template>
    </div>

    <div x-ref="card" :style="boxH ? 'height:' + boxH + 'px' : ''" class="flex flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-4 bg-linear-to-r from-primary to-primary/75 px-5 py-4 text-white sm:px-6">
            <div class="flex items-center gap-3">
                <div class="flex size-11 items-center justify-center rounded-[28%] bg-white/15 ring-1 ring-white/25">
                    <flux:icon.calendar-days class="size-6" />
                </div>
                <div>
                    <div class="relative" x-on:click.outside="pickerOpen = false" x-on:keydown.escape="pickerOpen = false">
                        <button type="button" x-on:click="pickYear = year; pickerOpen = !pickerOpen"
                            class="group -ml-2 flex items-baseline gap-2 rounded-lg px-2 py-0.5 transition hover:bg-white/10">
                            <span class="text-2xl font-bold leading-none" x-text="months[month]"></span>
                            <span class="text-2xl font-light leading-none text-white/80" x-text="year"></span>
                            <flux:icon.chevron-down variant="micro" class="size-4 self-center text-white/70 transition" x-bind:class="pickerOpen ? 'rotate-180' : ''" />
                        </button>

                        <div x-show="pickerOpen" x-cloak x-transition.origin.top.left.duration.150ms
                            class="absolute left-0 top-full z-30 mt-2 w-72 rounded-2xl bg-white p-4 text-zinc-800 shadow-xl ring-1 ring-zinc-200 dark:bg-zinc-900 dark:text-zinc-100 dark:ring-zinc-700">
                            <div class="mb-3 flex items-center justify-between">
                                <button type="button" x-on:click="pickYear--" class="flex size-8 items-center justify-center rounded-lg text-zinc-500 transition hover:bg-zinc-100 hover:text-primary dark:hover:bg-zinc-800" aria-label="Previous year"><flux:icon.chevron-left variant="mini" class="size-5" /></button>
                                <span class="text-base font-semibold" x-text="pickYear"></span>
                                <button type="button" x-on:click="pickYear++" class="flex size-8 items-center justify-center rounded-lg text-zinc-500 transition hover:bg-zinc-100 hover:text-primary dark:hover:bg-zinc-800" aria-label="Next year"><flux:icon.chevron-right variant="mini" class="size-5" /></button>
                            </div>
                            <div class="grid grid-cols-3 gap-1.5">
                                <template x-for="(m, i) in months" :key="i">
                                    <button type="button" x-on:click="year = pickYear; month = i; pickerOpen = false"
                                        class="relative rounded-lg py-2 text-sm font-medium transition"
                                        :class="(pickYear === year && i === month) ? 'bg-primary text-white shadow-sm' : ((pickYear === today.getFullYear() && i === today.getMonth()) ? 'text-primary ring-1 ring-primary/40 hover:bg-primary/10' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800')">
                                        <span x-text="m.slice(0, 3)"></span>
                                        <span x-show="hasEvents(pickYear, i)" class="absolute bottom-1 left-1/2 size-1 -translate-x-1/2 rounded-full" :class="(pickYear === year && i === month) ? 'bg-white' : 'bg-primary'"></span>
                                    </button>
                                </template>
                            </div>
                            <button type="button" x-on:click="goToday(); pickerOpen = false" class="mt-3 w-full rounded-lg bg-zinc-50 py-2 text-xs font-semibold text-primary transition hover:bg-primary/10 dark:bg-zinc-800">Jump to today</button>
                        </div>
                    </div>
                    <div class="mt-1 text-xs text-white/75" x-text="monthCount ? monthCount + (monthCount === 1 ? ' reminder' : ' reminders') + ' this month' : 'No reminders this month'"></div>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" x-on:click="shift(-1)" class="flex size-9 items-center justify-center rounded-lg bg-white/15 transition hover:bg-white/25" aria-label="Previous month"><flux:icon.chevron-left variant="mini" class="size-5" /></button>
                <button type="button" x-on:click="goToday()" class="h-9 rounded-lg bg-white px-4 text-sm font-semibold text-primary shadow-sm transition hover:bg-white/90">Today</button>
                <button type="button" x-on:click="shift(1)" class="flex size-9 items-center justify-center rounded-lg bg-white/15 transition hover:bg-white/25" aria-label="Next month"><flux:icon.chevron-right variant="mini" class="size-5" /></button>
            </div>
        </div>

        <div class="grid lg:min-h-0 lg:flex-1 lg:grid-cols-[1fr_19rem] lg:grid-rows-[minmax(0,1fr)]">
            {{-- Month grid --}}
            <div class="flex min-h-0 flex-col">
                <div class="grid grid-cols-7 border-b border-zinc-100 bg-zinc-50/60 dark:border-zinc-800 dark:bg-zinc-800/30">
                    <template x-for="(w, i) in weekdays" :key="w">
                        <div class="py-2.5 text-center text-[11px] font-semibold uppercase tracking-wider" :class="i === 0 || i === 6 ? 'text-rose-400' : 'text-zinc-400'" x-text="w"></div>
                    </template>
                </div>

                <div class="grid grid-cols-7 lg:min-h-0 lg:flex-1 lg:auto-rows-fr">
                    <template x-for="c in cells" :key="c.k">
                        <div role="button" tabindex="0" x-on:click="open(c.k)" x-on:keydown.enter="open(c.k)"
                            class="group relative flex min-h-20 cursor-pointer flex-col gap-1 lg:min-h-0 lg:overflow-y-auto border-b border-r border-zinc-100 p-1.5 transition hover:bg-primary/5 focus:outline-none focus-visible:bg-primary/5 sm:min-h-28 sm:p-2 dark:border-zinc-800"
                            :class="c.other ? 'bg-zinc-50/50 dark:bg-zinc-900/60' : ''">
                            <div class="flex items-center">
                                <button type="button" x-on:click.stop="openBadge(c.k)" x-on:keydown.enter.stop title="Add a badge"
                                    class="flex size-7 shrink-0 items-center justify-center rounded-[28%] text-sm font-medium transition hover:ring-2 hover:ring-primary/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                    :class="c.isToday ? 'bg-primary font-semibold text-white shadow-sm shadow-primary/40' : (c.other ? 'text-zinc-300 dark:text-zinc-600' : (c.weekend ? 'text-rose-500' : 'text-zinc-700 dark:text-zinc-300'))"
                                    x-text="c.day"></button>
                                <span x-show="badges[c.k]" x-cloak class="ml-1 min-w-0 flex-1 truncate rounded-full px-1.5 py-0.5 text-[10px] font-semibold leading-3"
                                    :class="badges[c.k] ? palette[badges[c.k].color].chip : ''"
                                    :title="badges[c.k] ? badges[c.k].label : ''"
                                    x-text="badges[c.k] ? (badges[c.k].emoji ? badges[c.k].emoji + ' ' : '') + badges[c.k].label : ''"></span>                            </div>
                            <div class="flex flex-col gap-1 overflow-hidden">
                                <template x-for="e in eventsOn(c.k).slice(0, 3)" :key="e.id">
                                    <span class="hidden truncate rounded-md px-1.5 py-0.5 text-[11px] font-medium leading-4 sm:block" :class="[palette[e.color].chip, e.done ? 'line-through opacity-50' : '']"
                                        x-text="(e.time ? fmtTime(e.time).replace(':00', '') + ' ' : '') + e.title"></span>
                                </template>
                                <span x-show="eventsOn(c.k).length > 3" x-cloak class="hidden px-1 text-[11px] font-medium text-zinc-400 sm:block" x-text="'+' + (eventsOn(c.k).length - 3) + ' more'"></span>
                                <span class="flex gap-1 px-0.5 sm:hidden">
                                    <template x-for="e in eventsOn(c.k).slice(0, 4)" :key="e.id"><span class="size-1.5 rounded-full" :class="palette[e.color].dot"></span></template>
                                </span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Side panel --}}
            <aside class="space-y-5 lg:min-h-0 lg:overflow-y-auto border-t border-zinc-100 bg-zinc-50/60 p-5 lg:border-l lg:border-t-0 dark:border-zinc-800 dark:bg-zinc-800/20">
                {{-- Today --}}
                <div class="flex items-center gap-4">
                    <div class="flex size-16 shrink-0 flex-col items-center justify-center rounded-[28%] bg-primary text-white shadow-md shadow-primary/30">
                        <span class="text-[10px] font-semibold uppercase leading-none tracking-wider opacity-80" x-text="months[today.getMonth()].slice(0, 3)"></span>
                        <span class="text-2xl font-bold leading-tight" x-text="today.getDate()"></span>
                    </div>
                    <div>
                        <div class="text-base font-semibold text-zinc-800 dark:text-zinc-100" x-text="today.toLocaleDateString(undefined, { weekday: 'long' })"></div>
                        <div class="text-xs text-zinc-500" x-text="eventsOn(key(today)).length ? eventsOn(key(today)).length + ' on your plate today' : 'Nothing planned today'"></div>
                    </div>
                </div>

                {{-- Today's agenda --}}
                <div class="space-y-1.5" x-show="eventsOn(key(today)).length" x-cloak>
                    <template x-for="e in eventsOn(key(today))" :key="e.id">
                        <button type="button" x-on:click="open(e.date)" class="flex w-full items-center gap-2.5 rounded-lg bg-white px-3 py-2 text-left shadow-sm ring-1 ring-zinc-100 transition hover:ring-primary/40 dark:bg-zinc-900 dark:ring-zinc-800">
                            <span class="size-2 shrink-0 rounded-full" :class="palette[e.color].dot"></span>
                            <span class="min-w-0 flex-1 truncate text-sm font-medium text-zinc-800 dark:text-zinc-100" :class="e.done ? 'line-through opacity-50' : ''" x-text="e.title"></span>
                            <span class="shrink-0 text-xs text-zinc-400" x-text="e.time ? fmtTime(e.time) : ''"></span>
                        </button>
                    </template>
                </div>

                {{-- Upcoming --}}
                <div>
                    <div class="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-zinc-400">
                        <flux:icon.clock variant="micro" class="size-3.5" /> Upcoming
                    </div>
                    <div class="space-y-1.5">
                        <template x-for="e in upcoming" :key="e.id">
                            <button type="button" x-on:click="open(e.date)" class="flex w-full items-center gap-3 rounded-lg px-2 py-1.5 text-left transition hover:bg-white dark:hover:bg-zinc-800">
                                <span class="h-9 w-1 shrink-0 rounded-full" :class="palette[e.color].dot"></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-medium text-zinc-800 dark:text-zinc-100" x-text="e.title"></span>
                                    <span class="block text-xs text-zinc-500" x-text="fmtDate(e.date) + ' · ' + fmtTime(e.time)"></span>
                                </span>
                            </button>
                        </template>
                        <p x-show="upcoming.length === 0" x-cloak class="rounded-lg border border-dashed border-zinc-200 px-3 py-6 text-center text-sm text-zinc-400 dark:border-zinc-700">Nothing coming up.<br>Click a day to add a reminder.</p>
                    </div>
                </div>

                <button type="button" x-show="notifyState === 'default'" x-cloak x-on:click="askNotify()" class="flex w-full items-center justify-center gap-2 rounded-lg border border-zinc-200 bg-white py-2 text-xs font-medium text-zinc-600 transition hover:border-primary hover:text-primary dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:icon.bell variant="micro" class="size-4" /> Enable browser alerts
                </button>
            </aside>
        </div>
    </div>

    {{-- Badge modal: opened from the date number --}}
    <flux:modal name="calendar-badge" class="md:w-96">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="flex size-12 shrink-0 flex-col items-center justify-center rounded-[28%] bg-primary text-white shadow-md shadow-primary/30">
                    <span class="text-[10px] font-semibold uppercase leading-none tracking-wider opacity-80" x-text="selected ? months[+selected.slice(5, 7) - 1].slice(0, 3) : ''"></span>
                    <span class="text-lg font-bold leading-tight" x-text="selected ? +selected.slice(8, 10) : ''"></span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-primary"><flux:icon.tag variant="micro" class="size-3.5" /> Day badge</div>
                    <div class="truncate text-sm font-semibold text-zinc-800 dark:text-zinc-100" x-text="selectedLabel"></div>
                </div>
            </div>

            <div class="flex flex-wrap gap-1.5">
                <template x-for="p in badgePresets" :key="p.label">
                    <button type="button" x-on:click="toggleBadge(p)"
                        class="rounded-full px-3 py-1.5 text-xs font-medium transition"
                        :class="badges[selected] && badges[selected].label === p.label ? palette[p.color].chip + ' ring-2 ring-current' : 'bg-zinc-50 text-zinc-600 ring-1 ring-zinc-200 hover:ring-primary dark:bg-zinc-800 dark:text-zinc-300 dark:ring-zinc-700'"
                        x-text="p.emoji + ' ' + p.label"></button>
                </template>
            </div>

            <div class="space-y-2 border-t border-zinc-100 pt-3 dark:border-zinc-800">
                <div class="text-xs font-medium text-zinc-500">Or write your own</div>
                <div class="flex items-center gap-2">
                    <input type="text" x-model="badgeCustom" maxlength="16" placeholder="Custom label…" x-on:keydown.enter.prevent="addCustomBadge()"
                        class="min-w-0 flex-1 rounded-lg border border-zinc-200 bg-white px-2.5 py-2 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                    <flux:button type="button" size="sm" variant="primary" x-on:click="addCustomBadge()">Set</flux:button>
                </div>
                <div class="flex items-center gap-2">
                    <template x-for="(p, name) in palette" :key="name">
                        <button type="button" x-on:click="badgeColor = name" class="flex size-5 items-center justify-center rounded-full transition hover:scale-110" :class="p.dot" :aria-label="name" :title="name">
                            <flux:icon.check x-show="badgeColor === name" x-cloak variant="micro" class="size-3 text-white" />
                        </button>
                    </template>
                </div>
            </div>

            <div x-show="badges[selected]" x-cloak class="flex justify-end">
                <button type="button" x-on:click="setBadge(null); closeBadge()" class="text-xs font-medium text-zinc-400 hover:text-rose-500">Remove badge</button>
            </div>
        </div>
    </flux:modal>

    {{-- Day modal: reminders for the picked date --}}
    <flux:modal name="calendar-day" class="md:w-120" x-on:close="resetForm()">
        <div class="space-y-5">
            {{-- Date header --}}
            <div class="flex items-center gap-4">
                <div class="flex size-14 shrink-0 flex-col items-center justify-center rounded-[28%] bg-primary text-white shadow-md shadow-primary/30">
                    <span class="text-[10px] font-semibold uppercase leading-none tracking-wider opacity-80" x-text="selected ? months[+selected.slice(5, 7) - 1].slice(0, 3) : ''"></span>
                    <span class="text-xl font-bold leading-tight" x-text="selected ? +selected.slice(8, 10) : ''"></span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-primary" x-text="editing ? 'Edit reminder' : 'New reminder'"></div>
                    <div class="truncate text-base font-semibold text-zinc-800 dark:text-zinc-100" x-text="selectedLabel"></div>
                </div>
                <div class="mr-8 flex items-center gap-1">
                    <button type="button" class="flex size-8 items-center justify-center rounded-lg text-zinc-500 transition hover:bg-zinc-100 hover:text-primary dark:hover:bg-zinc-800" x-on:click="stepDay(-1)" title="Previous day" aria-label="Previous day"><flux:icon.chevron-left variant="mini" class="size-5" /></button>
                    <button type="button" class="h-8 rounded-lg px-2.5 text-xs font-semibold text-zinc-500 transition hover:bg-zinc-100 hover:text-primary dark:hover:bg-zinc-800" x-on:click="selected = key(today); resetForm(); goToday()">Today</button>
                    <button type="button" class="flex size-8 items-center justify-center rounded-lg text-zinc-500 transition hover:bg-zinc-100 hover:text-primary dark:hover:bg-zinc-800" x-on:click="stepDay(1)" title="Next day" aria-label="Next day"><flux:icon.chevron-right variant="mini" class="size-5" /></button>
                </div>
            </div>

            {{-- Form --}}
            <form class="space-y-4" x-on:submit.prevent="save()">
                <div class="flex gap-3">
                    <span class="w-1.5 shrink-0 self-stretch rounded-full transition" :class="palette[color].dot"></span>
                    <div class="min-w-0 flex-1 space-y-2">
                        <input type="text" x-model="title" x-ref="title" placeholder="What do you want to be reminded of?" maxlength="80"
                            class="w-full border-0 border-b border-zinc-200 bg-transparent px-0 py-1.5 text-base font-medium text-zinc-800 placeholder-zinc-400 focus:border-primary focus:outline-none focus:ring-0 dark:border-zinc-700 dark:text-zinc-100">
                        <textarea x-model="notes" rows="2" maxlength="200" placeholder="Add notes…"
                            class="w-full resize-none border-0 bg-transparent px-0 py-1 text-sm text-zinc-600 placeholder-zinc-400 focus:outline-none focus:ring-0 dark:text-zinc-300"></textarea>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <label class="block">
                        <span class="mb-1 flex items-center gap-1.5 text-xs font-medium text-zinc-500"><flux:icon.calendar variant="micro" class="size-3.5" /> Date</span>
                        <input type="date" x-model="date"
                            class="w-full rounded-lg border border-zinc-200 bg-white px-2.5 py-2 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                    </label>
                    <label class="block">
                        <span class="mb-1 flex items-center gap-1.5 text-xs font-medium text-zinc-500"><flux:icon.clock variant="micro" class="size-3.5" /> Time</span>
                        <input type="time" x-model="time"
                            class="w-full rounded-lg border border-zinc-200 bg-white px-2.5 py-2 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                    </label>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    <template x-for="p in presets" :key="p[1]">
                        <button type="button" x-on:click="time = p[1]"
                            class="rounded-full border px-3 py-1 text-xs font-medium transition"
                            :class="time === p[1] ? 'border-primary bg-primary text-white' : 'border-zinc-200 bg-white text-zinc-600 hover:border-primary hover:text-primary dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300'"
                            x-text="p[0]"></button>
                    </template>
                    <button type="button" x-show="time" x-cloak class="px-1.5 text-xs font-medium text-zinc-400 hover:text-rose-500" x-on:click="time = ''">Clear time</button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <template x-for="(p, name) in palette" :key="name">
                            <button type="button" x-on:click="color = name" class="flex size-6 items-center justify-center rounded-full transition hover:scale-110" :class="p.dot" :aria-label="name" :title="name">
                                <flux:icon.check x-show="color === name" x-cloak variant="micro" class="size-3.5 text-white" />
                            </button>
                        </template>
                    </div>
                </div>

                <div x-show="time" x-cloak class="flex flex-wrap items-center gap-1.5">
                    <span class="mr-1 flex items-center gap-1.5 text-xs font-medium text-zinc-500"><flux:icon.bell variant="micro" class="size-3.5" /> Remind</span>
                    <template x-for="l in leads" :key="l[0]">
                        <button type="button" x-on:click="lead = l[0]"
                            class="rounded-full border px-3 py-1 text-xs font-medium transition"
                            :class="lead === l[0] ? 'border-primary bg-primary text-white' : 'border-zinc-200 bg-white text-zinc-600 hover:border-primary hover:text-primary dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300'"
                            x-text="l[0] ? l[1] + ' before' : l[1]"></button>
                    </template>
                </div>

                <div class="flex items-center gap-2">
                    <flux:button type="button" variant="ghost" x-show="editing" x-cloak x-on:click="resetForm()">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" icon="check" class="flex-1"><span x-text="editing ? 'Update reminder' : 'Add reminder'"></span></flux:button>
                </div>
                <p class="-mt-2 text-center text-[11px] text-zinc-400" x-show="time" x-cloak>Alerts fire while this page is open.</p>
            </form>

            {{-- Reminders on this day --}}
            <div class="border-t border-zinc-100 pt-4 dark:border-zinc-800">
                <div class="mb-2 flex items-center justify-between text-xs font-semibold uppercase tracking-wider text-zinc-400">
                    <span>Reminders</span>
                    <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-[11px] text-zinc-500 dark:bg-zinc-800" x-text="eventsOn(selected).length"></span>
                </div>
                <div class="max-h-56 space-y-2 overflow-y-auto">
                    <template x-for="e in eventsOn(selected)" :key="e.id">
                        <div class="group flex items-center gap-3 rounded-xl px-3 py-2.5 ring-1 transition" :class="editing === e.id ? 'bg-primary/5 ring-primary' : 'bg-zinc-50 ring-zinc-100 dark:bg-zinc-800/40 dark:ring-zinc-800'">
                            <input type="checkbox" :checked="e.done" x-on:change="toggle(e)" class="size-4 rounded-full border-zinc-300 text-primary focus:ring-primary">
                            <span class="h-9 w-1 shrink-0 rounded-full" :class="palette[e.color].dot"></span>
                            <div class="min-w-0 flex-1" :class="e.done ? 'opacity-50' : ''">
                                <div class="truncate text-sm font-semibold text-zinc-800 dark:text-zinc-100" :class="e.done ? 'line-through' : ''" x-text="e.title"></div>
                                <div class="text-xs text-zinc-500" x-text="fmtTime(e.time) + (e.time && e.lead ? ' · ' + e.lead + ' min early' : '')"></div>
                                <div class="truncate text-xs text-zinc-400" x-show="e.notes" x-text="e.notes"></div>
                            </div>
                            <button type="button" x-on:click="edit(e)" class="rounded-md p-1 text-zinc-400 transition hover:bg-white hover:text-primary dark:hover:bg-zinc-700" aria-label="Edit"><flux:icon.pencil-square variant="mini" class="size-4" /></button>
                            <button type="button" x-on:click="remove(e.id)" class="rounded-md p-1 text-zinc-400 transition hover:bg-white hover:text-rose-500 dark:hover:bg-zinc-700" aria-label="Delete"><flux:icon.trash variant="mini" class="size-4" /></button>
                        </div>
                    </template>
                    <p x-show="eventsOn(selected).length === 0" x-cloak class="rounded-xl border border-dashed border-zinc-200 py-5 text-center text-sm text-zinc-400 dark:border-zinc-700">No reminders on this day yet.</p>
                </div>
            </div>
        </div>
    </flux:modal>
</div>
