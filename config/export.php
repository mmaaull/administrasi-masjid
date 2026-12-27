<?php

return [
    // PDF and XLSX render in process memory; require a narrower filter above this size.
    'max_rows' => (int) env('EXPORT_MAX_ROWS', 5000),
];
