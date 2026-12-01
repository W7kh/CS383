<?php

namespace App\Http\Controllers;

/**
 * EN/AR switcher: stores the chosen locale in the session; SetLocale middleware applies it.
 */
class LanguageController extends Controller
{
    public function switch(string $locale)
    {
        if (! in_array($locale, ['en', 'ar'])) {
            abort(404);
        }

        session(['locale' => $locale]);

        return redirect()->back();
    }
}
