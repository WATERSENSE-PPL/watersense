<?php

namespace App\Support;

/**
 * Path URL yang dipakai berulang pada definisi route.
 */
final class RoutePath
{
    public const DASHBOARD = '/dashboard';

    public const JADWAL_PEMBERSIHAN = '/jadwal-pembersihan';

    public const JADWAL_DATA_LAB = '/jadwal-data-lab';

    public const PROFILE = '/profile';

    private function __construct() {}
}
