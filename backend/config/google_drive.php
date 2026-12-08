
<?php

return [
    'enabled' => env('GOOGLE_DRIVE_ENABLED', false),

    'credentials' => env(
        'GOOGLE_DRIVE_CREDENTIALS',
        storage_path('app/private/google/simutu-drive-service-account.json')
    ),

    'impersonate' => env(
        'GOOGLE_DRIVE_IMPERSONATE',
        'simutu-drive@stebi-alrosyid.ac.id'
    ),

    'shared_drive_id' => env(
        'GOOGLE_DRIVE_SHARED_DRIVE_ID',
        '0AOEXay-ujh1XUk9PVA'
    ),

    'root_folder_id' => env('GOOGLE_DRIVE_ROOT_FOLDER_ID'),

    'evaluasi_folder_id' => env('GOOGLE_DRIVE_EVALUASI_FOLDER_ID'),

    'ami_folder_id' => env('GOOGLE_DRIVE_AMI_FOLDER_ID'),

    'quality_improvement_folder_id' => env('GOOGLE_DRIVE_QUALITY_IMPROVEMENT_FOLDER_ID', env('GOOGLE_DRIVE_ROOT_FOLDER_ID', '1_PSJ7Wo5v33BiZWrv5_IrYyMrePnUoQ9')),

    'scope' => env(
        'GOOGLE_DRIVE_SCOPE',
        'https://www.googleapis.com/auth/drive.file'
    ),
];
