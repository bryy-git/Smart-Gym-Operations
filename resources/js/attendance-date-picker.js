const monthLabel = new Intl.DateTimeFormat('en-US', { month: 'long', year: 'numeric', timeZone: 'UTC' });
const fullDateLabel = new Intl.DateTimeFormat('en-US', { dateStyle: 'full', timeZone: 'UTC' });
const rangeDateLabel = new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric', timeZone: 'UTC' });
const dateFromIso = (date) => new Date(date + 'T00:00:00Z');
const isoDate = (date) => date.toISOString().slice(0, 10);
const earliestDate = '0001-01-01';
const dayOffsets = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };

const addDays = (date, days) => {
    const result = dateFromIso(date);
    result.setUTCDate(result.getUTCDate() + days);
    return isoDate(result);
};

const addMonths = (date, months) => {
    const result = dateFromIso(date.slice(0, 7) + '-01');
    result.setUTCMonth(result.getUTCMonth() + months);
    return isoDate(result);
};

export const initializeAttendanceDatePicker = (root = document) => {
    const trigger = root.querySelector('[data-attendance-date-trigger]');
    const dialog = root.querySelector('#attendance-date-picker');
    const form = root.querySelector('#attendance-date-filter');
    if (!trigger || typeof dialog?.showModal !== 'function' || trigger.dataset.ready) return;

    const startInput = form.elements.namedItem('attendance_from');
    const endInput = form.elements.namedItem('attendance_to');
    const latestDate = endInput.max;
    const monthTitle = dialog.querySelector('#attendance-date-month');
    const dates = dialog.querySelector('[data-date-days]');
    const status = dialog.querySelector('[data-date-status]');
    const previous = dialog.querySelector('[data-date-prev]');
    const next = dialog.querySelector('[data-date-next]');
    const apply = dialog.querySelector('[data-date-apply]');
    let start;
    let end;
    let activeDate;

    const focusDate = () => dates.querySelector('[tabindex="0"]')?.focus({ preventScroll: true });

    const render = () => {
        const first = activeDate.slice(0, 7) + '-01';
        const firstDate = dateFromIso(first);
        const nextMonth = addMonths(first, 1);
        monthTitle.textContent = monthLabel.format(firstDate);
        previous.disabled = first <= earliestDate;
        next.disabled = nextMonth > latestDate;
        apply.disabled = !end;
        status.textContent = end
            ? rangeDateLabel.formatRange(dateFromIso(start), dateFromIso(end))
            : 'Choose an end date for ' + rangeDateLabel.format(dateFromIso(start)) + '.';

        const calendar = document.createDocumentFragment();
        for (let offset = 0; offset < firstDate.getUTCDay(); offset++) {
            const placeholder = document.createElement('span');
            placeholder.setAttribute('aria-hidden', 'true');
            calendar.append(placeholder);
        }
        for (let date = first; date < nextMonth; date = addDays(date, 1)) {
            const button = document.createElement('button');
            const selected = date === start || date === end;
            button.type = 'button';
            button.className = 'admin-date-day';
            button.dataset.date = date;
            button.disabled = date > latestDate;
            button.tabIndex = date === activeDate ? 0 : -1;
            button.textContent = date.slice(-2).replace(/^0/, '');
            button.setAttribute('aria-label', fullDateLabel.format(dateFromIso(date)));
            button.setAttribute('aria-pressed', selected);
            if (date === latestDate) button.setAttribute('aria-current', 'date');
            if (date === start) button.dataset.range = 'start';
            if (end && date > start && date < end) button.dataset.range = 'inside';
            if (date === end) button.dataset.range = date === start ? 'single' : 'end';
            calendar.append(button);
        }
        dates.replaceChildren(calendar);
    };

    const positionDialog = () => {
        const anchor = trigger.getBoundingClientRect();
        const width = dialog.offsetWidth;
        const height = dialog.offsetHeight;
        const below = anchor.bottom + 8;
        const above = anchor.top - height - 8;
        const top = below + height <= window.innerHeight - 12 || above < 12 ? below : above;
        dialog.style.setProperty('--date-picker-left', Math.max(12, Math.min(anchor.right - width, window.innerWidth - width - 12)) + 'px');
        dialog.style.setProperty('--date-picker-top', Math.max(12, Math.min(top, window.innerHeight - height - 12)) + 'px');
    };

    const browseMonth = (offset, button) => {
        activeDate = addMonths(activeDate, offset);
        render();
        positionDialog();
        if (button.disabled) focusDate();
    };

    trigger.addEventListener('click', () => {
        start = startInput.defaultValue;
        end = endInput.defaultValue;
        activeDate = end;
        render();
        dialog.showModal();
        positionDialog();
        focusDate();
    });
    previous.addEventListener('click', () => browseMonth(-1, previous));
    next.addEventListener('click', () => browseMonth(1, next));
    dialog.querySelector('[data-date-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        if (event.target !== dialog) return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) {
            dialog.close();
        }
    });

    dates.addEventListener('click', (event) => {
        const day = event.target.closest('[data-date]');
        if (!day || day.disabled) return;
        activeDate = day.dataset.date;
        if (end) {
            start = activeDate;
            end = null;
        } else {
            [start, end] = [start, activeDate].sort();
        }
        render();
        focusDate();
    });
    dates.addEventListener('keydown', (event) => {
        const day = event.target.closest('[data-date]');
        if (!day || !Object.hasOwn(dayOffsets, event.key)) return;
        event.preventDefault();
        const date = addDays(day.dataset.date, dayOffsets[event.key]);
        if (date < earliestDate || date > latestDate) return;
        activeDate = date;
        render();
        positionDialog();
        focusDate();
    });
    apply.addEventListener('click', () => {
        if (!end) return;
        startInput.value = start;
        endInput.value = end;
        form.requestSubmit();
    });

    trigger.dataset.ready = 'true';
    trigger.hidden = false;
    form.hidden = true;
};
