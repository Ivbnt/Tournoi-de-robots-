#!/bin/sh
composer require symfony/webpack-encore-bundle
npm install -D tailwindcss postcss postcss-loader autoprefixer
npm run watch 