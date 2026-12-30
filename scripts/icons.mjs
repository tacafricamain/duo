// Copies the icons listed here from Material Symbols into the package:   npm run icons
// Writes resources/icons/core.php (the drawings) and src/Support/Symbol.php (the names, for autocompletion).

import { readFileSync, writeFileSync } from 'node:fs';

const names = `
account_balance account_balance_wallet account_circle add add_circle admin_panel_settings analytics apartment apps
archive arrow_back arrow_downward arrow_drop_down arrow_forward arrow_upward article assignment attach_file badge
bar_chart bed block bloodtype bolt bookmark build cake calendar_month calendar_today call campaign cancel category chat check
check_circle chevron_left chevron_right close cloud_upload code computer content_copy credit_card dark_mode dashboard database
delete description directions_run domain done_all download drag_indicator edit edit_calendar edit_note edit_square error event
event_available event_busy favorite filter_list flag folder_open forum grid_view group groups
health_and_safety height help history home hourglass_empty image inbox info inventory_2 key keyboard_arrow_down keyboard_arrow_up keyboard_double_arrow_left
keyboard_double_arrow_right language library_books light_mode link list location_on lock login logout mail manage_accounts map
medication menu menu_open mic monitor_heart monitor_weight monitoring more_horiz more_vert music_note notifications
nutrition open_in_new palette payments person person_add photo_camera pie_chart play_arrow print priority_high
progress_activity public keep qr_code receipt_long refresh remove restart_alt save schedule school search
search_off send sentiment_satisfied settings share shield shopping_cart mobile sort star stethoscope storefront sync
select_all splitscreen swap_vert table_rows task_alt thermostat thumb_up timer touch_app translate trending_down trending_flat trending_up tune undo unfold_more upload
verified_user videocam view_column visibility visibility_off warning water_drop wifi work
`.trim().split(/\s+/);

// Solid versions, for the current page in navigation.
const filled = `
account_circle analytics apps article calendar_month campaign category chat check_circle credit_card dashboard description
error event favorite folder_open forum group groups health_and_safety home info inventory_2 library_books mail
monitor_heart notifications payments person receipt_long schedule school settings shopping_cart star storefront warning work
`.trim().split(/\s+/).map((name) => `${name}-fill`);

const drawing = (name) => {
    const svg = readFileSync(`node_modules/@material-symbols/svg-400/outlined/${name}.svg`, 'utf8');
    const [, path] = svg.match(/^<svg [^>]*viewBox="0 -960 960 960"><path d="([^"]+)"\/><\/svg>\s*$/) ?? [];

    if (!path) throw new Error(`${name} isn't a single path.`);

    return path;
};

const studly = (name) => name.split(/[_-]/).map((part) => part[0].toUpperCase() + part.slice(1)).join('');
const all = [...new Set([...names, ...filled])].sort();

writeFileSync('resources/icons/core.php', `<?php

// Material Symbols by Google, Apache-2.0 (see LICENSE beside this file). Written by scripts/icons.mjs.

return [
${all.map((name) => `    '${name}' => '${drawing(name)}',`).join('\n')}
];
`);

writeFileSync('src/Support/Symbol.php', `<?php

declare(strict_types=1);

namespace Duo\\Support;

/** The icons that come with Duo. Written by scripts/icons.mjs. */
enum Symbol: string
{
${all.map((name) => `    case ${studly(name)} = '${name}';`).join('\n')}
}
`);

console.log(`${all.length} icons`);
