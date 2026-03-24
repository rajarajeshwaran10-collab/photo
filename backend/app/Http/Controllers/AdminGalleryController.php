<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Gallery;
use Illuminate\Support\Facades\Storage;

class AdminGalleryController extends Controller
{
    public function index(Request $request)
    {
        $galleries = Gallery::orderBy('created_at', 'desc')->get();
        return response()->json($galleries);
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            'category_id' => 'nullable|exists:categories,id'
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('gallery', 'public');

            $gallery = Gallery::create([
                'title' => $request->title,
                'image_url' => '/storage/' . $path,
                'category_id' => $request->category_id
            ]);

            return response()->json(['message' => 'Image uploaded successfully', 'gallery' => $gallery], 201);
        }

        return response()->json(['message' => 'Image upload failed'], 400);
    }

    public function destroy(Request $request, $id)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $gallery = Gallery::find($id);
        if (!$gallery) {
            return response()->json(['message' => 'Image not found'], 404);
        }

        // Extract the path after /storage/
        $path = str_replace('/storage/', '', $gallery->image_url);
        Storage::disk('public')->delete($path);

        $gallery->delete();

        return response()->json(['message' => 'Image deleted successfully']);
    }
}
