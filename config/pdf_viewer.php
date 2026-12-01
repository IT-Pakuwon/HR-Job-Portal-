<?php

return [
    // PDF links that start with one of these open in the in-app viewer (/pdf-viewer).
    // The server only ever fetches from these addresses, so add a bucket here
    // before expecting its files to use the viewer.
    'sources' => [
        'https://storage.googleapis.com/' . env('GCS_BUCKET', 'pkwjkt-attachment') . '/',
        'https://vendorportal-attachment.s3.ap-southeast-1.amazonaws.com/',
        'https://s3-ap-southeast-1.amazonaws.com/vendorportal-attachment/',
    ],
];
