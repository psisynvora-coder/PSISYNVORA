<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\ScheduleSlot;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    /**
     * Halaman Beranda Publik
     */
    public function home()
    {
        $courses = Course::with('levels')->where('is_active', true)->get();
        $scheduleSlots = ScheduleSlot::where('is_active', true)->get();
        return view('pages.home', compact('courses', 'scheduleSlots'));
    }

    /**
     * Halaman Informasi Kelas IEC
     */
    public function courses()
    {
        $courses = Course::with(['levels' => function ($q) {
            $q->where('is_active', true)->orderBy('level_number');
        }])->where('is_active', true)->get();

        $scheduleSlots = ScheduleSlot::where('is_active', true)->get();

        return view('pages.courses', compact('courses', 'scheduleSlots'));
    }

    /**
     * Halaman Tentang Kami
     */
    public function about()
    {
        return view('pages.about');
    }
}

