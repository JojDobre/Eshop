{{--
    Responzívne tabuľky: v úzkom priestore (podľa skutočnej šírky tabuľky, nie obrazovky) pridá tabuľke triedu
    admin-compact a bunkám rolu pre kompaktné riadky (pozri resources/css/filament/admin/theme.css):
    názov, podnadpis, suma vpravo, štítky stavov, ostatné údaje s popiskom, fotka a menu akcií.
    Stĺpec môže rolu určiť sám: ->extraCellAttributes(['data-mobile' => 'primary|subtitle|aside|icon|labeled|hidden']).
    Tabuľka s ->extraAttributes(['data-mobile-linked' => true]) má na mobile namiesto menu akcií šípku na detail.
    Ikonovým akciám v riadku doplní bublinku s názvom.
    Pri zoskupenej tabuľke (napr. produkty podľa skladu) označí prvý a posledný riadok skupiny, nadpisu skupiny
    doplní farbu podľa stavu a štítok, ktorý len opakuje názov skupiny, v riadku skryje.
--}}
<script>
    (() => {
        // Do tejto šírky tabuľky (px) sa zobrazí ako zoznam riadkov.
        const COMPACT_WIDTH = 784;
        const MONEY = /\d\s?(€|Kč|zł|Ft|lei|kn|\$|£|CHF|EUR|CZK|PLN|HUF|USD|GBP)(\s|$)|^(€|\$|£)\s?\d/;
        let scheduled = false;

        const textOf = (cell) => (cell.innerText || '').trim();
        const same = (a, b) => a.trim().toLocaleLowerCase() === b.trim().toLocaleLowerCase();
        // Farba nadpisu skupiny podľa bodky skladu v riadku.
        const DOT_TONES = { bad: 'danger', warn: 'warning', ok: 'success' };

        // Farba skupiny: štítok s rovnakým názvom ako skupina, inak farebná bodka stavu v jej riadkoch.
        const toneOf = (rows, title) => {
            for (const row of rows) {
                const badge = [...row.querySelectorAll('.fi-badge')].find((item) => same(item.innerText, title));
                const color = badge && [...badge.classList].find((name) => /^fi-color-/.test(name));

                if (color) return color.replace('fi-color-', '');
            }

            for (const row of rows) {
                const dot = row.querySelector('.admin-dot-bad, .admin-dot-warn, .admin-dot-ok');

                const tone = dot && [...dot.classList].map((name) => name.replace('admin-dot-', '')).find((name) => DOT_TONES[name]);

                if (tone) return DOT_TONES[tone];
            }

            return 'gray';
        };

        const roleOf = (cell, header, group) => {
            const hint = cell.dataset.mobile || header?.dataset.mobile || '';

            if (cell.matches('.fi-ta-selection-cell')) return 'selection';
            if (cell.querySelector(':scope > .fi-ta-actions')) return 'actions';
            // Stĺpec viditeľný až od väčšej obrazovky (->visibleFrom('lg')) sa v úzkom zozname nezobrazí.
            if ([...cell.classList].some((name) => /^\w+:fi-visible$/.test(name))) return 'empty';
            if (/image|avatar/.test(header?.className ?? '')) return cell.querySelector('img') ? 'image' : 'empty';
            if (['subtitle', 'aside', 'icon', 'hidden'].includes(hint)) return hint;

            const hasControl = cell.querySelector('input, button:not(.fi-ta-col), [role=switch], svg, img');

            // Prázdna bunka alebo iba zástupný text („—“, „✓“) sa v riadku nezobrazí.
            if ((textOf(cell) === '' && ! hasControl) || (cell.querySelector('.fi-ta-placeholder') && ! cell.querySelector('.fi-ta-text-item'))) return 'empty';

            // Štítky stavov bez popisku; číslo v štítku (napr. počet produktov) potrebuje popisok.
            const badges = [...cell.querySelectorAll('.fi-badge')];
            if (hint !== 'labeled' && badges.length && badges.every((badge) => ! /^\d+$/.test(badge.innerText.trim()))
                && ! cell.querySelector('.fi-ta-text-item:not(:has(.fi-badge))')) {
                // Štítok, ktorý len opakuje názov skupiny (stav „Nová“ v skupine „Nová“), je zbytočný.
                return group && badges.every((badge) => same(badge.innerText, group)) ? 'empty' : 'badge';
            }

            return 'meta';
        };

        const enhanceRow = (row, headers, labels, primary, group) => {
            const cells = [...row.children];
            // Stĺpec označený ako hlavný (napr. meno zákazníka pri objednávke) má prednosť pred prvým stĺpcom.
            const marked = cells.findIndex((cell) => cell.dataset.mobile === 'primary');
            const main = marked === -1 ? primary : marked;
            const roles = cells.map((cell, i) => i === main ? 'primary' : roleOf(cell, headers[i], group));

            // Suma vpravo: stĺpec označený ako „aside“, inak prvý stĺpec s cenou.
            if (! roles.includes('aside')) {
                const money = cells.findIndex((cell, i) => roles[i] === 'meta' && MONEY.test(textOf(cell)));

                if (money !== -1) roles[money] = 'aside';
            }

            // Jediná akcia v riadku, ktorá vedie tam, kam aj kliknutie na riadok (Zobraziť, Upraviť):
            // namiesto nej šípka vpravo.
            const link = row.querySelector('td a.fi-ta-col[href]')?.getAttribute('href');
            const actionsIndex = roles.indexOf('actions');
            const actions = actionsIndex === -1 ? [] : [...cells[actionsIndex].querySelectorAll('.fi-ta-actions > *')];
            const linkedTable = !! row.closest('[data-mobile-linked]');
            const linked = !! link && (actionsIndex === -1 || linkedTable || (actions.length === 1 && actions[0].getAttribute('href') === link));

            if (linked && actionsIndex !== -1) roles[actionsIndex] = 'empty';
            row.classList.toggle('admin-linked', linked);

            cells.forEach((cell, i) => {
                // Popisok iba pri čísle („Produkty 5“); text, dátum či suma sú zrozumiteľné aj bez neho.
                const numeric = /^\d+([.,]\d+)?$/.test(textOf(cell));
                const hint = cell.dataset.mobile || headers[i]?.dataset.mobile || '';
                cell.dataset.label = numeric || hint === 'labeled' ? (labels[i] ?? '') : '';

                for (const role of ['primary', 'subtitle', 'aside', 'icon', 'badge', 'meta', 'image', 'actions', 'empty']) {
                    cell.classList.toggle('admin-' + role + '-cell', roles[i] === role);
                }
            });

            row.querySelectorAll('.fi-ta-actions .fi-link').forEach((action) => {
                const text = action.querySelector('.fi-link-label')?.innerText.trim();

                if (text && ! action.hasAttribute('title')) {
                    action.setAttribute('title', text);
                }
            });
        };

        const enhance = () => {
            scheduled = false;

            document.querySelectorAll('table.fi-ta-table').forEach((table) => {
                const width = table.parentElement?.clientWidth ?? 0;
                // Obal môže hranicu znížiť (data-compact-width), napr. tabuľka vedľa bočného panela.
                const limit = Number(table.closest('[data-compact-width]')?.dataset.compactWidth ?? COMPACT_WIDTH);
                const compact = width > 0 && width < limit;
                table.classList.toggle('admin-compact', compact);

                const headers = [...table.querySelectorAll(':scope > thead > tr:last-child > th')];
                const labels = headers.map((th) =>
                    th.matches('.fi-ta-selection-cell, .fi-ta-actions-header-cell') ? '' : th.innerText.trim(),
                );
                const primary = headers.findIndex((th, i) => labels[i] !== '' && ! /image|avatar|icon|color/.test(th.className) && th.dataset.mobile !== 'hidden');

                // Riadky rozdelené podľa nadpisov skupín (bez zoskupenia jedna skupina so všetkými riadkami).
                const sections = [];

                table.querySelectorAll(':scope > tbody > tr.fi-ta-row').forEach((row) => {
                    if (row.matches('.fi-ta-group-header-row')) {
                        const heading = row.querySelector('.fi-ta-group-heading');
                        sections.push({ header: row, title: heading ? heading.innerText.trim() : '', rows: [] });

                        return;
                    }

                    if (! sections.length) sections.push({ header: null, title: '', rows: [] });
                    sections.at(-1).rows.push(row);
                });

                sections.forEach(({ header, title, rows }) => {
                    if (header) header.dataset.tone = toneOf(rows, title);

                    rows.forEach((row, index) => {
                        row.classList.toggle('admin-group-first', index === 0);
                        row.classList.toggle('admin-group-last', index === rows.length - 1);
                        enhanceRow(row, headers, labels, primary, title);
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

        // Šírku obrazovky pozná aj server (cookie), napr. kvôli zoskupeniu produktov na telefóne.
        // Ak sa zmenila a zoznam od nej závisí, stránka sa raz načíta znova.
        const rememberViewport = () => {
            const value = window.innerWidth < 640 ? '1' : '0';
            const previous = (document.cookie.match(/(?:^|; )admin_compact=([01])/) || [])[1];

            if (previous === value) return;
            document.cookie = 'admin_compact=' + value + '; path=/; max-age=31536000; SameSite=Lax';

            if (document.querySelector('[data-mobile-group]')) window.location.reload();
        };

        document.addEventListener('DOMContentLoaded', rememberViewport);
        document.addEventListener('livewire:navigated', rememberViewport);
        document.addEventListener('DOMContentLoaded', schedule);
        document.addEventListener('livewire:navigated', schedule);
        window.addEventListener('resize', schedule);
        new MutationObserver(schedule).observe(document.documentElement, { childList: true, subtree: true });
        schedule();
    })();
</script>
