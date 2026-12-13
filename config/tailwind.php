<?php

return [
    'theme' => [
        'fontFamily' => [
            'sans' => ['ui-sans-serif', 'system=ui']
        ]
    ],
    'content' => [
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
        "./resources/**/*.vue",
    ],
    'theme' => [
        'extend' => [
            'screens' => [
                'mobile' => ['max' => '480px'],
                'tablet' => ['max' => '1023px', 'min' => '481px'],
                'desktop' => ['min' => '1024px'],
            ],
            'colors' => [
                // 'primary' => "#F0E0CB",
                // 'primary-end-gradient' => "#F0E0CB80",
                // 'primary-transparent' => "#F0E0CB30",
                'alpha' => "#ede0cd",
                'primary' => "#145B9D",
                'primary-end-gradient' => "#145B9D80",
                'primary-transparent' => "#145B9D30",
                'secondary' => "#00C0F3",
                'secondary-transparent' => "#00C0F330",
                'primary-dark' => "#042950",
                'primary-soft' => "#145B9D",
                'coklat-tua' => "#89251c",
                'coklat-muda' => "#F0E0CB",
                'coklat-muda-transparent' => "#F0E0CB30",
                'coklat-muda-gradient' => "#F0E0CB70",
            ]
        ]
    ],
];