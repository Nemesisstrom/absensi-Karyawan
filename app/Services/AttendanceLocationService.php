<?php

namespace App\Services;

use App\Models\Setting;

class AttendanceLocationService
{
    public function isRestricted(): bool
    {
        return Setting::getValue('attendance_location_mode', 'restricted') !== 'unrestricted';
    }

    public function allowsAttendance(?float $latitude, ?float $longitude): bool
    {
        if (!$this->isRestricted()) {
            return true;
        }

        if ($latitude === null || $longitude === null
            || abs($latitude) > 90 || abs($longitude) > 180) {
            return false;
        }

        return $this->isWithinOffice($latitude, $longitude);
    }

    public function isWithinOffice(float $latitude, float $longitude): bool
    {
        if (!$this->isRestricted()) {
            return true;
        }

        $officeCoordinates = array_map('trim', explode(',', Setting::getOfficeLocation()));
        if (count($officeCoordinates) !== 2
            || !is_numeric($officeCoordinates[0])
            || !is_numeric($officeCoordinates[1])) {
            return false;
        }

        $officeLatitude = (float) $officeCoordinates[0];
        $officeLongitude = (float) $officeCoordinates[1];
        if (abs($officeLatitude) > 90 || abs($officeLongitude) > 180) {
            return false;
        }

        $latitudeDelta = deg2rad($latitude - $officeLatitude);
        $longitudeDelta = deg2rad($longitude - $officeLongitude);
        $distanceTerm = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($officeLatitude))
            * cos(deg2rad($latitude))
            * sin($longitudeDelta / 2) ** 2;
        $distanceMeters = 6_371_000 * 2 * asin(min(1, sqrt($distanceTerm)));

        return $distanceMeters <= min(100000, Setting::getToleranceRadius());
    }

    public function formatCoordinates(float $latitude, float $longitude): string
    {
        return sprintf('%.7f,%.7f', $latitude, $longitude);
    }
}