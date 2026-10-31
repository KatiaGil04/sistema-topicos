(function () {
    const fields = ['driver_id', 'assistant_one_id', 'assistant_two_id'];
    const duplicateMessage = 'El conductor y los ayudantes deben ser personas diferentes.';

    function init(form, feedback) {
        const selects = fields.map((field) => form.elements[field]);

        function refresh() {
            const selected = selects.map((select) => select.value).filter(Boolean);
            const hasDuplicate = selected.length !== new Set(selected).size;

            selects.forEach((select) => {
                const search = form.querySelector(`[data-select="${select.id}"]`);
                const term = search?.value.trim().toLocaleLowerCase('es') || '';
                const repeated = select.value && selects.some((other) => other !== select && other.value === select.value);

                select.setCustomValidity(repeated ? duplicateMessage : '');
                Array.from(select.options).forEach((option) => {
                    if (!option.value) return;
                    const usedElsewhere = selects.some((other) => other !== select && other.value === option.value);
                    option.disabled = usedElsewhere && option.value !== select.value;
                    option.hidden = option.value !== select.value && (usedElsewhere || (term && !option.textContent.toLocaleLowerCase('es').includes(term)));
                });
            });

            feedback.hidden = !hasDuplicate;
            feedback.textContent = hasDuplicate ? duplicateMessage : '';

            return !hasDuplicate;
        }

        selects.forEach((select) => select.addEventListener('change', refresh));
        form.querySelectorAll('[data-select]').forEach((search) => search.addEventListener('input', refresh));
        form.addEventListener('submit', (event) => {
            if (!refresh()) {
                event.preventDefault();
                form.reportValidity();
            }
        });

        refresh();

        return { refresh };
    }

    window.AdminCrewSelection = { init };
})();
