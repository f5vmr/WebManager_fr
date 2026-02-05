<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
/* talkgroup / number alias database */
$tgdb_array = [
    '0'     => 'Idle',
    '91'   => 'FM Worldwide',
    '208' => 'France National',
    '2080'   => 'FM bavardage général',
    '2081' => 'France Île-de-France',
    '2082' => 'France Nord-Ouest',
    '2083'  => 'France Nord-Est',
    '2084'   => 'France Sud-Est',
    '2085'   => 'France Sud-Ouest',
    '2086'   => 'France Centre',
    '2087'   => 'France Ouest',
    '2088'   => 'France Est',  
    '2089'  => 'FM - Assistance Technique',
    '2585' => 'Rochester Hampton ASL',
    '9050'  => 'USA East Coast Net - ASL',
    '43136' => 'Ham Radio 2.0',
    '53573' => 'NorthWest Allstar Group',
    '47920' => 'Online Amateur Radio Community',
    '49562' => 'USA Boredom Net - ASL',
    '2585' => 'USA Rochester Hampton Net - ASL',
    'Any TG'   => 'can be used anywhere even if unlisted',
    ];
?>

