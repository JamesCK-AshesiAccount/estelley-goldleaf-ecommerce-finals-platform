// I used AI explanations and suggestions to help with this part: estimate preview. The server recalculates and saves its own amount.
const estimate = document.querySelector('[data-care-estimate]');
if (estimate) {
    const form = estimate.closest('form');
    const rates = JSON.parse(estimate.dataset.rates);
    const output = estimate.querySelector('[data-estimate-result]');
    const count = form.elements.visit_count;
    const money = new Intl.NumberFormat('en-GH', { style: 'currency', currency: 'GHS' });
    function updateEstimate() {
        const arrangement = form.elements.arrangement.value;
        if (arrangement === 'visit') count.value = '1';
        count.readOnly = arrangement === 'visit';
        const visits = Number(count.value);
        const service = form.elements.service_id.value;
        const rate = rates[service]?.[form.elements.tier.value];
        if (!rate || !Number.isInteger(visits) || visits < 1 || visits > 366) {
            output.textContent = 'Select a priced service and enter between 1 and 366 visits to calculate your estimate.';
            return;
        }
        const period = arrangement === 'weekly' ? ' per week' : arrangement === 'monthly' ? ' per month' : ' for this arrangement';
        output.textContent = `${money.format(rate * visits / 100)}${period} — ${visits} visit(s) × ${money.format(rate / 100)}. Subject to review.`;
    }
    form.addEventListener('input', updateEstimate);
    form.addEventListener('change', updateEstimate);
    updateEstimate();
}
