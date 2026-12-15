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
];
