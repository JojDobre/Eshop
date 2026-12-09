{{--
    Responzívne tabuľky: v úzkom priestore (podľa skutočnej šírky tabuľky, nie obrazovky) pridá tabuľke triedu
    admin-compact a bunkám rolu pre kompaktné riadky (pozri resources/css/filament/admin/theme.css):
    názov, podnadpis, suma vpravo, štítky stavov, ostatné údaje s popiskom, fotka a menu akcií.
    Stĺpec môže rolu určiť sám: ->extraCellAttributes(['data-mobile' => 'subtitle|aside|labeled|hidden']).
    Ikonovým akciám v riadku doplní bublinku s názvom.
--}}
<script>
    (() => {
        // Do tejto šírky tabuľky (px) sa zobrazí ako zoznam riadkov.
        const COMPACT_WIDTH = 784;
        const MONEY = /\d\s?(€|Kč|zł|Ft|lei|kn|\$|£|CHF|EUR|CZK|PLN|HUF|USD|GBP)(\s|$)|^(€|\$|£)\s?\d/;
        let scheduled = false;

        const textOf = (cell) => (cell.innerText || '').trim();

        const roleOf = (cell, header, label) => {
            const hint = cell.dataset.mobile || header?.dataset.mobile || '';

            if (cell.matches('.fi-ta-selection-cell')) return 'selection';
            if (cell.querySelector(':scope > .fi-ta-actions')) return 'actions';
            if (/image|avatar/.test(header?.className ?? '')) return cell.querySelector('img') ? 'image' : 'empty';
            if (['subtitle', 'aside', 'hidden'].includes(hint)) return hint;

            const hasControl = cell.querySelector('input, button:not(.fi-ta-col), [role=switch], svg, img');

            // Prázdna bunka alebo iba zástupný text („—“, „✓“) sa v riadku nezobrazí.
            if ((textOf(cell) === '' && ! hasControl) || (cell.querySelector('.fi-ta-placeholder') && ! cell.querySelector('.fi-ta-text-item'))) return 'empty';

            // Štítky stavov bez popisku; číslo v štítku (napr. počet produktov) potrebuje popisok.
            const badges = [...cell.querySelectorAll('.fi-badge')];
            if (hint !== 'labeled' && badges.length && badges.every((badge) => ! /^\d+$/.test(badge.innerText.trim()))
                && ! cell.querySelector('.fi-ta-text-item:not(:has(.fi-badge))')) return 'badge';

            return 'meta';
        };

        const enhance = () => {
            scheduled = false;

            document.querySelectorAll('table.fi-ta-table').forEach((table) => {
                const width = table.parentElement?.clientWidth ?? 0;
                const compact = width > 0 && width < COMPACT_WIDTH;
                table.classList.toggle('admin-compact', compact);

                const headers = [...table.querySelectorAll(':scope > thead > tr:last-child > th')];
                const labels = headers.map((th) =>
                    th.matches('.fi-ta-selection-cell, .fi-ta-actions-header-cell') ? '' : th.innerText.trim(),
                );
                const primary = headers.findIndex((th, i) => labels[i] !== '' && ! /image|avatar|icon|color/.test(th.className) && th.dataset.mobile !== 'hidden');

                table.querySelectorAll(':scope > tbody > tr.fi-ta-row').forEach((row) => {
                    const cells = [...row.children];
                    const roles = cells.map((cell, i) => i === primary ? 'primary' : roleOf(cell, headers[i], labels[i]));

                    // Suma vpravo: stĺpec označený ako „aside“, inak prvý stĺpec s cenou.
                    if (! roles.includes('aside')) {
                        const money = cells.findIndex((cell, i) => roles[i] === 'meta' && MONEY.test(textOf(cell)));

                        if (money !== -1) roles[money] = 'aside';
                    }

                    cells.forEach((cell, i) => {
                        cell.dataset.label = labels[i] ?? '';

                        for (const role of ['primary', 'subtitle', 'aside', 'badge', 'meta', 'image', 'actions', 'empty']) {
                            cell.classList.toggle('admin-' + role + '-cell', roles[i] === role);
                        }
                    });

                    row.querySelectorAll('.fi-ta-actions .fi-link').forEach((action) => {
                        const text = action.querySelector('.fi-link-label')?.innerText.trim();

                        if (text && ! action.hasAttribute('title')) {
                            action.setAttribute('title', text);
                        }
                    });
                });
            });
        };

        const schedule = () => {
            if (! scheduled) {
                scheduled = true;
                requestAnimationFrame(enhance);
            }
        };

        document.addEventListener('DOMContentLoaded', schedule);
        document.addEventListener('livewire:navigated', schedule);
        window.addEventListener('resize', schedule);
        new MutationObserver(schedule).observe(document.documentElement, { childList: true, subtree: true });
        schedule();
    })();
</script>
