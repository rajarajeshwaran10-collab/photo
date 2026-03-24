<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Gallery;

class GalleryController extends Controller
{
    public function index()
    {
        // Fetch all galleries with their categories
        $photos = Gallery::with('category')->latest()->get()->map(function ($gallery) {
            return [
            'id' => $gallery->id,
            'title' => $gallery->title,
            'url' => $gallery->image_url,
            'category' => $gallery->category ? $gallery->category->slug : 'all'
            ];
        });

        return response()->json($photos);
    }
}
