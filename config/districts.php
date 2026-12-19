<?php

/*
| The 64 districts of Bangladesh, for prayer times without GPS. Each entry is
| the district headquarters: Bengali and English name, latitude, longitude.
| Prayer times shift about a minute per 15 km east–west, so headquarters
| coordinates are close enough for the whole district.
*/

return [
    // Dhaka division
    'dhaka' => ['bn' => 'ঢাকা', 'en' => 'Dhaka', 'lat' => 23.8103, 'lng' => 90.4125],
    'gazipur' => ['bn' => 'গাজীপুর', 'en' => 'Gazipur', 'lat' => 23.9999, 'lng' => 90.4203],
    'narayanganj' => ['bn' => 'নারায়ণগঞ্জ', 'en' => 'Narayanganj', 'lat' => 23.6238, 'lng' => 90.5000],
    'narsingdi' => ['bn' => 'নরসিংদী', 'en' => 'Narsingdi', 'lat' => 23.9322, 'lng' => 90.7151],
    'munshiganj' => ['bn' => 'মুন্সীগঞ্জ', 'en' => 'Munshiganj', 'lat' => 23.5422, 'lng' => 90.5305],
    'manikganj' => ['bn' => 'মানিকগঞ্জ', 'en' => 'Manikganj', 'lat' => 23.8617, 'lng' => 90.0003],
    'tangail' => ['bn' => 'টাঙ্গাইল', 'en' => 'Tangail', 'lat' => 24.2513, 'lng' => 89.9167],
    'kishoreganj' => ['bn' => 'কিশোরগঞ্জ', 'en' => 'Kishoreganj', 'lat' => 24.4449, 'lng' => 90.7766],
    'faridpur' => ['bn' => 'ফরিদপুর', 'en' => 'Faridpur', 'lat' => 23.6070, 'lng' => 89.8429],
    'gopalganj' => ['bn' => 'গোপালগঞ্জ', 'en' => 'Gopalganj', 'lat' => 23.0050, 'lng' => 89.8266],
    'madaripur' => ['bn' => 'মাদারীপুর', 'en' => 'Madaripur', 'lat' => 23.1641, 'lng' => 90.1897],
    'rajbari' => ['bn' => 'রাজবাড়ী', 'en' => 'Rajbari', 'lat' => 23.7574, 'lng' => 89.6444],
    'shariatpur' => ['bn' => 'শরীয়তপুর', 'en' => 'Shariatpur', 'lat' => 23.2423, 'lng' => 90.4348],

    // Mymensingh division
    'mymensingh' => ['bn' => 'ময়মনসিংহ', 'en' => 'Mymensingh', 'lat' => 24.7471, 'lng' => 90.4203],
    'jamalpur' => ['bn' => 'জামালপুর', 'en' => 'Jamalpur', 'lat' => 24.9375, 'lng' => 89.9378],
    'netrokona' => ['bn' => 'নেত্রকোণা', 'en' => 'Netrokona', 'lat' => 24.8709, 'lng' => 90.7279],
    'sherpur' => ['bn' => 'শেরপুর', 'en' => 'Sherpur', 'lat' => 25.0205, 'lng' => 90.0153],

    // Chattogram division
    'chattogram' => ['bn' => 'চট্টগ্রাম', 'en' => 'Chattogram', 'lat' => 22.3569, 'lng' => 91.7832],
    'coxsbazar' => ['bn' => 'কক্সবাজার', 'en' => "Cox's Bazar", 'lat' => 21.4272, 'lng' => 92.0058],
    'cumilla' => ['bn' => 'কুমিল্লা', 'en' => 'Cumilla', 'lat' => 23.4607, 'lng' => 91.1809],
    'brahmanbaria' => ['bn' => 'ব্রাহ্মণবাড়িয়া', 'en' => 'Brahmanbaria', 'lat' => 23.9571, 'lng' => 91.1119],
    'chandpur' => ['bn' => 'চাঁদপুর', 'en' => 'Chandpur', 'lat' => 23.2333, 'lng' => 90.6712],
    'feni' => ['bn' => 'ফেনী', 'en' => 'Feni', 'lat' => 23.0159, 'lng' => 91.3976],
    'noakhali' => ['bn' => 'নোয়াখালী', 'en' => 'Noakhali', 'lat' => 22.8696, 'lng' => 91.0995],
    'lakshmipur' => ['bn' => 'লক্ষ্মীপুর', 'en' => 'Lakshmipur', 'lat' => 22.9425, 'lng' => 90.8412],
    'rangamati' => ['bn' => 'রাঙ্গামাটি', 'en' => 'Rangamati', 'lat' => 22.6574, 'lng' => 92.1733],
    'khagrachhari' => ['bn' => 'খাগড়াছড়ি', 'en' => 'Khagrachhari', 'lat' => 23.1193, 'lng' => 91.9847],
    'bandarban' => ['bn' => 'বান্দরবান', 'en' => 'Bandarban', 'lat' => 22.1953, 'lng' => 92.2184],

    // Sylhet division
    'sylhet' => ['bn' => 'সিলেট', 'en' => 'Sylhet', 'lat' => 24.8949, 'lng' => 91.8687],
    'moulvibazar' => ['bn' => 'মৌলভীবাজার', 'en' => 'Moulvibazar', 'lat' => 24.4829, 'lng' => 91.7774],
    'habiganj' => ['bn' => 'হবিগঞ্জ', 'en' => 'Habiganj', 'lat' => 24.3745, 'lng' => 91.4155],
    'sunamganj' => ['bn' => 'সুনামগঞ্জ', 'en' => 'Sunamganj', 'lat' => 25.0715, 'lng' => 91.3992],

    // Rajshahi division
    'rajshahi' => ['bn' => 'রাজশাহী', 'en' => 'Rajshahi', 'lat' => 24.3745, 'lng' => 88.6042],
    'bogura' => ['bn' => 'বগুড়া', 'en' => 'Bogura', 'lat' => 24.8465, 'lng' => 89.3773],
    'joypurhat' => ['bn' => 'জয়পুরহাট', 'en' => 'Joypurhat', 'lat' => 25.0968, 'lng' => 89.0227],
    'naogaon' => ['bn' => 'নওগাঁ', 'en' => 'Naogaon', 'lat' => 24.7936, 'lng' => 88.9318],
    'natore' => ['bn' => 'নাটোর', 'en' => 'Natore', 'lat' => 24.4206, 'lng' => 89.0003],
    'chapainawabganj' => ['bn' => 'চাঁপাইনবাবগঞ্জ', 'en' => 'Chapainawabganj', 'lat' => 24.5965, 'lng' => 88.2775],
    'pabna' => ['bn' => 'পাবনা', 'en' => 'Pabna', 'lat' => 24.0064, 'lng' => 89.2372],
    'sirajganj' => ['bn' => 'সিরাজগঞ্জ', 'en' => 'Sirajganj', 'lat' => 24.4534, 'lng' => 89.7007],

    // Rangpur division
    'rangpur' => ['bn' => 'রংপুর', 'en' => 'Rangpur', 'lat' => 25.7439, 'lng' => 89.2752],
    'dinajpur' => ['bn' => 'দিনাজপুর', 'en' => 'Dinajpur', 'lat' => 25.6217, 'lng' => 88.6355],
    'gaibandha' => ['bn' => 'গাইবান্ধা', 'en' => 'Gaibandha', 'lat' => 25.3288, 'lng' => 89.5286],
    'kurigram' => ['bn' => 'কুড়িগ্রাম', 'en' => 'Kurigram', 'lat' => 25.8054, 'lng' => 89.6362],
    'lalmonirhat' => ['bn' => 'লালমনিরহাট', 'en' => 'Lalmonirhat', 'lat' => 25.9923, 'lng' => 89.2847],
    'nilphamari' => ['bn' => 'নীলফামারী', 'en' => 'Nilphamari', 'lat' => 25.9318, 'lng' => 88.8560],
    'panchagarh' => ['bn' => 'পঞ্চগড়', 'en' => 'Panchagarh', 'lat' => 26.3411, 'lng' => 88.5542],
    'thakurgaon' => ['bn' => 'ঠাকুরগাঁও', 'en' => 'Thakurgaon', 'lat' => 26.0336, 'lng' => 88.4616],

    // Khulna division
    'khulna' => ['bn' => 'খুলনা', 'en' => 'Khulna', 'lat' => 22.8456, 'lng' => 89.5403],
    'bagerhat' => ['bn' => 'বাগেরহাট', 'en' => 'Bagerhat', 'lat' => 22.6602, 'lng' => 89.7895],
    'satkhira' => ['bn' => 'সাতক্ষীরা', 'en' => 'Satkhira', 'lat' => 22.7185, 'lng' => 89.0705],
    'jashore' => ['bn' => 'যশোর', 'en' => 'Jashore', 'lat' => 23.1664, 'lng' => 89.2081],
    'jhenaidah' => ['bn' => 'ঝিনাইদহ', 'en' => 'Jhenaidah', 'lat' => 23.5450, 'lng' => 89.1726],
    'magura' => ['bn' => 'মাগুরা', 'en' => 'Magura', 'lat' => 23.4855, 'lng' => 89.4198],
    'narail' => ['bn' => 'নড়াইল', 'en' => 'Narail', 'lat' => 23.1725, 'lng' => 89.5127],
    'kushtia' => ['bn' => 'কুষ্টিয়া', 'en' => 'Kushtia', 'lat' => 23.9013, 'lng' => 89.1204],
    'chuadanga' => ['bn' => 'চুয়াডাঙ্গা', 'en' => 'Chuadanga', 'lat' => 23.6402, 'lng' => 88.8418],
    'meherpur' => ['bn' => 'মেহেরপুর', 'en' => 'Meherpur', 'lat' => 23.7622, 'lng' => 88.6318],

    // Barishal division
    'barishal' => ['bn' => 'বরিশাল', 'en' => 'Barishal', 'lat' => 22.7010, 'lng' => 90.3535],
    'bhola' => ['bn' => 'ভোলা', 'en' => 'Bhola', 'lat' => 22.6859, 'lng' => 90.6482],
    'patuakhali' => ['bn' => 'পটুয়াখালী', 'en' => 'Patuakhali', 'lat' => 22.3596, 'lng' => 90.3299],
    'pirojpur' => ['bn' => 'পিরোজপুর', 'en' => 'Pirojpur', 'lat' => 22.5841, 'lng' => 89.9720],
    'jhalokati' => ['bn' => 'ঝালকাঠি', 'en' => 'Jhalokati', 'lat' => 22.6406, 'lng' => 90.1987],
    'barguna' => ['bn' => 'বরগুনা', 'en' => 'Barguna', 'lat' => 22.0953, 'lng' => 90.1121],
];
