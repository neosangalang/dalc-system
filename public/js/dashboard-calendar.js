document.addEventListener('alpine:init', () => {
    const monthFormat = new Intl.DateTimeFormat('en-US', { month: 'long', year: 'numeric', timeZone: 'UTC' });
    const selectedFormat = new Intl.DateTimeFormat('en-US', { dateStyle: 'medium', timeZone: 'UTC' });
    const dayFormat = new Intl.DateTimeFormat('en-US', { dateStyle: 'full', timeZone: 'UTC' });

    const dateKey = (date) => date.toISOString().slice(0, 10);
    const weekOffset = (date) => (date.getUTCDay() + 6) % 7;

    Alpine.data('dashboardCalendar', (today, terms) => ({
        today,
        selectedDate: today,
        focusedDate: today,
        focusPending: false,

        get monthLabel() {
            return monthFormat.format(new Date(this.focusedDate));
        },

        get selectedLabel() {
            return selectedFormat.format(new Date(this.selectedDate));
        },

        get selectedTerm() {
            return terms.find(({ start, end }) => start <= this.selectedDate && this.selectedDate <= end);
        },

        get weeks() {
            const focused = new Date(this.focusedDate);
            const year = focused.getUTCFullYear();
            const month = focused.getUTCMonth();
            const monthStart = new Date(Date.UTC(year, month, 1));
            const slots = Array(weekOffset(monthStart)).fill(null);
            for (let date = monthStart; date.getUTCMonth() === month; date.setUTCDate(date.getUTCDate() + 1)) {
                slots.push({ key: dateKey(date), day: date.getUTCDate(), label: dayFormat.format(date) });
            }
            while (slots.length < 42) {
                slots.push(null);
            }

            const weeks = [];
            for (let index = 0; index < slots.length; index += 7) {
                weeks.push(slots.slice(index, index + 7));
            }
            return weeks;
        },

        selectDate(date) {
            this.selectedDate = date;
            this.focusedDate = date;
            this.focusPending = false;
        },

        animateMonth(label, month) {
            const previousMonth = label.dataset.month;
            label.dataset.month = month;
            if (!previousMonth || previousMonth === month || !label.animate) {
                return;
            }

            label.getAnimations().forEach(animation => animation.cancel());
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }

            const offset = month > previousMonth ? 4 : -4;
            label.animate([
                { transform: `translateX(${offset}px)` },
                { transform: 'translateX(0)' },
            ], { duration: 150, easing: 'ease-out' });
        },

        goToToday() {
            this.selectDate(this.today);
            this.focusPending = true;
        },

        changeMonth(offset) {
            const focused = new Date(this.focusedDate);
            const year = focused.getUTCFullYear();
            const month = focused.getUTCMonth() + offset;
            const lastDay = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
            this.focusedDate = dateKey(new Date(Date.UTC(year, month, Math.min(focused.getUTCDate(), lastDay))));
            this.focusPending = false;
        },

        handleDayKey(event) {
            const focused = new Date(this.focusedDate);
            const offset = {
                ArrowLeft: -1,
                ArrowRight: 1,
                ArrowUp: -7,
                ArrowDown: 7,
                Home: -weekOffset(focused),
                End: 6 - weekOffset(focused),
            }[event.key];

            if (offset !== undefined) {
                focused.setUTCDate(focused.getUTCDate() + offset);
                this.focusedDate = dateKey(focused);
            } else if (event.key === 'PageUp' || event.key === 'PageDown') {
                this.changeMonth(event.key === 'PageUp' ? -1 : 1);
            } else {
                return;
            }

            event.preventDefault();
            this.focusPending = true;
        },

        focusDay(button) {
            this.$nextTick(() => {
                if (this.focusPending && button.isConnected && button.dataset.calendarDate === this.focusedDate) {
                    button.focus();
                    this.focusPending = false;
                }
            });
        },
    }));
});
