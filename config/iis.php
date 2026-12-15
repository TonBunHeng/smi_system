<?php

return [
    /*
    | Institutional time zone. Dates and times are stored in UTC and shown,
    | compared and grouped by calendar day in this zone.
    */
    'timezone' => env('IIS_TIMEZONE', 'Asia/Phnom_Penh'),

    /* Display formats for dates and date-times. */
    'date_format' => env('IIS_DATE_FORMAT', 'd/m/Y'),
    'datetime_format' => env('IIS_DATETIME_FORMAT', 'd/m/Y H:i'),

    /* Final result: the minimum grade (out of 100) to pass, and the letter bands from highest to lowest. */
    'pass_mark' => (float) env('IIS_PASS_MARK', 50),
    'grades' => ['A' => 85, 'B' => 70, 'C' => 60, 'D' => 50, 'F' => 0],
];
