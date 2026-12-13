// I used AI explanations and suggestions to help with this part: progressive form. Values stay in the same controls when moving backwards.
const careForm = document.querySelector('[data-care-form]');
if (careForm && !document.querySelector('.form-errors')) {
    const steps = [...careForm.querySelectorAll('[data-care-step]')];
    const review = careForm.querySelector('[data-care-review]');
    const panels = [...steps, review];
    const actions = careForm.querySelector('.care-step-actions');
    const back = careForm.querySelector('[data-step-back]');
    const next = careForm.querySelector('[data-step-next]');
    const submit = careForm.querySelector('[data-care-submit]');
    const status = careForm.querySelector('.care-step-status');
    let current = 0;
    const validStep = panel => [...panel.querySelectorAll('input,select,textarea')].every(control => control.reportValidity());
    function show(index, focus = true) {
        current = index;
        panels.forEach((panel, i) => { panel.hidden = i !== index; });
        back.hidden = index === 0;
        next.hidden = index === panels.length - 1;
        submit.hidden = index !== panels.length - 1;
        status.textContent = `Step ${index + 1} of ${panels.length}: ${panels[index].querySelector('legend').textContent.replace(/^\d\. /, '')}`;
        if (index === panels.length - 1) {
            const target = review.querySelector('[data-review-content]');
            target.replaceChildren();
            [...careForm.querySelectorAll('input,select,textarea')].filter(field => !['hidden','file','submit'].includes(field.type) && field.value).forEach(field => {
                const label = careForm.querySelector(`label[for="${field.id}"]`);
                if (!label) return;
                const item = document.createElement('p');
                const title = document.createElement('strong'); title.textContent = `${label.textContent}: `;
                item.append(title, document.createTextNode(field.tagName === 'SELECT' ? field.selectedOptions[0].textContent : field.value));
                target.append(item);
            });
        }
        if (focus) status.focus();
    }
    actions.hidden = false; status.hidden = false;
    next.addEventListener('click', () => { if (validStep(panels[current])) show(current + 1); });
    back.addEventListener('click', () => show(current - 1));
    careForm.addEventListener('submit', event => {
        if (current < panels.length - 1) { event.preventDefault(); if (validStep(panels[current])) show(current + 1); }
    });
    // Handle Enter and validation errors in any previously completed step.
    careForm.addEventListener('invalid', event => {
        const panel = event.target.closest('[data-care-step]');
        const index = panels.indexOf(panel);
        if (index >= 0 && index !== current) show(index);
    }, true);
    show(0, false);
}
