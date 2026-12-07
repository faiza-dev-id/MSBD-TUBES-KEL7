<?php

namespace App\Http\Controllers\Kesiswaan;

use App\Http\Controllers\Concerns\PageControllerSupport;
use App\Http\Controllers\Controller;

class PageController extends Controller
{
    use PageControllerSupport;

    public function mutasiKesiswaan()
    {
        return $this->halamanMutasi('pks_kesiswaan');
    }
}
