<?php

declare(strict_types=1);

namespace Duo\Tables;

/** How a table is divided into pages. */
enum PageMode: string
{
    /** "1–25 of 340", with a button for each page. Counts all records. */
    case Numbered = 'numbered';

    /** Only previous and next. Saves counting them, which is slow for a very long table. */
    case Simple = 'simple';

    /** Previous and next, and just as fast on the last page as on the first. For millions of records. */
    case Cursor = 'cursor';

    /** Everything on one page. */
    case None = 'none';
}
