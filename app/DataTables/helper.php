<?php

use App\DataTables\DataTables;

if (! function_exists('datatables')) {
    /**
     * Helper to make a new DataTable instance from source.
     * Or return the factory if source is not set.
     *
     * @param  mixed  $source
     * @return \App\DataTables\DataTableAbstract|\App\DataTables\DataTables
     */
    function datatables($source = null)
    {
        if (is_null($source)) {
            return new DataTables();
        }

        return (new DataTables())->make($source);
    }
}
