<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;
use yii\helpers\Html;

$items = [
    [
        'label' => 'Home',
        'url' => ['/site/index'],
    ],
];

?>
<header id="header">
    <?php NavBar::begin(
        [
            'brandImage' => '@web/images/ICONO-CCGS.ico',
            'brandImageOptions' => [
                'class' => 'ccgs-navbar-icon',
                'alt' => 'CCGS',
            ],
            'brandUrl' => Yii::$app->homeUrl,
            'options' => ['class' => 'navbar-expand-md navbar-light fixed-top ccgs-liquid-navbar']
        ],
    ) ?>
    <?= Nav::widget(
        [
            'options' => ['class' => 'navbar-nav me-auto'],
            'encodeLabels' => false,
            'items' => $items,
        ],
    ) ?>
    <?= Html::button(
        Html::img('@web/images/moon.svg', [
            'class' => 'theme-mode-icon theme-mode-icon-moon',
            'alt' => '',
            'aria-hidden' => 'true',
        ]),
        [
            'id' => 'theme-toggle',
            'class' => 'btn btn-link nav-link fs-5',
            'aria-label' => 'Switch to dark mode',
            'data-moon-icon' => Yii::getAlias('@web/images/moon.svg'),
            'data-sun-icon' => Yii::getAlias('@web/images/sun-fill.svg'),
        ],
    ) ?>
    <?php NavBar::end() ?>
</header>
