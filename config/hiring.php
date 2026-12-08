<?php

return [

    // Resume upload limits.
    'resume_max_kilobytes' => 5 * 1024,

    'resume_max_pages' => 5,

    // Only this many characters of resume text are sent to the model.
    'resume_max_characters' => 15000,

    // Rate limits, per minute.
    'applications_per_minute' => 5,

    'scoring_requests_per_minute' => 30,

];
