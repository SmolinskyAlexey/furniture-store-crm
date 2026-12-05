<?php

// ALTER TABLE  `contact_person_notifications` DROP owner_id;  

$paths = [
    __DIR__ .'/assets/css/minified/*.css',
    __DIR__ .'/assets/js/minified/*.js',
];

echo '<pre>';

echo ' ini_get("session.save_handler") - '.ini_get('session.save_handler');
echo '<br>';
echo  ' ini_get("session.save_path") - '.ini_get('session.save_path');
echo '<br>';
echo '<br>';


foreach ($paths as $pattern) {
    
	$files = glob($pattern);

    foreach ($files as $file) {
        if (is_file($file)) {
            if (unlink($file)) {
                echo "Deleted: $file\n";
            }
			else {
                echo "Failed to delete: $file\n";
            }
        }
    }
	
}

echo "Done.\n";





