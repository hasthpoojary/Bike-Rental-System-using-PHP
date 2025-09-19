<?php
// Create bikes directory if it doesn't exist
$bikes_dir = __DIR__ . '/../assets/images/bikes';
if (!file_exists($bikes_dir)) {
    mkdir($bikes_dir, 0777, true);
}

// Sample bike images URLs
$bike_images = [
    'trek_xcaliber.jpg' => 'https://trek.scene7.com/is/image/TrekBicycleProducts/XCaliber8_22_35085_A_Primary?$responsive-pjpg$&cache=on,on&wid=1920&hei=1440',
    'giant_talon.jpg' => 'https://www.giant-bicycles.com/_generated/_generated_uk/bikes/models/images/2023/Talon-2-Color-A.jpg',
    'specialized_rockhopper.jpg' => 'https://www.specialized.com/us/en/rockhopper-sport-29/p/197346',
    'trek_domane.jpg' => 'https://trek.scene7.com/is/image/TrekBicycleProducts/DomaneAL2_22_35086_A_Primary?$responsive-pjpg$&cache=on,on&wid=1920&hei=1440',
    'giant_contend.jpg' => 'https://www.giant-bicycles.com/_generated/_generated_uk/bikes/models/images/2023/Contend-3-Color-A.jpg',
    'specialized_allez.jpg' => 'https://www.specialized.com/us/en/allez/p/197346',
    'trek_fx.jpg' => 'https://trek.scene7.com/is/image/TrekBicycleProducts/FX2_22_35087_A_Primary?$responsive-pjpg$&cache=on,on&wid=1920&hei=1440',
    'giant_escape.jpg' => 'https://www.giant-bicycles.com/_generated/_generated_uk/bikes/models/images/2023/Escape-2-Color-A.jpg',
    'specialized_sirrus.jpg' => 'https://www.specialized.com/us/en/sirrus-2-0/p/197346',
    'trek_verve.jpg' => 'https://trek.scene7.com/is/image/TrekBicycleProducts/VervePlus2_22_35088_A_Primary?$responsive-pjpg$&cache=on,on&wid=1920&hei=1440',
    'giant_explore.jpg' => 'https://www.giant-bicycles.com/_generated/_generated_uk/bikes/models/images/2023/Explore-Eplus-2-Color-A.jpg',
    'specialized_vado.jpg' => 'https://www.specialized.com/us/en/turbo-vado-4-0/p/197346',
    'trek_precaliber.jpg' => 'https://trek.scene7.com/is/image/TrekBicycleProducts/Precaliber20_22_35089_A_Primary?$responsive-pjpg$&cache=on,on&wid=1920&hei=1440',
    'giant_xtc.jpg' => 'https://www.giant-bicycles.com/_generated/_generated_uk/bikes/models/images/2023/XTC-Junior-24-Color-A.jpg',
    'specialized_riprock.jpg' => 'https://www.specialized.com/us/en/riprock-20/p/197346'
];

// Download each image
foreach ($bike_images as $filename => $url) {
    $filepath = $bikes_dir . '/' . $filename;
    
    // Skip if file already exists
    if (file_exists($filepath)) {
        echo "Skipping {$filename} - already exists\n";
        continue;
    }
    
    // Download image
    $image_data = @file_get_contents($url);
    if ($image_data === false) {
        echo "Failed to download {$filename}\n";
        continue;
    }
    
    // Save image
    if (file_put_contents($filepath, $image_data)) {
        echo "Downloaded {$filename}\n";
    } else {
        echo "Failed to save {$filename}\n";
    }
    
    // Add a small delay to avoid overwhelming the servers
    sleep(1);
}

echo "Image download complete!\n"; 