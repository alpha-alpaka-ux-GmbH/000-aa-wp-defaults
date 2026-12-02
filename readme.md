# alpha alpaka WordPress Defaults

This repository contains a set of default functions and settings for WordPress, specifically tailored by alpha alpaka. 

It includes enhancements and maintenance modes to streamline WordPress performance, user experience and developer experience.

## Features

The features are grouped into the following categories / files:

- acfSync.php: Synchronizes ACF fields between environments.
- cacheSettings.php: Configures caching settings for WordPress (especially for WP Rocket and Comet Cache).
- cronJobs.php: adds several cronjob scheduling functions.
- dashboard.php: removes default dashboard widgets
- functions.php: several functions that are needed in multiple projects
- helpers.php: helper functions
- removeWPStandardThings.php: Disables various default WordPress features to enhance performance.
- removeAdminAlerts.php: Removes admin notices and messages from the admin dashboard.
- maintenanceMode.php: Manages maintenance modes for both frontend and backend, with settings managed through the admin interface.
- settins.php: adds some standard settings to the installation

## Installation

1. Clone or download this repo into the mu-plugins folder
2. Activate the plugin through the WordPress admin interface under the Plugins section

OR

1. Use it as git-submodule in your project

## Configuration

- `CLEAR_CACHE_KEY` (`.env` on production and staging): key for the cache clear endpoint the deploy calls (`/?clearcache=<key>`), e.g. generated with `openssl rand -hex 32`. Without it, the old built-in key keeps working. That key is public, so set your own on every site. A wrong key is answered with 403.
- `WP_REDIS_SELECTIVE_FLUSH` (only with Redis Object Cache): the cache clear endpoint also flushes the object cache, which Redis Object Cache does with `FLUSHDB` on the whole Redis database by default. If several sites share one database, set `WP_REDIS_SELECTIVE_FLUSH` together with a unique `WP_REDIS_PREFIX` per site, otherwise every deploy also empties the other sites' caches.

## Requirements

- PHP 7.4 or higher
- WordPress 5.0 or higher
