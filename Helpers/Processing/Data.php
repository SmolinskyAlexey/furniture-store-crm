<?php

namespace Helpers\Processing;

class Data
{
    /** functions.php - pagination **/
    public static function getPagination(int $items_per_page, int $total_items, int $current_page)
    {
        $current_page = intval($current_page);
        if ($items_per_page > 0) {
            $num_pages = ceil(($total_items / $items_per_page));
        } else {
            $num_pages = 1;
        }
        if (empty($current_page) || $current_page < 1 || $current_page > $num_pages) {
            $current_page = 1;
        }

        $result = array(
            'db' => array(
                'start' => (($current_page * $items_per_page) - $items_per_page)
            )
        );

        if ($current_page > 2) {
            $result['pages']['first'] = 1;
        }
        if ($current_page > 1) {
            $result['pages']['previous'] = ($current_page - 1);
        }
        $result['pages']['current'] = $current_page;
        if ($current_page < $num_pages) {
            $result['pages']['next'] = ($current_page + 1);
        }
        if (($current_page + 1) < $num_pages) {
            $result['pages']['last'] = $num_pages;
        }

        $result['pages']['row_from'] = $result['db']['start'] + 1;
        $row_to = $result['db']['start'] + $items_per_page;
        if ($row_to > $total_items) {
            $result['pages']['row_to'] = $total_items;
        } else {
            $result['pages']['row_to'] = $row_to;
        }
        $result['pages']['row_total'] = $total_items;
        $result['pages']['on_page'] = $items_per_page;

        return $result;
    }



	





}
