<?php
require_once __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

respond([
    'success' => true,
    'sdg_options' => [
        1 => 'No Poverty',
        2 => 'Zero Hunger',
        3 => 'Good Health and Well-being',
        4 => 'Quality Education',
        5 => 'Gender Equality',
        6 => 'Clean Water and Sanitation',
        7 => 'Affordable and Clean Energy',
        8 => 'Decent Work and Economic Growth',
        9 => 'Industry, Innovation and Infrastructure',
        10 => 'Reduced Inequalities',
        11 => 'Sustainable Cities and Communities',
        12 => 'Responsible Consumption and Production',
        13 => 'Climate Action',
        14 => 'Life Below Water',
        15 => 'Life on Land',
        16 => 'Peace, Justice and Strong Institutions',
        17 => 'Partnerships for the Goals',
    ],
    'reaction_options' => ['love', 'like', 'dislike', 'insightful', 'wow'],
    'post_types' => ['news', 'event', 'announcement', 'advisory', 'achievement', 'activity'],
    'visibility_options' => ['public', 'private'],
    'year_levels' => ['Grade 11', 'Grade 12', '1st Year', '2nd Year', '3rd Year', '4th Year'],
]);
