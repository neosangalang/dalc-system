activeStudentId: @js((string) $activeChild?->id), switchingStudent: false, studentStatus: '',
async switchStudent(event) {
    const link = event.target.closest('a[data-student-option]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    if (!event.currentTarget.querySelector('[data-active-student]')?.contains(link)) return;

    const url = new URL(link.href);
    if (url.origin !== location.origin) return;
    event.preventDefault();
    if (this.switchingStudent) return;

    const picker = link.closest('details');
    picker.open = false;
    picker.querySelector('summary').focus({ preventScroll: true });
    const studentId = link.dataset.studentOption;
    if (studentId === this.activeStudentId) return;

    this.switchingStudent = true;
    this.studentStatus = 'Changing student.';
    try {
        const response = await fetch(url, { cache: 'no-store' });
        if (!response.ok || response.redirected) throw new Error('Student page unavailable');

        const page = document.createElement('template');
        page.innerHTML = await response.text();
        const selection = page.content.querySelector('[data-active-student]');
        const panel = this.$refs.studentContent;
        const nextPanel = panel && page.content.getElementById(panel.id);
        const fields = Array.from(document.querySelectorAll('[data-student-summary]'))
            .filter(current => !panel?.contains(current))
            .map(current => [current, page.content.querySelector(`[data-student-summary='${current.dataset.studentSummary}']`)]);
        if (selection?.dataset.activeStudent !== studentId || (panel && !nextPanel) || fields.some(([, next]) => !next)) {
            throw new Error('Student page incomplete');
        }

        if (!panel || !/^#(?:goal|report)-/.test(location.hash)) url.hash = location.hash;
        history.replaceState(history.state, '', url);
        if (panel) this.replaceStudentContent(panel, nextPanel);
        for (const [current, next] of fields) {
            if (current.textContent !== next.textContent) current.textContent = next.textContent;
            if (current.hidden !== next.hidden) current.hidden = next.hidden;
            if (next.hasAttribute('title')) current.title = next.title;
        }
        this.activeStudentId = studentId;
        this.studentStatus = 'Now viewing ' + selection.querySelector('.guardian-student-name').textContent.trim() + '.';
    } catch {
        location.assign(link.href);
    } finally {
        this.switchingStudent = false;
    }
},
replaceStudentContent(panel, nextPanel) {
    this.resetStudentView?.();
    const editors = window.activeQuillInstances ?? {};
    for (const editor of panel.querySelectorAll('[id^=editor-]')) delete editors[editor.id];
    panel.replaceChildren(...nextPanel.childNodes);
    this.$nextTick(() => window.initQuillEditors?.());
},
