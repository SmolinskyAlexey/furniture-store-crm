<?php

namespace Helpers\Processing;

class Dates
{
    /** my_functions.php - format_datetime **/
    public static function formatDate($string_date, $format = 'd-m-Y H:i:s', $new_format = 'Y-m-d H:i:s')
    {

        if (self::validateDate($string_date, $format)) {

            if (($string_date == '0000-00-00 00:00:00') || ($string_date == '0000-00-00')) {
                return '';
            }

            $new_date_string = date_format(date_create_from_format($format, $string_date), $new_format);
            return $new_date_string;
        } else {
            return $string_date;
        }
    }













    /** functions.php - format_date_from_db **/
    public static function formatDateFromDb($date, $new_format = 'd.m.Y')
    {
        if ($date == '0000-00-00 00:00:00' || $date == '0000-00-00' || $date == '1970-01-01 00:00:00') {
            $date = '';
        }

        if (self::validateDate($date, 'Y-m-d H:i:s')) {
            return date_format(date_create_from_format('Y-m-d H:i:s', $date), $new_format);
        } else if (self::validateDate($date, 'Y-m-d')) {
            return date_format(date_create_from_format('Y-m-d', $date), $new_format);
        } else if (self::validateDate($date, 'd-m-Y')) {
            return date_format(date_create_from_format('d-m-Y', $date), $new_format);
        } else {
            return $date;
        }
    }



    /** functions.php - validateDate **/
    public static function validateDate($date, $format = 'Y-m-d')
    {

        if ($date == '0000-00-00 00:00:00') {
            return false;
        }

        $d = \DateTime::createFromFormat($format, (string)$date);
        // The Y ( 4 digits year ) returns TRUE for any integer with any number of digits so changing the comparison from == to === fixes the issue.
        return $d && $d->format($format) === $date;
    }

    /** functions.php - timestampToDate **/
    public static function timestampToDate(int $timestamp, string $date_format = 'Y-m-d H:i:s')
    {

        if ($timestamp > 0) {
            return date($date_format, $timestamp);
        } else {
            return null;
        }
    }

	
	
	
	

    



}
