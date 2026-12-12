<?php

namespace App\Http\Controllers;

use App\Import\ImportStaging;
use App\Support\CurrentUser;
use App\Uploads\ChunkedUploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Number;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ChunkedUploadController extends Controller
{
    public function __construct(private readonly ChunkedUploads $uploads) {}

    public function store(Request $request): JsonResponse
    {
        // A collection export (Settings → Data) may be far larger than a single pattern file.
        $collection = $request->input('purpose') === 'collection';
        abort_if($collection && ! CurrentUser::isManager(), 403);
        $maxBytes = (int) config($collection ? 'patterns.max_collection_kb' : 'patterns.max_file_kb') * 1024;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'size' => ['required', 'integer', 'min:1', 'max:'.$maxBytes],
            'purpose' => ['nullable', 'in:collection'],
        ], [
            'size.max' => __('uploads.too_large', ['max' => Number::fileSize($maxBytes)]),
        ]);

        return response()->json([
            'id' => $this->uploads->start($validated['name'], (int) $validated['size']),
            'chunk_size' => $this->uploads->chunkSize(),
        ], 201);
    }

    public function chunk(Request $request, string $upload): JsonResponse
    {
        $offset = filter_var($request->header('X-Upload-Offset'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        abort_if($offset === false, 422);

        try {
            $received = $this->uploads->append($upload, $offset, $request->getContent(true));
        } catch (ConflictHttpException $conflict) {
            // The client resumes where the server stands (e.g. after a lost response).
            return response()->json(['received' => (int) $conflict->getMessage()], 409);
        }

        return response()->json(['received' => $received]);
    }

    public function complete(Request $request, string $upload, ImportStaging $staging): JsonResponse
    {
        // A folder import sends where the file belongs in its staging area.
        if ($request->filled('staging')) {
            $validated = $request->validate([
                'staging' => ['required', 'uuid'],
                'path' => ['required', 'string', 'max:2000'],
            ]);

            return response()->json($this->uploads->completeIntoStaging($upload, $staging, $validated['staging'], $validated['path']));
        }

        return response()->json($this->uploads->complete($upload));
    }

    public function destroy(string $upload): Response
    {
        $this->uploads->abort($upload);

        return response()->noContent();
    }
}
