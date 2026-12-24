<?php

return [

    /*
    |--------------------------------------------------------------------------
    | IMS behaviour switches
    |--------------------------------------------------------------------------
    | docs/architecture.md: students come from the Job Portal and the Admin
    | creates/manages internship records. These flags keep the older self-service
    | flows available for local/demo use but OFF by default.
    */

    // May a student register their own placement from /internship ?
    'student_can_register_internship' => (bool) env('IMS_STUDENT_REGISTER_INTERNSHIP', false),

    // Is the public /register page (external, non-Job-Portal students) open?
    'allow_public_registration' => (bool) env('IMS_ALLOW_PUBLIC_REGISTRATION', false),

    // Weekly-report requirement is derived from internship dates unless total_weeks is set.
    'documents_max_kb' => (int) env('IMS_DOCUMENT_MAX_KB', 10240),
];
