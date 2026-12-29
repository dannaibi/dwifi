<?php

namespace App\Support;

/**
 * Lightweight translations for the customer captive portal (English, Pidgin, Yoruba, Hausa, Igbo).
 * Missing keys fall back to English.
 */
final class PortalLang
{
    public const LANGUAGES = [
        'en' => 'English',
        'pcm' => 'Pidgin',
        'yo' => 'Yorùbá',
        'ha' => 'Hausa',
        'ig' => 'Igbo',
    ];

    private const T = [
        'en' => [
            'tab_voucher' => 'Enter Voucher', 'tab_buy' => 'Buy Package',
            'connect_title' => 'Connect with Voucher', 'connect_sub' => 'Enter your ticket username & PIN to get online instantly.',
            'voucher_code' => 'Voucher Code / Username', 'voucher_pin' => 'Voucher PIN / Password', 'connect_btn' => 'Connect to Internet',
            'check_title' => 'Check Voucher Status / Expiry', 'check_btn' => 'Check', 'choose_pkg' => 'Choose a Wi-Fi Package',
            'popular' => 'Popular', 'phone' => 'Phone number (required)', 'email' => 'Email (optional receipt)',
            'pay_online' => 'Pay Online', 'transfer' => 'Transfer', 'speed_test' => 'Test my speed',
            'staff' => 'Staff member?', 'staff_link' => 'Open Admin / Cashier Console', 'support' => 'Support',
            'welcome' => 'Welcome to', 'authenticated' => 'AUTHENTICATED', 'enjoy' => 'You are online. Enjoy!',
        ],
        'pcm' => [
            'tab_voucher' => 'Put Voucher', 'tab_buy' => 'Buy Data',
            'connect_title' => 'Connect with Voucher', 'connect_sub' => 'Put your voucher code and PIN make you start browse sharp sharp.',
            'voucher_code' => 'Voucher Code', 'voucher_pin' => 'Voucher PIN', 'connect_btn' => 'Connect Me',
            'check_title' => 'Check how your voucher dey', 'check_btn' => 'Check', 'choose_pkg' => 'Choose Wi-Fi Plan',
            'popular' => 'Dem like am', 'phone' => 'Phone number (must)', 'email' => 'Email (if you want receipt)',
            'pay_online' => 'Pay Online', 'transfer' => 'Transfer', 'speed_test' => 'Test my speed',
            'staff' => 'You be staff?', 'staff_link' => 'Enter Admin / Cashier', 'support' => 'Help',
            'welcome' => 'Welcome to', 'authenticated' => 'YOU DON CONNECT', 'enjoy' => 'You dey online. Enjoy!',
        ],
        'yo' => [
            'tab_voucher' => 'Fi Fáòṣà Sí', 'tab_buy' => 'Ra Ìpèsè',
            'connect_title' => 'Sopọ̀ pẹ̀lú Fáòṣà', 'connect_sub' => 'Tẹ kóòdù àti PIN rẹ láti lọ sórí íńtánẹ́ẹ̀tì.',
            'voucher_code' => 'Kóòdù Fáòṣà', 'voucher_pin' => 'PIN Fáòṣà', 'connect_btn' => 'Sopọ̀ Sí Íńtánẹ́ẹ̀tì',
            'check_title' => 'Ṣàyẹ̀wò Fáòṣà', 'check_btn' => 'Ṣàyẹ̀wò', 'choose_pkg' => 'Yan Ìpèsè Wi-Fi',
            'popular' => 'Gbajúmọ̀', 'phone' => 'Nọ́ńbà fóònù (pàtàkì)', 'email' => 'Ímeèlì (àṣàyàn)',
            'pay_online' => 'Sanwó Lórí Íńtánẹ́ẹ̀tì', 'transfer' => 'Gbé Owó', 'speed_test' => 'Dán Iyára Wò',
            'staff' => 'Òṣìṣẹ́ ni ọ́?', 'staff_link' => 'Ṣí Ibi Ìṣàkóso', 'support' => 'Ìrànlọ́wọ́',
            'welcome' => 'Káàbọ̀ sí', 'authenticated' => 'O TI SOPỌ̀', 'enjoy' => 'O ti wà lórí íńtánẹ́ẹ̀tì. Gbádùn!',
        ],
        'ha' => [
            'tab_voucher' => 'Shigar da Voucher', 'tab_buy' => 'Sayi Kunshin',
            'connect_title' => 'Haɗa da Voucher', 'connect_sub' => 'Shigar da lambar voucher da PIN ɗinka don shiga intanet.',
            'voucher_code' => 'Lambar Voucher', 'voucher_pin' => 'PIN ɗin Voucher', 'connect_btn' => 'Haɗa da Intanet',
            'check_title' => 'Duba Matsayin Voucher', 'check_btn' => 'Duba', 'choose_pkg' => 'Zaɓi Kunshin Wi-Fi',
            'popular' => 'Mafi Shahara', 'phone' => 'Lambar waya (wajibi)', 'email' => 'Imel (zaɓi)',
            'pay_online' => 'Biya ta Intanet', 'transfer' => 'Canja Kuɗi', 'speed_test' => 'Gwada Gudu',
            'staff' => 'Ma\'aikaci ne?', 'staff_link' => 'Buɗe Na\'urar Gudanarwa', 'support' => 'Taimako',
            'welcome' => 'Barka da zuwa', 'authenticated' => 'AN HAƊA', 'enjoy' => 'Kana kan intanet. Ka ji daɗi!',
        ],
        'ig' => [
            'tab_voucher' => 'Tinye Voucher', 'tab_buy' => 'Zụta Ngwugwu',
            'connect_title' => 'Jikọọ na Voucher', 'connect_sub' => 'Tinye koodu voucher na PIN gị ka ị banye n\'ịntanet.',
            'voucher_code' => 'Koodu Voucher', 'voucher_pin' => 'PIN Voucher', 'connect_btn' => 'Jikọọ na Ịntanet',
            'check_title' => 'Lelee Voucher', 'check_btn' => 'Lelee', 'choose_pkg' => 'Họrọ Ngwugwu Wi-Fi',
            'popular' => 'Ama Ama', 'phone' => 'Nọmba ekwentị (dị mkpa)', 'email' => 'Imeel (nhọrọ)',
            'pay_online' => 'Kwụọ Ụgwọ n\'Ịntanet', 'transfer' => 'Bufee Ego', 'speed_test' => 'Nwalee Ọsọ',
            'staff' => 'Onye ọrụ?', 'staff_link' => 'Mepee Nchịkwa', 'support' => 'Enyemaka',
            'welcome' => 'Nnọọ na', 'authenticated' => 'EJIKỌỌLA', 'enjoy' => 'Ị nọ n\'ịntanet. Nwee mmasị!',
        ],
    ];

    public static function current(): string
    {
        $code = session('portal_lang', 'en');

        return array_key_exists($code, self::LANGUAGES) ? $code : 'en';
    }

    public static function t(string $key): string
    {
        return self::T[self::current()][$key] ?? self::T['en'][$key] ?? $key;
    }
}
